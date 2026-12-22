<?php
/**
 * AJAX: read, update, delete and toggle FAQ items.
 *
 * @package Dotes_FAQ_Generator
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class Dotes_FAQ_Ajax_Items {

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
     * AJAX: Update FAQ item
     */
    public function ajax_update_faq_item() {
        check_ajax_referer('dotes_faq_admin_nonce', 'nonce');
        
        if (!current_user_can(Dotes_FAQ_Generator::capability())) {
            wp_send_json_error(__('Permissão negada.', 'dotes-faq-generator'));
        }
        
        $faq_id = isset($_POST['faq_id']) ? absint($_POST['faq_id']) : 0;
        
        if (!$faq_id) {
            wp_send_json_error(__('ID da FAQ não fornecido.', 'dotes-faq-generator'));
        }
        
        // Get form data (the post editor modal sends "faq_title").
        $title = sanitize_text_field(wp_unslash($_POST['faq_title'] ?? $_POST['title'] ?? ''));
        $category_id = isset($_POST['category_id']) ? absint($_POST['category_id']) : 0;
        
        if (!$category_id) {
            wp_send_json_error(__('Categoria é obrigatória.', 'dotes-faq-generator'));
        }
        
        // Validate and process questions (sanitized by the reader).
        $questions = $this->plugin->ajax_save->posted_questions('global_faq_questions');
        foreach ($questions as $q) {
            if (empty($q['question']) || empty($q['answer'])) {
                wp_send_json_error(__('Todas as perguntas e respostas são obrigatórias.', 'dotes-faq-generator'));
            }
        }
        
        if (empty($questions)) {
            wp_send_json_error(__('Pelo menos uma pergunta é obrigatória.', 'dotes-faq-generator'));
        }
        
        global $wpdb;
        
        // Check if it's a group or individual FAQ
        $existing_group = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}dotes_faq_groups WHERE id = %d",
            $faq_id
        ));
        
        // Per-FAQ fields: submitted values merged into the stored ones.
        $style_fields = $this->plugin->ajax_save->posted_style_fields();
        $posted_style = $this->plugin->ajax_save->has_style_data($style_fields) ? $this->plugin->ajax_save->process_style_data($style_fields) : array();
        
        if ($existing_group) {
            $style_json = $this->plugin->ajax_save->merge_meta($existing_group->meta_data, $posted_style);
            if ('' === $title) {
                $title = (string) $existing_group->title;
            }
            
            // Update group
            $wpdb->update(
                $wpdb->prefix . 'dotes_faq_groups',
                array(
                    'title' => $title,
                    'category_id' => $category_id,
                    'slug' => sanitize_title($title ?: $questions[0]['question']),
                    'meta_data' => $style_json,
                    'updated_at' => current_time('mysql')
                ),
                array('id' => $faq_id),
                array('%s', '%d', '%s', '%s', '%s'),
                array('%d')
            );
            
            // Update the questions in place (keeps IDs, votes and analytics); new ones are inserted.
            $table_items = $wpdb->prefix . 'dotes_faq_items';
            $stored_ids = array_map('intval', $wpdb->get_col($wpdb->prepare(
                "SELECT id FROM %i WHERE faq_group_id = %d AND is_active = 1",
                $table_items,
                $faq_id
            )));
            $keep = array();
            
            foreach ($questions as $index => $q) {
                $fields = array(
                    'category_id' => $category_id,
                    'question' => $q['question'],
                    'answer' => $q['answer'],
                    'slug' => sanitize_title($q['question']),
                    'sort_order' => $index,
                    'meta_data' => $style_json,
                    'updated_at' => current_time('mysql')
                );
                
                if ($q['id'] && in_array($q['id'], $stored_ids, true)) {
                    $wpdb->update($table_items, $fields, array('id' => $q['id'], 'faq_group_id' => $faq_id));
                    $keep[] = $q['id'];
                } elseif (false !== $wpdb->insert($table_items, $fields + array(
                    'faq_group_id' => $faq_id,
                    'is_active' => 1,
                    'created_at' => current_time('mysql')
                ))) {
                    $keep[] = (int) $wpdb->insert_id;
                }
            }
            
            // Questions removed in the modal.
            foreach (array_diff($stored_ids, $keep) as $removed_id) {
                if ($wpdb->delete($table_items, array('id' => $removed_id), array('%d'))) {
                    /** This action is documented in includes/class-dotes-faq-ajax-items.php */
                    do_action('dotes_faq_deleted', (int) $removed_id, 'item');
                }
            }
            
            /** This action is documented in includes/class-dotes-faq-ajax-save.php */
            do_action('dotes_faq_group_saved', (int) $faq_id, array());
            
            wp_send_json_success(array(
                'message' => __('FAQ atualizada com sucesso!', 'dotes-faq-generator'),
                'faq_id' => $faq_id
            ));
            
        } else {
            // Check if it's an individual FAQ item
            $existing_faq = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}dotes_faq_items WHERE id = %d",
                $faq_id
            ));
            
            if ($existing_faq) {
                // If only one question, update the individual FAQ
                if (count($questions) === 1) {
                    $wpdb->update(
                        $wpdb->prefix . 'dotes_faq_items',
                        array_merge(array(
                            'category_id' => $category_id,
                            'question' => $questions[0]['question'],
                            'answer' => $questions[0]['answer'],
                            'slug' => sanitize_title($questions[0]['question']),
                            'updated_at' => current_time('mysql')
                        ), array('meta_data' => $this->plugin->ajax_save->merge_meta($existing_faq->meta_data, $posted_style))),
                        array('id' => $faq_id)
                    );
                    
                    /** This action is documented in includes/class-dotes-faq-ajax-save.php */
                    do_action('dotes_faq_item_saved', (int) $faq_id, array());
                    
                    wp_send_json_success(array(
                        'message' => __('FAQ atualizada com sucesso!', 'dotes-faq-generator'),
                        'faq_id' => $faq_id
                    ));
                    
                } else {
                    // Convert to group if multiple questions
                    $group_title = $title ?: $questions[0]['question'];
                    
                    // Create group
                    $wpdb->insert(
                        $wpdb->prefix . 'dotes_faq_groups',
                        array(
                            'category_id' => $category_id,
                            'title' => $group_title,
                            'slug' => sanitize_title($group_title),
                            'featured' => $existing_faq->featured,
                            'is_active' => 1,
                            'meta_data' => $this->plugin->ajax_save->merge_meta($existing_faq->meta_data, $posted_style),
                            'created_at' => $existing_faq->created_at,
                            'updated_at' => current_time('mysql')
                        ),
                        array('%d', '%s', '%s', '%d', '%d', '%s', '%s', '%s')
                    );
                    
                    $group_id = $wpdb->insert_id;
                    
                    // The existing FAQ becomes the first question of the group (keeps its ID and votes).
                    $group_meta = $this->plugin->ajax_save->merge_meta($existing_faq->meta_data, $posted_style);
                    foreach ($questions as $index => $q) {
                        $fields = array(
                            'category_id' => $category_id,
                            'faq_group_id' => $group_id,
                            'question' => $q['question'],
                            'answer' => $q['answer'],
                            'slug' => sanitize_title($q['question']),
                            'sort_order' => $index,
                            'is_active' => 1,
                            'meta_data' => $group_meta,
                            'updated_at' => current_time('mysql')
                        );
                        
                        if (0 === $index) {
                            $wpdb->update($wpdb->prefix . 'dotes_faq_items', $fields, array('id' => $faq_id));
                        } else {
                            $wpdb->insert($wpdb->prefix . 'dotes_faq_items', $fields + array('created_at' => current_time('mysql')));
                        }
                    }
                    
                    /** This action is documented in includes/class-dotes-faq-ajax-save.php */
                    do_action('dotes_faq_group_saved', (int) $group_id, array());
                    
                    wp_send_json_success(array(
                        'message' => __('FAQ convertida para grupo e atualizada com sucesso!', 'dotes-faq-generator'),
                        'faq_id' => $group_id
                    ));
                }
                
            } else {
                wp_send_json_error(__('FAQ não encontrada.', 'dotes-faq-generator'));
            }
        }
    }




    /**
     * AJAX: Get FAQ item
     */
    public function ajax_get_faq_item() {
        check_ajax_referer('dotes_faq_admin_nonce', 'nonce');
        
        if (!current_user_can(Dotes_FAQ_Generator::capability())) {
            wp_send_json_error(__('Permissão negada.', 'dotes-faq-generator'));
        }
        
        $faq_id = isset($_POST['id']) ? absint($_POST['id']) : (isset($_POST['faq_id']) ? absint($_POST['faq_id']) : 0);
        
        if (!$faq_id) {
            wp_send_json_error(__('ID da FAQ não fornecido.', 'dotes-faq-generator'));
        }
        
        global $wpdb;
        
        // First check if it's a group ID (when FAQ was created with multiple questions)
        $group = $wpdb->get_row($wpdb->prepare(
            "SELECT g.*, c.name as category_name, c.color as category_color
             FROM {$wpdb->prefix}dotes_faq_groups g
             LEFT JOIN {$wpdb->prefix}dotes_faq_categories c ON g.category_id = c.id
             WHERE g.id = %d",
            $faq_id
        ));
        
        if ($group) {
            // Get all questions in this group
            $questions = $wpdb->get_results($wpdb->prepare(
                "SELECT id, question, answer FROM {$wpdb->prefix}dotes_faq_items 
                 WHERE faq_group_id = %d AND is_active = 1 
                 ORDER BY sort_order ASC, id ASC",
                $faq_id
            ));
            
            $faq_data = array(
                'id' => $group->id,
                'title' => $group->title,
                'category_id' => $group->category_id,
                'category_name' => $group->category_name,
                'category_color' => $group->category_color,
                'questions' => $questions,
                // Per-FAQ settings (display mode, Pro style): the editor fills its fields with them.
                'meta' => (object) (json_decode((string) $group->meta_data, true) ?: array()),
            );
            
            wp_send_json_success($faq_data);
            
        } else {
            // Check if it's an individual FAQ item
            $faq = $wpdb->get_row($wpdb->prepare(
                "SELECT f.*, c.name as category_name, c.color as category_color
                 FROM {$wpdb->prefix}dotes_faq_items f
                 LEFT JOIN {$wpdb->prefix}dotes_faq_categories c ON f.category_id = c.id
                 WHERE f.id = %d",
                $faq_id
            ));
            
            if ($faq) {
                // Convert single FAQ to questions format
                $faq_data = array(
                    'id' => $faq->id,
                    'title' => '', // Individual FAQs don't have titles
                    'category_id' => $faq->category_id,
                    'category_name' => $faq->category_name,
                    'category_color' => $faq->category_color,
                    'questions' => array(
                        array(
                            'question' => $faq->question,
                            'answer' => $faq->answer
                        )
                    ),
                    // Per-FAQ settings of a FAQ saved before groups existed (display mode, Pro style).
                    'meta' => (object) (json_decode((string) $faq->meta_data, true) ?: array()),
                );
                
                wp_send_json_success($faq_data);
            } else {
                wp_send_json_error(__('FAQ não encontrada.', 'dotes-faq-generator'));
            }
        }
    }
}
