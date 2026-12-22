<?php
/**
 * Admin and editor assets (scripts, styles, editor buttons).
 *
 * @package Dotes_FAQ_Generator
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class Dotes_FAQ_Admin_Assets {

    /**
     * Main plugin instance.
     *
     * @var Dotes_FAQ_Generator
     */
    private $plugin;

    public function __construct($plugin) {
        $this->plugin = $plugin;
    }

    public function admin_scripts($hook) {
        // Load on plugin pages
        $plugin_pages = strpos($hook, 'dotes-faq-generator') !== false;
        
        // Load on post/page edit pages (metabox)
        $post_pages = in_array($hook, array('post.php', 'post-new.php'));
        
        // Only load on relevant pages
        if (!$plugin_pages && !$post_pages) {
            return;
        }
        
        // Always load basic styles and scripts on our pages
        wp_enqueue_style(
            'dotes-faq-admin',
            DOTES_FAQ_GENERATOR_PLUGIN_URL . 'css/admin.css',
            array(),
            DOTES_FAQ_GENERATOR_VERSION
        );
        
        wp_enqueue_script('jquery');
        
        // Load admin JavaScript (includes fancy checkbox counter)
        wp_enqueue_script(
            'dotes-faq-admin-js',
            DOTES_FAQ_GENERATOR_PLUGIN_URL . 'js/admin.js',
            $plugin_pages ? array('jquery', 'wp-i18n', 'dotes-faq-datatables-js') : array('jquery', 'wp-i18n'),
            DOTES_FAQ_GENERATOR_VERSION,
            true
        );
        wp_set_script_translations('dotes-faq-admin-js', 'dotes-faq-generator', dotes_faq_generator_script_translations_path());
        
        // Localize admin script
        wp_localize_script('dotes-faq-admin-js', 'dotesFaqAdmin', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('dotes_faq_admin_nonce'),
        ));
        
        // Only load additional resources on plugin pages
        if (!$plugin_pages) {
            return;
        }
        
        // Settings page shell (header, tab fade, save bar) and the "Pro" tab showcase.
        wp_enqueue_style('dotes-faq-admin-ui', DOTES_FAQ_GENERATOR_PLUGIN_URL . 'css/admin-ui.css', array('dotes-faq-admin'), DOTES_FAQ_GENERATOR_VERSION);
        wp_enqueue_style('dotes-faq-admin-pro-showcase', DOTES_FAQ_GENERATOR_PLUGIN_URL . 'css/admin-pro-showcase.css', array('dotes-faq-admin-ui'), DOTES_FAQ_GENERATOR_VERSION);
        
        // Enqueue Font Awesome (only on plugin pages)
        wp_enqueue_style(
            'dotes-faq-font-awesome',
            DOTES_FAQ_GENERATOR_PLUGIN_URL . 'assets/vendor/fontawesome/css/all.min.css',
            array(),
            '6.7.2'
        );
        
        // Enqueue WordPress Color Picker
        wp_enqueue_style('wp-color-picker');
        wp_enqueue_script('wp-color-picker');
        
        // Enqueue TinyMCE
        wp_enqueue_editor();
        wp_enqueue_media();
        wp_enqueue_script('editor');
        wp_enqueue_script('wp-tinymce');
        
        // Enqueue DataTables
        wp_enqueue_style(
            'dotes-faq-datatables',
            DOTES_FAQ_GENERATOR_PLUGIN_URL . 'assets/vendor/datatables/dataTables.bootstrap4.min.css',
            array(),
            '3.1.5'
        );
        
        wp_enqueue_script(
            'dotes-faq-datatables-js',
            DOTES_FAQ_GENERATOR_PLUGIN_URL . 'assets/vendor/datatables/dataTables.min.js',
            array('jquery'),
            '3.1.5',
            true
        );
        
        wp_enqueue_script(
            'dotes-faq-datatables-bs4',
            DOTES_FAQ_GENERATOR_PLUGIN_URL . 'assets/vendor/datatables/dataTables.bootstrap4.min.js',
            array('dotes-faq-datatables-js'),
            '3.1.5',
            true
        );
        
        // Localize admin script
        wp_localize_script('dotes-faq-admin-js', 'dotesFaqAdmin', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('dotes_faq_admin_nonce'),
            'table_columns' => $this->table_columns(),
        ));
        
        // Admin page behaviour (tabs, preview, editors)
        wp_enqueue_script(
            'dotes-faq-admin-page',
            DOTES_FAQ_GENERATOR_PLUGIN_URL . 'js/admin-page.js',
            array('jquery', 'dotes-faq-admin-js'),
            DOTES_FAQ_GENERATOR_VERSION,
            true // After admin.js, so its "dotesFaq:tabShown" listeners exist when the first tab is shown.
        );
    }

    /**
     * Columns of the FAQ list for DataTables.
     *
     * @return array[]
     */
    private function table_columns() {
        $columns = array();
        foreach ($this->plugin->ajax_groups->get_table_columns() as $key => $column) {
            $columns[] = array(
                'key' => $key,
                'label' => $column['label'],
                'width' => $column['width'],
                'orderable' => '' !== $column['orderby'],
            );
        }
        return $columns;
    }

    public function enqueue_gutenberg_assets() {
        // Post editor only (the widgets and site editors have no FAQ modal), for users who can create FAQs.
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        if (!$screen || 'post' !== $screen->base || !current_user_can(Dotes_FAQ_Generator::capability())) {
            return;
        }

        wp_enqueue_script(
            'dotes-faq-gutenberg',
            DOTES_FAQ_GENERATOR_PLUGIN_URL . 'js/gutenberg-faq-button.js',
            array('wp-plugins', 'wp-element', 'wp-components', 'wp-i18n', 'wp-editor', 'wp-edit-post'),
            DOTES_FAQ_GENERATOR_VERSION,
            true
        );
        wp_set_script_translations('dotes-faq-gutenberg', 'dotes-faq-generator', dotes_faq_generator_script_translations_path());
        
        wp_enqueue_style(
            'dotes-faq-gutenberg',
            DOTES_FAQ_GENERATOR_PLUGIN_URL . 'css/gutenberg-faq-button.css',
            array(),
            DOTES_FAQ_GENERATOR_VERSION
        );
        
        wp_localize_script('dotes-faq-gutenberg', 'dotesFaqGutenberg', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('dotes_faq_admin_nonce')
        ));
        
    }

    public function add_classic_editor_button() {
        global $post;
        
        if (!$post || !in_array($post->post_type, $this->plugin->metabox->get_post_types(), true) || !current_user_can(Dotes_FAQ_Generator::capability())) {
            return;
        }
        
        echo '<button type="button" id="dotes-faq-classic-button" class="button">';
        echo '<span class="dashicons dashicons-editor-help" style="margin: 3px 4px 0 0;" aria-hidden="true"></span>';
        echo esc_html__('Insert FAQ', 'dotes-faq-generator');
        echo '</button>';
    }
}
