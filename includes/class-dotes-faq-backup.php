<?php
/**
 * Backup: export and import of FAQs, categories and settings (extensions add their own data).
 *
 * @package Dotes_FAQ_Generator
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class Dotes_FAQ_Backup {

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
     * AJAX handler for data export
     */
    public function ajax_export_data() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Sem permissão para exportar dados.', 'dotes-faq-generator'));
        }
        
        if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'] ?? '')), 'dotes_faq_admin_nonce')) {
            wp_send_json_error(__('Token de segurança inválido.', 'dotes-faq-generator'));
        }
        
        // jQuery sends the checkbox states as "true"/"false".
        $include = array();
        foreach (array('faqs', 'categories', 'settings') as $section) {
            $include[$section] = isset($_POST['include_' . $section]) ? wp_validate_boolean(sanitize_text_field(wp_unslash($_POST['include_' . $section]))) : true;
        }
        // Sections added by extensions (checkboxes printed by the dotes_faq_export_options action).
        foreach (isset($_POST['include_extra']) ? array_map('sanitize_key', wp_unslash((array) $_POST['include_extra'])) : array() as $section) {
            $include[$section] = true;
        }
        
        try {
            $export_data = $this->generate_export_data($include);
            
            if (empty($export_data) || empty($export_data['data'])) {
                wp_send_json_error(__('Nenhum dado encontrado para exportação.', 'dotes-faq-generator'));
            }
        } catch (Exception $e) {
            /* translators: %s: error message. */
            wp_send_json_error(sprintf(__('Erro ao gerar dados de exportação: %s', 'dotes-faq-generator'), $e->getMessage()));
        }
        
        // Gerar arquivo de download
        $filename = 'dotes-faq-backup-' . gmdate('Y-m-d-H-i-s') . '.json';
        $json_data = wp_json_encode($export_data, JSON_PRETTY_PRINT);
        
        if (!$json_data) {
            /* translators: %s: error message. */
            wp_send_json_error(sprintf(__('Erro ao converter dados para JSON: %s', 'dotes-faq-generator'), json_last_error_msg()));
        }
        
        // Tentar diferentes abordagens para criar o arquivo
        $upload_result = $this->create_backup_file($filename, $json_data);
        
        if (!$upload_result['success']) {
            wp_send_json_error($upload_result['error']);
        }
        
        wp_send_json_success([
            'download_url' => $upload_result['url'],
            'filename' => $upload_result['filename'],
            'file_size' => $upload_result['file_size'],
            'total_items' => $this->count_export_items($export_data),
            'method_used' => $upload_result['method']
        ]);
    }

    /**
     * AJAX handler for data import
     */
    public function ajax_import_data() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Sem permissão para importar dados.', 'dotes-faq-generator'));
        }
        
        if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'] ?? '')), 'dotes_faq_admin_nonce')) {
            wp_send_json_error(__('Token de segurança inválido.', 'dotes-faq-generator'));
        }
        
        if (!isset($_FILES['import_file']['error'], $_FILES['import_file']['tmp_name']) || $_FILES['import_file']['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($_FILES['import_file']['tmp_name'])) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
            wp_send_json_error(__('Arquivo não encontrado ou erro no upload.', 'dotes-faq-generator'));
        }
        
        $file = $_FILES['import_file']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- uploaded file array: the name is only checked with wp_check_filetype() and tmp_name was validated with is_uploaded_file().
        $mode = sanitize_text_field(wp_unslash($_POST['import_mode'] ?? 'merge'));
        
        // Validar tipo de arquivo. wp_check_filetype() only knows the upload MIME list, which
        // has no "json" entry, so the extension is checked directly (the content is validated below).
        if ('json' !== strtolower((string) pathinfo(sanitize_file_name((string) $file['name']), PATHINFO_EXTENSION))) {
            wp_send_json_error(__('Apenas arquivos JSON são permitidos.', 'dotes-faq-generator'));
        }
        
        // Ler conteúdo do arquivo
        $file_content = file_get_contents($file['tmp_name']);
        $import_data = json_decode($file_content, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            /* translators: %s: value. */
            wp_send_json_error(sprintf(__('Arquivo JSON inválido: %s', 'dotes-faq-generator'), json_last_error_msg()));
        }
        
        // Validar estrutura do backup
        if (!$this->validate_import_data($import_data)) {
            wp_send_json_error(__('Estrutura do arquivo de backup inválida.', 'dotes-faq-generator'));
        }
        
        $result = $this->process_import_data($import_data, $mode);
        
        if ($result['success']) {
            $map = $result['map'];
            unset($result['map']);
            
            /**
             * Fires after a backup file is imported (extensions import their own data here).
             *
             * @param array  $import_data Imported data.
             * @param string $mode        merge|replace.
             * @param array  $result      Import counters.
             * @param array  $map         Old => new IDs: 'categories', 'groups', 'items'.
             */
            do_action('dotes_faq_import_after', $import_data, $mode, $result, $map);
            
            wp_send_json_success($result);
        } else {
            wp_send_json_error($result['message']);
        }
    }

    /**
     * Generate export data
     *
     * @param array $include Sections: faqs, categories, settings, plus the ones of extensions.
     * @return array
     */
    private function generate_export_data($include) {
        global $wpdb;
        
        $export_data = [
            'version' => DOTES_FAQ_GENERATOR_VERSION,
            'export_date' => current_time('mysql'),
            'site_url' => get_site_url(),
            'data' => []
        ];
        
        if (!empty($include['categories'])) {
            $export_data['data']['categories'] = $wpdb->get_results(
                "SELECT * FROM {$wpdb->prefix}dotes_faq_categories ORDER BY id ASC",
                ARRAY_A
            );
        }
        
        if (!empty($include['faqs'])) {
            // Export groups
            $export_data['data']['groups'] = $wpdb->get_results(
                "SELECT * FROM {$wpdb->prefix}dotes_faq_groups ORDER BY id ASC",
                ARRAY_A
            );
            
            // Export items
            $export_data['data']['items'] = $wpdb->get_results(
                "SELECT * FROM {$wpdb->prefix}dotes_faq_items ORDER BY id ASC",
                ARRAY_A
            );
        }
        
        if (!empty($include['settings'])) {
            $export_data['data']['settings'] = get_option('dotes_faq_generator_settings', []);
            $export_data['data']['db_version'] = get_option('dotes_faq_generator_db_version', '1.0');
        }
        
        /**
         * Filters the backup data before it is written to the export file.
         *
         * @param array $export_data Export data ('data' holds one array per table).
         * @param array $include     Selected sections (section => bool).
         */
        return (array) apply_filters('dotes_faq_export_data', $export_data, $include);
    }

    /**
     * Validate import data structure
     */
    private function validate_import_data($data) {
        if (!is_array($data)) return false;
        if (!isset($data['version']) || !isset($data['data'])) return false;
        if (!is_array($data['data'])) return false;
        
        return true;
    }

    /**
     * Process import data
     */
    private function process_import_data($import_data, $mode = 'merge') {
        global $wpdb;
        
        $result = [
            'success' => true,
            'message' => __('Importação realizada com sucesso!', 'dotes-faq-generator'),
            'imported' => [
                'categories' => 0,
                'groups' => 0,
                'items' => 0,
                'settings' => false
            ]
        ];
        
        $data = $import_data['data'];
        $tables = array(
            'categories' => $wpdb->prefix . 'dotes_faq_categories',
            'groups' => $wpdb->prefix . 'dotes_faq_groups',
            'items' => $wpdb->prefix . 'dotes_faq_items',
        );
        
        // Old ID => new ID, so relations survive the import (IDs are never reused).
        $map = array('categories' => array(), 'groups' => array(), 'items' => array());
        
        // Duplicate votes (unique keys) are skipped silently instead of printing DB errors into the JSON response.
        $suppress = $wpdb->suppress_errors(true);
        
        try {
            $wpdb->query('START TRANSACTION');
            
            // Replace mode: clear the plugin data. Categories are only cleared when the
            // file brings its own categories, so remaining FAQs never point to nothing.
            if ($mode === 'replace') {
                foreach (array('items', 'groups') as $key) {
                    $wpdb->query($wpdb->prepare('DELETE FROM %i', $tables[$key]));
                }
                // Votes point to the removed questions.
                $wpdb->query($wpdb->prepare('DELETE FROM %i', $wpdb->prefix . 'dotes_faq_helpful'));
                if (!empty($data['categories'])) {
                    $wpdb->query($wpdb->prepare('DELETE FROM %i', $tables['categories']));
                }
            }
            
            // Categories: reuse an existing category with the same slug (merge).
            foreach ((array) ($data['categories'] ?? array()) as $category) {
                $old_id = isset($category['id']) ? (int) $category['id'] : 0;
                $row = $this->import_row($tables['categories'], $category);
                if (empty($row['slug'])) {
                    continue;
                }
                $existing = (int) $wpdb->get_var($wpdb->prepare('SELECT id FROM %i WHERE slug = %s', $tables['categories'], $row['slug']));
                if ($existing) {
                    $map['categories'][$old_id] = $existing;
                    continue;
                }
                if ($wpdb->insert($tables['categories'], $row)) {
                    $map['categories'][$old_id] = (int) $wpdb->insert_id;
                    $result['imported']['categories']++;
                }
            }
            
            // Groups
            foreach ((array) ($data['groups'] ?? array()) as $group) {
                $old_id = isset($group['id']) ? (int) $group['id'] : 0;
                $row = $this->import_row($tables['groups'], $group);
                if (isset($row['category_id'])) {
                    $row['category_id'] = $this->map_id($map['categories'], $row['category_id']);
                }
                if ($wpdb->insert($tables['groups'], $row)) {
                    $map['groups'][$old_id] = (int) $wpdb->insert_id;
                    $result['imported']['groups']++;
                }
            }
            
            // Items
            foreach ((array) ($data['items'] ?? array()) as $item) {
                $old_id = isset($item['id']) ? (int) $item['id'] : 0;
                $row = $this->import_row($tables['items'], $item);
                if (isset($row['category_id'])) {
                    $row['category_id'] = $this->map_id($map['categories'], $row['category_id']);
                }
                if (!empty($row['faq_group_id'])) {
                    $row['faq_group_id'] = isset($map['groups'][(int) $row['faq_group_id']]) ? $map['groups'][(int) $row['faq_group_id']] : null;
                }
                if ($wpdb->insert($tables['items'], $row)) {
                    $map['items'][$old_id] = (int) $wpdb->insert_id;
                    $result['imported']['items']++;
                }
            }
            
            // Settings go through the same sanitization as the settings screen
            if (isset($data['settings']) && is_array($data['settings'])) {
                update_option('dotes_faq_generator_settings', $this->plugin->settings->sanitize_settings($data['settings']));
                $result['imported']['settings'] = true;
            }
            
            $wpdb->query('COMMIT');
            $wpdb->suppress_errors($suppress);
            
        } catch (Exception $e) {
            $wpdb->query('ROLLBACK');
            $wpdb->suppress_errors($suppress);
            return [
                'success' => false,
                /* translators: %s: error message. */
                'message' => sprintf(__('Erro durante a importação: %s', 'dotes-faq-generator'), $e->getMessage())
            ];
        }
        
        $result['map'] = $map;
        
        return $result;
    }

    /**
     * Keep only the columns that exist in the table (without the primary key).
     *
     * @param string $table Table name.
     * @param array  $row   Exported row.
     * @return array
     */
    private function import_row($table, $row) {
        static $columns = array();
        if (!isset($columns[$table])) {
            global $wpdb;
            $columns[$table] = $wpdb->get_col($wpdb->prepare('SHOW COLUMNS FROM %i', $table), 0);
        }
        $row = array_intersect_key((array) $row, array_flip($columns[$table]));
        unset($row['id']);

        // Imported files are untrusted: every value is sanitized like the editors do.
        foreach ($row as $column => $value) {
            if (null === $value) {
                continue;
            }
            if (!is_scalar($value)) {
                unset($row[$column]);
                continue;
            }
            $value = (string) $value;
            if (in_array($column, array('answer', 'description'), true)) {
                $row[$column] = wp_kses_post($value);
            } elseif ('slug' === $column) {
                $row[$column] = sanitize_title($value);
            } elseif ('color' === $column) {
                $row[$column] = sanitize_hex_color($value) ?: '#0073aa';
            } elseif ('icon' === $column) {
                $row[$column] = trim(preg_replace('/[^A-Za-z0-9_\- ]/', '', $value));
            } elseif ('meta_data' === $column) {
                $decoded = json_decode($value, true);
                $row[$column] = is_array($decoded) ? wp_json_encode($decoded) : wp_json_encode(array());
            } elseif (preg_match('/(^id$|_id$|_count$|^is_|^featured$|^sort_order$)/', $column)) {
                $row[$column] = (int) $value;
            } elseif (preg_match('/_at$/', $column)) {
                $row[$column] = preg_match('/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}$/', $value) ? $value : current_time('mysql');
            } else {
                $row[$column] = sanitize_text_field($value);
            }
        }
        // Dates are not filled by the database.
        foreach (array('created_at', 'updated_at') as $column) {
            if (in_array($column, $columns[$table], true) && empty($row[$column])) {
                $row[$column] = current_time('mysql');
            }
        }
        return $row;
    }

    /**
     * Translate an old ID through the import map (unknown IDs are kept).
     *
     * @param array $map Old => new IDs.
     * @param mixed $id  Old ID.
     * @return int
     */
    private function map_id($map, $id) {
        $id = (int) $id;
        return isset($map[$id]) ? $map[$id] : $id;
    }

    /**
     * Count items in export data
     */
    private function count_export_items($export_data) {
        $count = 0;
        
        if (isset($export_data['data']['categories'])) {
            $count += count($export_data['data']['categories']);
        }
        if (isset($export_data['data']['groups'])) {
            $count += count($export_data['data']['groups']);
        }
        if (isset($export_data['data']['items'])) {
            $count += count($export_data['data']['items']);
        }
        
        return $count;
    }

    /**
     * Create backup file with multiple fallback methods
     */
    private function create_backup_file($filename, $json_data) {
        $stored = Dotes_FAQ_Private_Files::store('dotes-faq-backup', 'json', $json_data);

        if (is_wp_error($stored)) {
            return [
                'success' => false,
                'error' => $stored->get_error_message()
            ];
        }

        return [
            'success' => true,
            'url' => $stored['url'],
            'filename' => $stored['filename'],
            'file_size' => $stored['size'],
            'method' => 'protected'
        ];
    }
}
