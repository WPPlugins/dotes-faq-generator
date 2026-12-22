<?php
/**
 * AJAX: create FAQ groups (one or more questions) and update a group from the admin modal.
 *
 * @package Dotes_FAQ_Generator
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class Dotes_FAQ_Ajax_Save {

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
     * Whether the "featured" request value is on (jQuery may send "0" or "false").
     *
     * Request readers below are called by the AJAX callbacks after check_ajax_referer().
     *
     * @return int 1|0
     */
    private function featured_flag() {
        $featured = isset($_POST['featured']) ? sanitize_key(wp_unslash($_POST['featured'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified by the AJAX callback.
        return ('' !== $featured && '0' !== $featured && 'false' !== $featured) ? 1 : 0;
    }

    /**
     * Questions sent by the editors, sanitized (positions are kept).
     *
     * @param string $key Request key ("global_faq_questions" or "questions").
     * @return array[] Each with id (int), question (text) and answer (post HTML).
     */
    public function posted_questions($key) {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce verified by the AJAX callback; each field is sanitized below and nothing else is read.
        $rows = isset($_POST[$key]) && is_array($_POST[$key]) ? wp_unslash($_POST[$key]) : array();
        $questions = array();
        foreach (array_values($rows) as $row) {
            $row = is_array($row) ? $row : array();
            $questions[] = array(
                'id' => absint($row['id'] ?? 0),
                'question' => sanitize_text_field((string) ($row['question'] ?? '')),
                'answer' => wp_kses_post((string) ($row['answer'] ?? '')),
            );
        }
        return $questions;
    }

    /**
     * Per-FAQ fields sent by the editors ("style_*"), sanitized as plain text.
     *
     * Extensions validate their own values again in the dotes_faq_style_fields filter.
     *
     * @return array field => value
     */
    public function posted_style_fields() {
        $fields = array();
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified by the AJAX callback.
        foreach (array_keys($_POST) as $key) {
            $key = sanitize_key($key);
            if (0 === strpos($key, 'style_') && isset($_POST[$key]) && is_scalar($_POST[$key])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified by the AJAX callback.
                $fields[$key] = sanitize_text_field(wp_unslash($_POST[$key])); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified by the AJAX callback.
            }
        }
        return $fields;
    }

    /**
     * AJAX: Update a FAQ group from the admin modal (questions, title, category, style).
     *
     * Questions are matched to existing_faq_ids by position (0 = new question);
     * questions of the group that are no longer listed are deleted.
     */
    public function ajax_save_multiple_items() {
        check_ajax_referer('dotes_faq_admin_nonce', 'nonce');

        if (!current_user_can(Dotes_FAQ_Generator::capability())) {
            wp_send_json_error(__('Permissão negada.', 'dotes-faq-generator'));
        }

        $category_id = isset($_POST['category_id']) ? absint($_POST['category_id']) : 0;
        $featured = $this->featured_flag();
        $questions = $this->posted_questions('questions');
        $existing_faq_ids = isset($_POST['existing_faq_ids']) ? array_map('absint', (array) wp_unslash($_POST['existing_faq_ids'])) : array();
        $faq_title = isset($_POST['faq_title']) ? sanitize_text_field(wp_unslash($_POST['faq_title'])) : '';
        $group_id = isset($_POST['group_id']) ? absint($_POST['group_id']) : 0;
        $style_fields = $this->posted_style_fields();

        global $wpdb;
        $table_items = $wpdb->prefix . 'dotes_faq_items';
        $table_groups = $wpdb->prefix . 'dotes_faq_groups';

        $group = $group_id ? $wpdb->get_row($wpdb->prepare("SELECT * FROM %i WHERE id = %d", $table_groups, $group_id)) : null;

        // Validate: this action only updates an existing group (new FAQs go through
        // dotes_faq_save_item); without a group the questions would be stored as orphans.
        if (empty($category_id) || empty($questions) || !$group) {
            wp_send_json_error(__('Dados inválidos.', 'dotes-faq-generator'));
        }

        // Per-FAQ fields merged into what is stored (fields of inactive extensions are kept).
        $style_json = null;
        if ($group || $this->has_style_data($style_fields)) {
            $stored = $group ? $group->meta_data : '';
            $style_json = $this->merge_meta($stored, $this->has_style_data($style_fields) ? $this->process_style_data($style_fields) : array());
        }

        $updated_faqs = array();
        $created_faqs = array();

        foreach ($questions as $index => $question_data) {
            $question = $question_data['question'];
            $answer = $question_data['answer'];

            if (empty($question) || empty($answer)) {
                continue;
            }

            $faq_id = isset($existing_faq_ids[$index]) ? intval($existing_faq_ids[$index]) : 0;
            $fields = array(
                'category_id' => $category_id,
                'question' => $question,
                'answer' => $answer,
                'sort_order' => $index,
                'updated_at' => current_time('mysql')
            );
            if (null !== $style_json) {
                $fields['meta_data'] = $style_json;
            }

            if ($faq_id > 0) {
                $where = array('id' => $faq_id);
                if ($group) {
                    $where['faq_group_id'] = $group_id;
                }
                if (false !== $wpdb->update($table_items, $fields, $where)) {
                    $updated_faqs[] = $faq_id;
                }
            } else {
                $fields += array(
                    'faq_group_id' => $group ? $group_id : null,
                    'slug' => sanitize_title($question),
                    'featured' => $group ? 0 : $featured,
                    'is_active' => 1,
                    'created_at' => current_time('mysql')
                );
                if (!isset($fields['meta_data'])) {
                    $fields['meta_data'] = wp_json_encode(array());
                }
                if (false !== $wpdb->insert($table_items, $fields)) {
                    $created_faqs[] = (int) $wpdb->insert_id;
                }
            }
        }

        if ($group) {
            // Questions removed in the modal
            $keep = array_merge($updated_faqs, $created_faqs);
            $stored_ids = array_map('intval', $wpdb->get_col($wpdb->prepare("SELECT id FROM %i WHERE faq_group_id = %d", $table_items, $group_id)));
            foreach (array_diff($stored_ids, $keep) as $removed_id) {
                if (!empty($keep) && $wpdb->delete($table_items, array('id' => $removed_id), array('%d'))) {
                    /** This action is documented in includes/class-dotes-faq-ajax-items.php */
                    do_action('dotes_faq_deleted', (int) $removed_id, 'item');
                }
            }

            // Empty title: automatic title from the first question (not shown on the site).
            $first_question = $questions[0]['question'];
            $group_title = '' !== $faq_title ? $faq_title : (mb_strlen($first_question) > 50 ? mb_substr($first_question, 0, 50) . '...' : $first_question);

            $wpdb->update(
                $table_groups,
                array(
                    'category_id' => $category_id,
                    'title' => $group_title,
                    'slug' => sanitize_title($group_title),
                    'featured' => $featured,
                    'meta_data' => $style_json,
                    'updated_at' => current_time('mysql')
                ),
                array('id' => $group_id),
                array('%d', '%s', '%s', '%d', '%s', '%s'),
                array('%d')
            );
        }

        foreach (array_merge($updated_faqs, $created_faqs) as $saved_id) {
            /** This action is documented in includes/class-dotes-faq-ajax-save.php */
            do_action('dotes_faq_item_saved', (int) $saved_id, array());
        }

        if ($group) {
            /** This action is documented in includes/class-dotes-faq-ajax-save.php */
            do_action('dotes_faq_group_saved', (int) $group_id, array());
        }

        wp_send_json_success(array(
            'message' => __('FAQs atualizadas com sucesso!', 'dotes-faq-generator'),
            'group_id' => $group_id,
            'updated_count' => count($updated_faqs),
            'created_count' => count($created_faqs),
            'updated_ids' => $updated_faqs,
            'created_ids' => $created_faqs
        ));
    }

    /**
     * Save FAQ group with multiple questions
     *
     * @param int    $category_id    Category ID.
     * @param string $group_title    Title.
     * @param array  $questions_data Questions (question, answer).
     * @param int    $featured       1|0.
     * @param array  $style_fields   Per-FAQ fields (see posted_style_fields()).
     * @return int|false Group ID.
     */
    public function save_faq_group($category_id, $group_title, $questions_data, $featured, $style_fields) {
        global $wpdb;

        $style_json = wp_json_encode($this->process_style_data($style_fields));

        $wpdb->insert(
            $wpdb->prefix . 'dotes_faq_groups',
            array(
                'category_id' => $category_id,
                'title' => $group_title,
                'slug' => sanitize_title($group_title),
                'featured' => $featured,
                'sort_order' => 1,
                'is_active' => 1,
                'meta_data' => $style_json,
                'created_at' => current_time('mysql'),
                'updated_at' => current_time('mysql')
            )
        );

        $group_id = $wpdb->insert_id;

        if (!$group_id) {
            return false;
        }

        // Now save all questions linked to this group
        $item_sort_order = 1;
        foreach ($questions_data as $faq_data) {
            $question = sanitize_text_field($faq_data['question'] ?? '');
            $answer = wp_kses_post($faq_data['answer'] ?? '');

            if (!empty($question) && !empty($answer)) {
                $wpdb->insert(
                    $wpdb->prefix . 'dotes_faq_items',
                    array(
                        'category_id' => $category_id,
                        'faq_group_id' => $group_id,
                        'question' => $question,
                        'answer' => $answer,
                        'slug' => sanitize_title($question),
                        'featured' => 0, // Individual items don't need featured status
                        'sort_order' => $item_sort_order++,
                        'is_active' => 1,
                        'meta_data' => $style_json,
                        'created_at' => current_time('mysql'),
                        'updated_at' => current_time('mysql')
                    )
                );
            }
        }

        return $group_id;
    }

    /**
     * Per-FAQ fields sent by the editors ("style_*" fields).
     *
     * The free plugin stores the display mode; extensions add their fields
     * (typography, colours, icons...) with the dotes_faq_style_fields filter.
     *
     * @param array $style_fields Per-FAQ fields (see posted_style_fields()).
     * @return array
     */
    public function process_style_data($style_fields) {
        $mode = sanitize_key($style_fields['style_display_mode'] ?? 'inherit');
        $style = array(
            'display_mode' => ('inherit' === $mode || array_key_exists($mode, $this->plugin->get_display_modes())) ? $mode : 'inherit',
        );

        /**
         * Filters the per-FAQ values saved from the editors (Pro: style fields).
         *
         * @param array $style        Values to store.
         * @param array $style_fields Submitted "style_*" fields, sanitized as plain text.
         */
        return (array) apply_filters('dotes_faq_style_fields', $style, $style_fields);
    }

    /**
     * Whether per-FAQ fields were sent.
     *
     * @param array $style_fields Per-FAQ fields (see posted_style_fields()).
     * @return bool
     */
    public function has_style_data($style_fields) {
        foreach (array_keys((array) $style_fields) as $key) {
            if (0 === strpos((string) $key, 'style_')) {
                return true;
            }
        }
        return false;
    }

    /**
     * Stored meta_data (JSON) updated with new values; other keys are kept.
     *
     * @param string|null $stored_json Stored meta_data.
     * @param array       $values      New values.
     * @return string JSON.
     */
    public function merge_meta($stored_json, $values) {
        $stored = json_decode((string) $stored_json, true);
        return (string) wp_json_encode(array_merge(is_array($stored) ? $stored : array(), (array) $values));
    }

    /**
     * AJAX: create a FAQ.
     *
     * global_faq_questions[] (admin and editor modals) creates a group with every
     * question; question/answer (single) creates or, with faq_id, updates one item.
     */
    public function ajax_save_faq_item() {
        check_ajax_referer('dotes_faq_admin_nonce', 'nonce');

        if (!current_user_can(Dotes_FAQ_Generator::capability())) {
            wp_send_json_error(__('Permissão negada.', 'dotes-faq-generator'));
        }

        $category_id = isset($_POST['category_id']) ? absint($_POST['category_id']) : 0;
        $faq_id = isset($_POST['faq_id']) ? absint($_POST['faq_id']) : 0; // For edit mode
        $featured = $this->featured_flag();
        $style_fields = $this->posted_style_fields();

        // Check for simple format first (single question)
        $question = isset($_POST['question']) ? sanitize_text_field(wp_unslash($_POST['question'])) : '';
        $answer = isset($_POST['answer']) ? wp_kses_post(wp_unslash($_POST['answer'])) : '';
        $group_questions = $this->posted_questions('global_faq_questions');

        if (empty($question) && $group_questions) {
            $first_question = '';
            foreach ($group_questions as $faq_data) {
                if (!empty($faq_data['question'])) {
                    $first_question = $faq_data['question'];
                    break;
                }
            }

            if (empty($category_id) || empty($first_question)) {
                wp_send_json_error(__('Pelo menos uma pergunta é necessária.', 'dotes-faq-generator'));
            }

            // Use custom title or fallback to first question
            $custom_title = isset($_POST['faq_title']) ? sanitize_text_field(wp_unslash($_POST['faq_title'])) : '';
            if (!empty($custom_title)) {
                $group_title = $custom_title;
            } else {
                $group_title = mb_strlen($first_question) > 50 ? mb_substr($first_question, 0, 50) . '...' : $first_question;
            }

            $group_id = $this->save_faq_group($category_id, $group_title, $group_questions, $featured, $style_fields);

            if (!$group_id) {
                wp_send_json_error(__('Erro ao criar FAQ.', 'dotes-faq-generator'));
            }

            /**
             * Fires after a FAQ group (and its questions) is created or updated.
             *
             * Extensions read their own request fields (the nonce "dotes_faq_admin_nonce"
             * was verified); $data is kept empty for compatibility.
             *
             * @param int   $group_id Group ID.
             * @param array $data     Empty array.
             */
            do_action('dotes_faq_group_saved', (int) $group_id, array());

            wp_send_json_success(array(
                'message' => __('FAQ criada com sucesso!', 'dotes-faq-generator'),
                'faq_id' => $group_id, // Return group ID for editor context
                'group_id' => $group_id
            ));
        }

        // Basic validation
        if (empty($category_id) || empty($question) || empty($answer)) {
            wp_send_json_error(__('Todos os campos são obrigatórios.', 'dotes-faq-generator'));
        }

        global $wpdb;
        $table = $wpdb->prefix . 'dotes_faq_items';

        $existing = $faq_id ? $wpdb->get_row($wpdb->prepare("SELECT slug, meta_data FROM %i WHERE id = %d", $table, $faq_id)) : null;
        if ($faq_id && !$existing) {
            wp_send_json_error(__('FAQ não encontrada.', 'dotes-faq-generator'));
        }

        // Unique slug for new items
        $slug = $existing ? $existing->slug : sanitize_title($question);
        if (!$existing) {
            $base_slug = $slug;
            $counter = 1;
            while ($wpdb->get_var($wpdb->prepare("SELECT id FROM %i WHERE slug = %s", $table, $slug))) {
                $slug = $base_slug . '-' . $counter;
                $counter++;
            }
        }

        $data = array(
            'category_id' => $category_id,
            'question' => $question,
            'answer' => $answer,
            'slug' => $slug,
            'featured' => $featured,
            'sort_order' => 1,
            'is_active' => 1,
            'meta_data' => $this->merge_meta($existing ? $existing->meta_data : '', $this->process_style_data($style_fields)),
            'updated_at' => current_time('mysql')
        );

        if ($existing) {
            $result = $wpdb->update($table, $data, array('id' => $faq_id));
            $insert_id = $faq_id;
        } else {
            $data['created_at'] = current_time('mysql');
            $result = $wpdb->insert($table, $data);
            $insert_id = (int) $wpdb->insert_id;
        }

        if (false === $result || !$insert_id) {
            wp_send_json_error(__('Erro ao salvar FAQ.', 'dotes-faq-generator'));
        }

        /**
         * Fires after a FAQ item is created or updated.
         *
         * @param int   $item_id Item ID.
         * @param array $data    Empty array (see dotes_faq_group_saved).
         */
        do_action('dotes_faq_item_saved', (int) $insert_id, array());

        wp_send_json_success(array(
            'message' => $faq_id ? __('FAQ updated.', 'dotes-faq-generator') : __('FAQ created.', 'dotes-faq-generator'),
            'faq_id' => $insert_id,
            'is_edit' => (bool) $faq_id
        ));
    }
}
