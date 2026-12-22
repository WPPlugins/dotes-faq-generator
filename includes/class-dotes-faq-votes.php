<?php
/**
 * Helpful / not helpful votes.
 *
 * @package Dotes_FAQ_Generator
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class Dotes_FAQ_Votes {

    /**
     * Main plugin instance.
     *
     * @var Dotes_FAQ_Generator
     */
    private $plugin;

    public function __construct($plugin) {
        $this->plugin = $plugin;
    }

    /**
     * AJAX: Handle helpful vote
     */
    public function ajax_helpful_vote() {
        // An expired nonce (page cached for hours) answers "-1": frontend.js then asks
        // dotes_faq_nonce for a new one and sends the vote again, once.
        check_ajax_referer('dotes_faq_helpful', 'nonce');
        
        global $wpdb;
        
        $faq_id = isset($_POST['faq_id']) ? absint($_POST['faq_id']) : 0;
        $vote_type = isset($_POST['vote_type']) ? sanitize_text_field(wp_unslash($_POST['vote_type'])) : '';
        
        // Aceitar tanto 'not-helpful' quanto 'not_helpful' para compatibilidade
        $valid_votes = array('helpful', 'not-helpful', 'not_helpful');
        
        if (!$faq_id || !in_array($vote_type, $valid_votes, true)) {
            wp_send_json_error(__('Parâmetros inválidos.', 'dotes-faq-generator'));
        }

        // Only questions that exist and are published can receive votes.
        $table_items = $wpdb->prefix . 'dotes_faq_items';
        if (!$wpdb->get_var($wpdb->prepare("SELECT id FROM %i WHERE id = %d AND is_active = 1", $table_items, $faq_id))) {
            wp_send_json_error(__('Pergunta não encontrada.', 'dotes-faq-generator'));
        }
        
        // Normalizar vote_type para consistência
        if ($vote_type === 'not-helpful') {
            $vote_type = 'not_helpful';
        }
        
        // Verificar se já existe voto deste IP para esta FAQ
        $ip_address = Dotes_FAQ_Privacy::get_ip();
        $user_id = get_current_user_id();
        $table_helpful = $wpdb->prefix . 'dotes_faq_helpful';
        
        $existing_vote = $wpdb->get_row($wpdb->prepare(
            "SELECT vote_type FROM %i WHERE faq_id = %d AND ((ip_address = %s AND ip_address <> '') OR (user_id = %d AND user_id > 0))",
            $table_helpful, $faq_id, $ip_address, $user_id
        ));
        
        if ($existing_vote) {
            wp_send_json_error(__('Você já avaliou esta pergunta.', 'dotes-faq-generator'));
        }
        
        // Update FAQ item counts
        
        if ($vote_type === 'helpful') {
            $wpdb->query($wpdb->prepare(
                "UPDATE %i SET helpful_count = helpful_count + 1 WHERE id = %d",
                $table_items,
                $faq_id
            ));
        } elseif ($vote_type === 'not_helpful') {
            $wpdb->query($wpdb->prepare(
                "UPDATE %i SET not_helpful_count = not_helpful_count + 1 WHERE id = %d",
                $table_items,
                $faq_id
            ));
        }
        
        // Registrar voto na tabela de helpful para controle de duplicados
        $wpdb->insert(
            $table_helpful,
            array(
                'faq_id' => $faq_id,
                'user_id' => $user_id,
                'ip_address' => $ip_address,
                'vote_type' => $vote_type,
                'created_at' => current_time('mysql')
            ),
            array('%d', '%d', '%s', '%s', '%s')
        );
        
        /**
         * Fires after a "was this helpful?" vote is stored.
         *
         * @param int    $faq_id    Item ID.
         * @param string $vote_type helpful|not_helpful.
         * @param int    $user_id   User ID (0 for visitors).
         */
        do_action('dotes_faq_vote_recorded', $faq_id, $vote_type, $user_id);
        
        // Get updated counts for response
        $updated_faq = $wpdb->get_row($wpdb->prepare(
            "SELECT helpful_count, not_helpful_count FROM %i WHERE id = %d",
            $table_items,
            $faq_id
        ));
        
        
        wp_send_json_success(array(
            'message' => __('Voto registrado.', 'dotes-faq-generator'),
            'vote_type' => $vote_type,
            'faq_id' => $faq_id,
            'helpful_count' => $updated_faq ? intval($updated_faq->helpful_count) : 0,
            'not_helpful_count' => $updated_faq ? intval($updated_faq->not_helpful_count) : 0
        ));
    }

    /**
     * Nonce actions that visitors may renew through dotes_faq_nonce.
     *
     * @return string[]
     */
    public function public_nonce_actions() {
        /**
         * Filters the nonce actions of public (visitor) requests that the
         * dotes_faq_nonce AJAX action renews when a cached page holds an expired one.
         * Extensions add the actions of their own public requests.
         *
         * @param string[] $actions Default array( 'dotes_faq_helpful' ).
         */
        return array_values(array_filter(array_map('strval', (array) apply_filters('dotes_faq_public_nonce_actions', array('dotes_faq_helpful')))));
    }

    /**
     * AJAX (visitors and users): a fresh nonce for a public request. Pages served
     * from a cache keep the nonce printed when they were generated (valid 12-24 h);
     * the frontend scripts call this once, after a request is refused with "-1".
     * These nonces protect only votes and statistics, which any visitor may send.
     */
    public function ajax_public_nonce() {
        nocache_headers();
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- this action hands out the nonce; the value is checked against a whitelist.
        $action = isset($_POST['nonce_action']) ? sanitize_key(wp_unslash($_POST['nonce_action'])) : 'dotes_faq_helpful';
        if (!in_array($action, $this->public_nonce_actions(), true)) {
            wp_send_json_error(__('Invalid request.', 'dotes-faq-generator'), 400);
        }
        wp_send_json_success(array('nonce' => wp_create_nonce($action)));
    }

    /**
     * AJAX: votes the visitor already cast. Accepts "faq_ids[]" (every question on the
     * page, one request) or a single "faq_id".
     */
    public function ajax_check_vote() {
        check_ajax_referer('dotes_faq_helpful', 'nonce');

        $ids = isset($_POST['faq_ids']) ? array_map('absint', (array) wp_unslash($_POST['faq_ids'])) : array(isset($_POST['faq_id']) ? absint($_POST['faq_id']) : 0);
        $ids = array_slice(array_values(array_unique(array_filter($ids))), 0, 200);

        if (!$ids) {
            wp_send_json_error(__('Parâmetros inválidos.', 'dotes-faq-generator'));
        }

        global $wpdb;
        $ip_address    = Dotes_FAQ_Privacy::get_ip();
        $user_id       = get_current_user_id();
        $placeholders  = implode(',', array_fill(0, count($ids), '%d'));

        // phpcs:disable WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- $placeholders is a list of %d matching $ids; plugin table.
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT faq_id, vote_type FROM %i WHERE faq_id IN ($placeholders) AND ((ip_address = %s AND ip_address <> '') OR (user_id = %d AND user_id > 0))",
            array_merge(array($wpdb->prefix . 'dotes_faq_helpful'), $ids, array($ip_address, $user_id))
        ));
        // phpcs:enable

        $votes = array();
        foreach ((array) $rows as $row) {
            $votes[(int) $row->faq_id] = $row->vote_type;
        }

        $first = $ids[0];
        wp_send_json_success(array(
            'votes'     => (object) $votes,
            'has_voted' => isset($votes[$first]),
            'vote_type' => $votes[$first] ?? null,
        ));
    }
}
