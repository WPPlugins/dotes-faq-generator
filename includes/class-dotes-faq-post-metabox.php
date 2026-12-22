<?php
/**
 * Post metabox: select FAQs for a post.
 *
 * @package Dotes_FAQ_Generator
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class Dotes_FAQ_Post_Metabox {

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
     * Add FAQ metabox to posts and pages
     */
    public function add_faq_metabox() {
        foreach ($this->get_post_types() as $post_type) {
            add_meta_box(
                'dotes-faq-metabox',
                __('FAQ do Post', 'dotes-faq-generator'),
                array($this, 'render_faq_metabox'),
                $post_type,
                'side',
                'default'
            );
        }
    }

    /**
     * Render FAQ metabox content
     */
    public function render_faq_metabox($post) {
        // Add nonce field
        wp_nonce_field('dotes_faq_metabox', 'dotes_faq_metabox_nonce');
        
        // Get existing FAQ settings
        $faq_settings = get_post_meta($post->ID, '_dotes_faq_settings', true);
        $auto_insert = isset($faq_settings['auto_insert']) ? $faq_settings['auto_insert'] : '';
        $position = isset($faq_settings['position']) ? $faq_settings['position'] : 'after';
        $selected_faqs = isset($faq_settings['selected_faqs']) ? $faq_settings['selected_faqs'] : array();
        
        echo '<div class="dotes-faq-metabox" style="background: #f9f9f9; border: 1px solid #e1e1e1; border-radius: 6px; padding: 15px; margin: 0;">';
        
        // Header
        echo '<div style="margin-bottom: 15px; padding-bottom: 10px; border-bottom: 1px solid #ddd;">';
        echo '<h4 style="margin: 0; color: #0073aa; display: flex; align-items: center; font-size: 14px;">';
        echo '<span class="dashicons dashicons-admin-settings" style="margin-right: 8px; font-size: 16px;"></span>';
        echo esc_html__('FAQs deste conteúdo', 'dotes-faq-generator');
        echo '</h4>';
        echo '</div>';
        
        // Auto-insert option com fancy checkbox
        echo '<div class="fancy_checkbox" style="margin-bottom: 15px;">';
        echo '<input type="checkbox" id="dotes_faq_auto_insert_post" name="dotes_faq_auto_insert" value="1" ' . checked($auto_insert, '1', false) . '>';
        echo '<label for="dotes_faq_auto_insert_post">';
        echo '<strong>' . esc_html__('Inserir as FAQs escolhidas', 'dotes-faq-generator') . '</strong>';
        echo '</label>';
        echo '<p class="description" style="margin: 5px 0 0 0; font-size: 11px;">' . esc_html__('Mostra as FAQs marcadas abaixo neste conteúdo, sem precisar de bloco ou shortcode.', 'dotes-faq-generator') . '</p>';
        echo '</div>';
        
        // Position option
        echo '<div style="margin-bottom: 15px; background: white; padding: 10px; border-radius: 4px; border: 1px solid #ddd;">';
        echo '<label style="font-weight: 600; display: block; margin-bottom: 5px; color: #444; font-size: 12px;">';
        echo '<span class="dashicons dashicons-admin-appearance" style="margin-right: 5px; font-size: 14px;"></span>' . esc_html__('Posição:', 'dotes-faq-generator');
        echo '</label>';
        echo '<select name="dotes_faq_position" style="width: 100%;">';
        echo '<option value="before"' . selected($position, 'before', false) . '>' . esc_html__('Antes do conteúdo', 'dotes-faq-generator') . '</option>';
        echo '<option value="after"' . selected($position, 'after', false) . '>' . esc_html__('Depois do conteúdo', 'dotes-faq-generator') . '</option>';
        echo '</select>';
        echo '</div>';
        
        // FAQ selection
        global $wpdb;
        $faqs = $wpdb->get_results("
            SELECT g.id, g.title, 
                   (SELECT COUNT(*) FROM {$wpdb->prefix}dotes_faq_items i WHERE i.faq_group_id = g.id) as question_count
            FROM {$wpdb->prefix}dotes_faq_groups g
            WHERE g.is_active = 1
            ORDER BY g.title ASC
        ");
        
        if ($faqs) {
            echo '<div style="background: white; padding: 10px; border-radius: 4px; border: 1px solid #ddd;">';
            echo '<h5 style="margin: 0 0 10px 0; color: #444; font-size: 12px;">';
            echo '<span class="dashicons dashicons-list-view" style="margin-right: 5px; color: #0073aa; font-size: 14px;"></span>';
            /* translators: %d: number of FAQs available. */
            echo esc_html(sprintf(_n('Escolher FAQs (%d disponível)', 'Escolher FAQs (%d disponíveis)', count($faqs), 'dotes-faq-generator'), count($faqs)));
            echo '</h5>';
            
            echo '<div style="max-height: 180px; overflow-y: auto; border: 1px solid #e1e1e1; background: #fafafa; border-radius: 3px;">';
            foreach ($faqs as $index => $faq) {
                $checked = in_array($faq->id, $selected_faqs) ? 'checked' : '';
                $bg_color = $index % 2 === 0 ? '#ffffff' : '#f9f9f9';
                
                echo '<div class="fancy_checkbox" style="margin: 0; padding: 8px 10px; background: ' . esc_attr($bg_color) . '; border-bottom: 1px solid #eee; font-size: 11px;">';
                echo '<input type="checkbox" id="post_faq_' . absint($faq->id) . '_' . absint($post->ID) . '" name="dotes_faq_selected[]" value="' . absint($faq->id) . '" ' . checked((bool) $checked, true, false) . '>';
                echo '<label for="post_faq_' . absint($faq->id) . '_' . absint($post->ID) . '" style="margin: 0; display: flex; align-items: center; cursor: pointer;">';
                echo '<div style="flex: 1; line-height: 1.3;">';
                echo '<strong style="color: #0073aa;">' . esc_html($faq->title) . '</strong> ';
                echo '<span style="font-size: 10px; color: #666;">';
                echo '<span class="dashicons dashicons-editor-help" style="font-size: 10px; margin-right: 2px;"></span>';
                /* translators: %d: number of questions. */
                echo esc_html(sprintf(_n('%d pergunta', '%d perguntas', (int) $faq->question_count, 'dotes-faq-generator'), (int) $faq->question_count));
                echo '</span>';
                echo '</div>';
                if ($checked) {
                    echo '<span class="dashicons dashicons-yes" style="color: #46b450; font-size: 14px;"></span>';
                }
                echo '</label>';
                echo '</div>';
            }
            echo '</div>';
            
            // Counter
            echo '<div style="margin-top: 8px; padding: 5px 8px; background: #e7f3ff; border-radius: 3px; font-size: 10px; color: #0073aa;">';
            echo '<span class="dashicons dashicons-info" style="font-size: 12px; margin-right: 3px; vertical-align: middle;"></span>';
            echo '<strong>' . esc_html__('Escolhidas:', 'dotes-faq-generator') . '</strong> <span id="selected-count-post-' . absint($post->ID) . '">' . absint(count($selected_faqs)) . '</span> / ' . absint(count($faqs));
            echo '</div>';
            
            echo '</div>';
        } else {
            echo '<div style="background: #fff3cd; border: 1px solid #ffeaa7; color: #856404; padding: 10px; border-radius: 4px; text-align: center; font-size: 11px;">';
            echo '<span class="dashicons dashicons-warning" style="margin-right: 5px;"></span>';
            echo '<strong>' . esc_html__('Nenhuma FAQ disponível', 'dotes-faq-generator') . '</strong>';
            echo '</div>';
        }
        
        // Footer
        echo '<div style="margin-top: 10px; padding-top: 8px; border-top: 1px solid #ddd; font-size: 10px; color: #666; text-align: center;">';
        echo '<span class="dashicons dashicons-admin-plugins" style="margin-right: 3px;"></span>';
        echo '<strong>' . esc_html__('Dotes FAQ Generator', 'dotes-faq-generator') . '</strong>';
        echo '</div>';
        echo '</div>';
    }

    /**
     * Save FAQ metabox data
     */
    public function save_faq_metabox($post_id) {
        // Check if our nonce is set and valid
        if (!isset($_POST['dotes_faq_metabox_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['dotes_faq_metabox_nonce'])), 'dotes_faq_metabox')) {
            return;
        }

        // Check if user can edit posts
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        // Check for autosave
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        // Save FAQ settings
        $faq_settings = array();
        $faq_settings['auto_insert'] = isset($_POST['dotes_faq_auto_insert']) ? '1' : '';
        $faq_settings['position'] = isset($_POST['dotes_faq_position']) ? sanitize_text_field(wp_unslash($_POST['dotes_faq_position'])) : 'after';
        $faq_settings['selected_faqs'] = isset($_POST['dotes_faq_selected']) ? array_map('absint', (array) wp_unslash($_POST['dotes_faq_selected'])) : array();

        update_post_meta($post_id, '_dotes_faq_settings', $faq_settings);
    }

    /**
     * Post types that get the "FAQ do Post" metabox and automatic insertion.
     *
     * @return string[]
     */
    public function get_post_types() {
        /**
         * Filters the post types with the FAQ metabox (Pro: custom post types).
         *
         * @param string[] $post_types Post types.
         */
        return array_values(array_filter(array_map('sanitize_key', (array) apply_filters('dotes_faq_metabox_post_types', array('post', 'page')))));
    }
}
