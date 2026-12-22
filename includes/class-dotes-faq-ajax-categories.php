<?php
/**
 * AJAX: FAQ categories CRUD.
 *
 * @package Dotes_FAQ_Generator
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class Dotes_FAQ_Ajax_Categories {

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
     * AJAX: Save category
     */
    public function ajax_save_category() {
        // Enable error logging
        
        check_ajax_referer('dotes_faq_admin_nonce', 'nonce');
        
        if (!current_user_can(Dotes_FAQ_Generator::capability())) {
            wp_send_json_error(__('Permissão negada.', 'dotes-faq-generator'));
        }
        
        $category_id = isset($_POST['category_id']) ? absint($_POST['category_id']) : 0;
        $name = isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '';
        $slug = isset($_POST['slug']) ? sanitize_text_field(wp_unslash($_POST['slug'])) : '';
        $description = isset($_POST['description']) ? sanitize_textarea_field(wp_unslash($_POST['description'])) : '';
        // Icon: Font Awesome classes only (letters, digits, "-", "_" and spaces).
        $icon = isset($_POST['icon']) ? trim(preg_replace('/[^A-Za-z0-9_\- ]/', '', sanitize_text_field(wp_unslash($_POST['icon'])))) : '';
        $color = isset($_POST['color']) ? (sanitize_hex_color(wp_unslash($_POST['color'])) ?: '#0073aa') : '#0073aa';
        
        
        if (empty($name)) {
            wp_send_json_error(__('Nome é obrigatório.', 'dotes-faq-generator'));
        }
        
        // Use provided slug or generate from name
        if (empty($slug)) {
            $slug = sanitize_title($name);
        } else {
            $slug = sanitize_title($slug);
        }
        
        global $wpdb;
        $table = $wpdb->prefix . 'dotes_faq_categories';
        
        // Check if table exists
        $table_exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table))) === $table;
        if (!$table_exists) {
            // Force table creation
            require_once DOTES_FAQ_GENERATOR_PLUGIN_PATH . 'database/schema.php';
            dotes_faq_generator_create_tables();
            
            // Check again
            $table_exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table))) === $table;
            if (!$table_exists) {
                wp_send_json_error(__('Erro: Tabela não existe e não foi possível criar.', 'dotes-faq-generator'));
            }
        }
        
        // Check for duplicate slug
        if ($category_id > 0) {
            $existing_slug = $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM %i WHERE slug = %s AND id != %d",
                $table,
                $slug,
                $category_id
            ));
        } else {
            $existing_slug = $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM %i WHERE slug = %s",
                $table,
                $slug
            ));
        }
        
        if ($existing_slug) {
            $slug = $slug . '-' . time();
        }
        
        $data = array(
            'name' => $name,
            'slug' => $slug,
            'description' => $description,
            'icon' => $icon,
            'color' => $color,
            'updated_at' => current_time('mysql')
        );
        
        
        if ($category_id > 0) {
            // Update existing category
            $result = $wpdb->update($table, $data, array('id' => $category_id));
            $message = __('Categoria atualizada com sucesso!', 'dotes-faq-generator');
        } else {
            // Create new category
            $max_order = $wpdb->get_var($wpdb->prepare('SELECT MAX(sort_order) FROM %i', $table));
            $data['sort_order'] = ($max_order ? $max_order : 0) + 1;
            $data['created_at'] = current_time('mysql');
            
            
            $result = $wpdb->insert($table, $data);
            $category_id = $wpdb->insert_id;
            $message = __('Categoria criada com sucesso!', 'dotes-faq-generator');
            
        }
        
        // Log any database errors
        if ($wpdb->last_error) {
        }
        
        if ($result !== false) {
            wp_send_json_success(array(
                'message' => $message,
                'category_id' => $category_id
            ));
        } else {
            /* translators: %s: database error message */
            wp_send_json_error(sprintf(__('Erro ao salvar categoria: %s', 'dotes-faq-generator'), $wpdb->last_error ?: __('Erro desconhecido', 'dotes-faq-generator')));
        }
    }

    /**
     * AJAX: Get categories
     */
    public function ajax_get_categories() {
        
        check_ajax_referer('dotes_faq_admin_nonce', 'nonce');
        
        if (!current_user_can(Dotes_FAQ_Generator::capability())) {
            wp_send_json_error(__('Permissão negada.', 'dotes-faq-generator'));
        }
        
        global $wpdb;
        $table_categories = $wpdb->prefix . 'dotes_faq_categories';
        $table_items = $wpdb->prefix . 'dotes_faq_items';
        
        // Check if tables exist
        $categories_table_exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table_categories))) === $table_categories;
        $items_table_exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table_items))) === $table_items;
        
        
        if (!$categories_table_exists) {
            require_once DOTES_FAQ_GENERATOR_PLUGIN_PATH . 'database/schema.php';
            dotes_faq_generator_create_tables();
        }
        
        $categories = $wpdb->get_results($wpdb->prepare(
            "SELECT c.*, COUNT(f.id) as faq_count
                  FROM %i c
                  LEFT JOIN %i f ON c.id = f.category_id AND f.is_active = 1
                  WHERE c.is_active = 1
                  GROUP BY c.id
                  ORDER BY c.sort_order ASC",
            $table_categories,
            $table_items
        ));
        
        
        if ($wpdb->last_error) {
            /* translators: %s: error message. */
            wp_send_json_error(sprintf(__('Erro no banco de dados: %s', 'dotes-faq-generator'), $wpdb->last_error));
        }
        
        if ($categories === false) {
            wp_send_json_error(__('Erro ao buscar categorias', 'dotes-faq-generator'));
        }
        
        wp_send_json_success($categories);
    }

    /**
     * AJAX: Delete category
     */
    public function ajax_delete_category() {
        check_ajax_referer('dotes_faq_admin_nonce', 'nonce');
        
        if (!current_user_can(Dotes_FAQ_Generator::capability())) {
            wp_send_json_error(__('Permissão negada.', 'dotes-faq-generator'));
        }
        
        $category_id = isset($_POST['category_id']) ? absint($_POST['category_id']) : 0;
        
        global $wpdb;
        
        // Check if category has FAQs
        $faq_count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}dotes_faq_items WHERE category_id = %d",
            $category_id
        ));
        
        if ($faq_count > 0) {
            wp_send_json_error(__('Não é possível excluir uma categoria que possui FAQs.', 'dotes-faq-generator'));
        }
        
        $result = $wpdb->delete(
            $wpdb->prefix . 'dotes_faq_categories',
            array('id' => $category_id),
            array('%d')
        );
        
        if ($result) {
            wp_send_json_success(__('Categoria excluída com sucesso!', 'dotes-faq-generator'));
        } else {
            wp_send_json_error(__('Erro ao excluir categoria.', 'dotes-faq-generator'));
        }
    }
}
