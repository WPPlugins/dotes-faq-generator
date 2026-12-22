<?php
/**
 * AJAX: FAQ group listing (DataTables), read, delete and toggle.
 *
 * @package Dotes_FAQ_Generator
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class Dotes_FAQ_Ajax_Groups {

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
     * Columns of the FAQ list (DataTables), in display order.
     *
     * @return array key => array( 'label' => string, 'width' => string, 'orderby' => SQL column or '' )
     */
    public function get_table_columns() {
        $columns = array(
            'faq' => array('label' => __('FAQ', 'dotes-faq-generator'), 'width' => '120px', 'orderby' => 'g.created_at'),
            'title' => array('label' => __('Título/Descrição', 'dotes-faq-generator'), 'width' => '', 'orderby' => 'g.title'),
            'questions' => array('label' => __('Perguntas', 'dotes-faq-generator'), 'width' => '80px', 'orderby' => ''),
            'category' => array('label' => __('Categoria', 'dotes-faq-generator'), 'width' => '100px', 'orderby' => 'c.name'),
            'status' => array('label' => __('Status', 'dotes-faq-generator'), 'width' => '80px', 'orderby' => 'g.is_active'),
            'votes' => array('label' => __('Avaliações', 'dotes-faq-generator'), 'width' => '120px', 'orderby' => ''),
        );
        
        /**
         * Filters the columns of the FAQ list. Cells come from the dotes_faq_datatable_row filter.
         * Columns added here cannot be sorted ("orderby" is ignored).
         *
         * @param array $columns key => array( 'label' => string, 'width' => string ).
         */
        $extra = (array) apply_filters('dotes_faq_datatable_columns', array());
        foreach ($extra as $key => $column) {
            if (!isset($columns[$key])) {
                $columns[sanitize_key($key)] = array('label' => (string) ($column['label'] ?? $key), 'width' => (string) ($column['width'] ?? ''), 'orderby' => '');
            }
        }
        
        $columns['actions'] = array('label' => __('Ações', 'dotes-faq-generator'), 'width' => '120px', 'orderby' => '');
        
        return $columns;
    }

    /**
     * AJAX: Get FAQs for DataTables
     */
    public function ajax_get_faqs_datatable() {
        check_ajax_referer('dotes_faq_admin_nonce', 'nonce');
        
        if (!current_user_can(Dotes_FAQ_Generator::capability())) {
            wp_send_json_error(__('Permissão negada.', 'dotes-faq-generator'));
        }
        
        global $wpdb;
        
        // DataTables parameters
        // phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every value is cast or whitelisted below.
        $draw = isset($_POST['draw']) ? absint($_POST['draw']) : 0;
        $start = isset($_POST['start']) ? absint($_POST['start']) : 0;
        $length = isset($_POST['length']) ? absint($_POST['length']) : 10;
        $search_value = isset($_POST['search']['value']) ? sanitize_text_field(wp_unslash($_POST['search']['value'])) : '';
        $order_column = isset($_POST['order'][0]['column']) ? absint($_POST['order'][0]['column']) : 0;
        $order_dir = (isset($_POST['order'][0]['dir']) && 'asc' === strtolower(sanitize_key(wp_unslash($_POST['order'][0]['dir'])))) ? 'ASC' : 'DESC';
        // phpcs:enable
        if ($length < 1 || $length > 500) {
            $length = 10;
        }
        
        // Column mapping (whitelist)
        $columns = $this->get_table_columns();
        $orderby = array_values(wp_list_pluck($columns, 'orderby'));
        $order_column_name = !empty($orderby[$order_column]) ? $orderby[$order_column] : 'g.created_at';
        
        // Search filter (switched on/off by a flag so the SQL stays a single literal)
        $has_search = empty($search_value) ? 0 : 1;
        $like = '%' . $wpdb->esc_like($search_value) . '%';
        
        // Get total records
        $total_records = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}dotes_faq_groups g 
             LEFT JOIN {$wpdb->prefix}dotes_faq_categories c ON g.category_id = c.id 
             WHERE (%d = 0 OR g.title LIKE %s OR g.description LIKE %s OR c.name LIKE %s)",
            $has_search, $like, $like, $like
        ));
        
        // Get filtered records with aggregated data. $order_column_name and $order_dir come from whitelists above.
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        $data = $wpdb->get_results($wpdb->prepare(
            "SELECT g.*, 
                    c.name as category_name, 
                    c.color as category_color,
                    (SELECT COUNT(*) FROM {$wpdb->prefix}dotes_faq_items i WHERE i.faq_group_id = g.id) as question_count,
                    (SELECT COALESCE(SUM(i.helpful_count), 0) FROM {$wpdb->prefix}dotes_faq_items i WHERE i.faq_group_id = g.id AND i.is_active = 1) as helpful_total,
                    (SELECT COALESCE(SUM(i.not_helpful_count), 0) FROM {$wpdb->prefix}dotes_faq_items i WHERE i.faq_group_id = g.id AND i.is_active = 1) as not_helpful_total
             FROM {$wpdb->prefix}dotes_faq_groups g 
             LEFT JOIN {$wpdb->prefix}dotes_faq_categories c ON g.category_id = c.id 
             WHERE (%d = 0 OR g.title LIKE %s OR g.description LIKE %s OR c.name LIKE %s)
             ORDER BY {$order_column_name} {$order_dir} LIMIT %d, %d",
            $has_search, $like, $like, $like, $start, $length
        ));
        // phpcs:enable
        
        // Format data for DataTables
        $formatted_data = array();
        foreach ($data as $row) {
            $actions = '<div class="btn-group">';
            $actions .= '<button class="btn btn-sm btn-primary edit-faq-group" data-id="' . absint($row->id) . '" title="' . esc_attr__('Editar FAQ', 'dotes-faq-generator') . '"><i class="fas fa-edit"></i></button>';
            $actions .= '<button class="btn btn-sm btn-' . ($row->is_active ? 'success' : 'secondary') . ' toggle-faq-group" data-id="' . absint($row->id) . '" title="' . esc_attr($row->is_active ? __('FAQ ativa: clique para desativar', 'dotes-faq-generator') : __('FAQ inativa: clique para ativar', 'dotes-faq-generator')) . '"><i class="fas fa-' . ($row->is_active ? 'eye' : 'eye-slash') . '"></i></button>';
            $actions .= '<button class="btn btn-sm btn-danger delete-faq-group" data-id="' . absint($row->id) . '" title="' . esc_attr__('Excluir FAQ', 'dotes-faq-generator') . '"><i class="fas fa-trash"></i></button>';
            $actions .= '</div>';
            
            // FAQ ID + Data/Hora
            $faq_identifier = '<div class="faq-identifier">';
            $faq_identifier .= '<strong>FAQ #' . esc_html(absint($row->id)) . '</strong><br>';
            $faq_identifier .= '<small class="text-muted">' . esc_html(mysql2date(get_option('date_format') . ' ' . get_option('time_format'), $row->created_at)) . '</small>';
            $faq_identifier .= '</div>';
            
            // Título/Descrição
            $title_preview = $row->title ? 
                esc_html(mb_strlen($row->title) > 50 ? mb_substr($row->title, 0, 50) . '...' : $row->title) :
                '<em class="text-muted">' . esc_html__('Sem título', 'dotes-faq-generator') . '</em>';
            
            $description_preview = '';
            if ($row->description) {
                $desc_text = wp_strip_all_tags($row->description);
                $description_preview = '<br><small class="text-muted">' . 
                    esc_html(mb_strlen($desc_text) > 60 ? mb_substr($desc_text, 0, 60) . '...' : $desc_text) . 
                    '</small>';
            }
            
            $title_column = '<div class="faq-title">' . $title_preview . $description_preview . '</div>';
            
            // Quantidade de perguntas
            $question_count = intval($row->question_count);
            /* translators: %d: number of questions. */
            $questions_badge = '<span class="badge badge-info">' . esc_html(sprintf(_n('%d pergunta', '%d perguntas', $question_count, 'dotes-faq-generator'), $question_count)) . '</span>';
            
            // Categoria
            $category_badge = '<span class="badge" style="background-color: ' . esc_attr(sanitize_hex_color($row->category_color) ?: '#075e54') . '; color: white;">' . 
                             esc_html($row->category_name ?: '—') . '</span>';
            
            // Status
            $status_badge = $row->is_active ? 
                '<span class="badge badge-success"><i class="fas fa-check"></i> ' . esc_html__('Ativa', 'dotes-faq-generator') . '</span>' : 
                '<span class="badge badge-secondary"><i class="fas fa-pause"></i> ' . esc_html__('Inativa', 'dotes-faq-generator') . '</span>';
            
            // Votes "foi útil?" of the questions (all time); reports per period are in the Pro add-on.
            $helpful = (int) $row->helpful_total;
            $not_helpful = (int) $row->not_helpful_total;
            if ($helpful + $not_helpful) {
                $rate = (int) round($helpful / ($helpful + $not_helpful) * 100);
                /* translators: 1: helpful votes, 2: not helpful votes, 3: share of helpful votes. */
                $votes_cell = '<span class="dotes-faq-votes" title="' . esc_attr(sprintf(__('%1$d útil, %2$d não útil', 'dotes-faq-generator'), $helpful, $not_helpful)) . '">👍 ' . esc_html(number_format_i18n($helpful)) . ' · 👎 ' . esc_html(number_format_i18n($not_helpful)) . '<br><small class="text-muted">' . esc_html(sprintf(__('%d%% útil', 'dotes-faq-generator'), $rate)) . '</small></span>';
            } else {
                $votes_cell = '<span class="text-muted">' . esc_html__('Sem votos', 'dotes-faq-generator') . '</span>';
            }
            
            $cells = array(
                'faq' => $faq_identifier,
                'title' => $title_column,
                'questions' => $questions_badge,
                'category' => $category_badge,
                'status' => $status_badge,
                'votes' => $votes_cell,
                'actions' => $actions,
            );
            
            /**
             * Filters the cells of one row of the FAQ list (one per column key, HTML).
             *
             * @param array  $cells Cells.
             * @param object $row   Group row (with category_name and question_count).
             */
            $cells = (array) apply_filters('dotes_faq_datatable_row', $cells, $row);
            
            $line = array();
            foreach (array_keys($columns) as $key) {
                $line[] = isset($cells[$key]) ? (string) $cells[$key] : '';
            }
            $formatted_data[] = $line;
        }
        
        // Return DataTables response
        wp_send_json(array(
            'draw' => $draw,
            'recordsTotal' => $total_records,
            'recordsFiltered' => $total_records,
            'data' => $formatted_data
        ));
    }

    /**
     * Get FAQ group data for editing
     */
    public function ajax_get_faq_group() {
        check_ajax_referer('dotes_faq_admin_nonce', 'nonce');
        
        if (!current_user_can(Dotes_FAQ_Generator::capability())) {
            wp_send_json_error(__('Permissão negada.', 'dotes-faq-generator'));
        }
        
        $group_id = isset($_POST['group_id']) ? absint($_POST['group_id']) : 0;
        
        if (!$group_id) {
            wp_send_json_error(__('ID do grupo inválido.', 'dotes-faq-generator'));
        }
        
        global $wpdb;
        $table_items = $wpdb->prefix . 'dotes_faq_items';
        $table_groups = $wpdb->prefix . 'dotes_faq_groups';
        
        // Get group data first
        $group = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM %i WHERE id = %d",
            $table_groups,
            $group_id
        ));
        
        if (!$group) {
            wp_send_json_error(__('Grupo não encontrado.', 'dotes-faq-generator'));
        }
        
        // Get all FAQ items for this group
        $faqs = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM %i WHERE faq_group_id = %d ORDER BY sort_order ASC, id ASC",
            $table_items,
            $group_id
        ));
        
        if (empty($faqs)) {
            wp_send_json_error(__('Nenhuma pergunta encontrada neste grupo.', 'dotes-faq-generator'));
        }
        
        $first_faq = $faqs[0];
        
        // Format questions array
        $questions = array();
        foreach ($faqs as $faq) {
            $questions[] = array(
                'id' => $faq->id,
                'question' => $faq->question,
                'answer' => $faq->answer
            );
        }
        
        $response = array(
            'group_id' => $group_id,
            'title' => $group->title,
            'description' => $group->description,
            'category_id' => $group->category_id,
            'featured' => $group->featured,
            'questions' => $questions,
            // The group keeps the per-FAQ fields; old groups only had them on the questions.
            'meta_data' => $group->meta_data ? $group->meta_data : $first_faq->meta_data
        );
        
        /**
         * Filters the group data sent to the FAQ editor modal (extensions add their fields).
         *
         * @param array  $response Group data.
         * @param object $group    Group row.
         */
        wp_send_json_success((array) apply_filters('dotes_faq_group_response', $response, $group));
    }

    /**
     * Delete FAQ group
     */
    public function ajax_delete_faq_group() {
        check_ajax_referer('dotes_faq_admin_nonce', 'nonce');
        
        if (!current_user_can(Dotes_FAQ_Generator::capability())) {
            wp_send_json_error(__('Permissão negada.', 'dotes-faq-generator'));
        }
        
        $group_id = isset($_POST['group_id']) ? absint($_POST['group_id']) : 0;
        
        if (!$group_id) {
            wp_send_json_error(__('ID do grupo inválido.', 'dotes-faq-generator'));
        }
        
        global $wpdb;
        $table_items = $wpdb->prefix . 'dotes_faq_items';
        
        // Delete all FAQ items in this group
        $result = $wpdb->delete(
            $table_items,
            array('faq_group_id' => $group_id),
            array('%d')
        );
        
        if ($result === false) {
            wp_send_json_error(__('Erro ao excluir FAQ.', 'dotes-faq-generator'));
        }
        
        // The group row goes too (it used to stay behind, empty and still listed).
        $wpdb->delete($wpdb->prefix . 'dotes_faq_groups', array('id' => $group_id), array('%d'));
        
        /** This action is documented in includes/class-dotes-faq-ajax-items.php */
        do_action('dotes_faq_deleted', (int) $group_id, 'group');
        
        wp_send_json_success(__('FAQ deleted.', 'dotes-faq-generator'));
    }

    /**
     * Toggle FAQ group status
     */
    public function ajax_toggle_group_status() {
        check_ajax_referer('dotes_faq_admin_nonce', 'nonce');
        
        if (!current_user_can(Dotes_FAQ_Generator::capability())) {
            wp_send_json_error(__('Permissão negada.', 'dotes-faq-generator'));
        }
        
        $group_id = isset($_POST['group_id']) ? absint($_POST['group_id']) : 0;
        
        if (!$group_id) {
            wp_send_json_error(__('ID do grupo inválido.', 'dotes-faq-generator'));
        }
        
        global $wpdb;
        $table_groups = $wpdb->prefix . 'dotes_faq_groups';
        $current = $wpdb->get_var($wpdb->prepare("SELECT is_active FROM %i WHERE id = %d", $table_groups, $group_id));
        
        if (null === $current) {
            wp_send_json_error(__('FAQ não encontrada.', 'dotes-faq-generator'));
        }
        
        // The group status is what the list and the site read. The questions keep their own
        // is_active (0 marks questions removed from the group), so they are not touched.
        $status = $current ? 0 : 1;
        if (false === $wpdb->update($table_groups, array('is_active' => $status, 'updated_at' => current_time('mysql')), array('id' => $group_id), array('%d', '%s'), array('%d'))) {
            wp_send_json_error(__('Erro ao atualizar status.', 'dotes-faq-generator'));
        }
        
        /** This action is documented in includes/class-dotes-faq-ajax-save.php */
        do_action('dotes_faq_group_saved', $group_id, array());
        
        wp_send_json_success(array('is_active' => $status));
    }
}
