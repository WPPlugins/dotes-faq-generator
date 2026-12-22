<?php
/**
 * Global FAQ modal for the post editor (create a FAQ and insert it).
 *
 * @package Dotes_FAQ_Generator
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class Dotes_FAQ_Editor_Modal {

    /**
     * Main plugin instance.
     *
     * @var Dotes_FAQ_Generator
     */
    private $plugin;

    public function __construct($plugin) {
        $this->plugin = $plugin;
    }

    public function add_global_faq_modal() {
        // Only on the post edit screens (the modal is opened from the editor; list screens such as edit.php don't use it).
        global $pagenow;
        if (!in_array($pagenow, array('post.php', 'post-new.php'), true) || !current_user_can(Dotes_FAQ_Generator::capability())) {
            return;
        }
        
        // Enqueue admin CSS for modal
        wp_enqueue_style(
            'dotes-faq-admin',
            DOTES_FAQ_GENERATOR_PLUGIN_URL . 'css/admin.css',
            array(),
            DOTES_FAQ_GENERATOR_VERSION
        );
        
        // Enqueue Font Awesome
        wp_enqueue_style(
            'dotes-faq-font-awesome',
            DOTES_FAQ_GENERATOR_PLUGIN_URL . 'assets/vendor/fontawesome/css/all.min.css',
            array(),
            '6.7.2'
        );
        
        // Modal tabs / post FAQ helpers (formerly inline; loaded before global-modal.js)
        wp_enqueue_style(
            'dotes-faq-editor-modal',
            DOTES_FAQ_GENERATOR_PLUGIN_URL . 'css/editor-modal.css',
            array(),
            DOTES_FAQ_GENERATOR_VERSION
        );
        wp_register_script(
            'dotes-faq-editor-modal',
            DOTES_FAQ_GENERATOR_PLUGIN_URL . 'js/editor-modal.js',
            array('jquery'),
            DOTES_FAQ_GENERATOR_VERSION,
            true
        );
        
        // Enqueue global modal script (after admin.js, whose localized dotesFaqAdmin it extends)
        $modal_deps = array('jquery', 'wp-i18n', 'dotes-faq-editor-modal');
        if (wp_script_is('dotes-faq-admin-js', 'registered')) {
            $modal_deps[] = 'dotes-faq-admin-js';
        }
        wp_enqueue_script(
            'dotes-faq-global-modal',
            DOTES_FAQ_GENERATOR_PLUGIN_URL . 'js/global-modal.js',
            $modal_deps,
            DOTES_FAQ_GENERATOR_VERSION,
            true
        );
        wp_set_script_translations('dotes-faq-global-modal', 'dotes-faq-generator', dotes_faq_generator_script_translations_path());
        
        // Get current context
        global $pagenow;
        $current_post_id = 0;
        $current_post_type = '';
        $is_editing_post = false;
        
        if (in_array($pagenow, array('post.php', 'post-new.php'))) {
            $is_editing_post = true;
            
            // The post being edited (post.php) or the type of the new post (post-new.php).
            $current_post = get_post();
            $screen = function_exists('get_current_screen') ? get_current_screen() : null;
            if ($current_post && 'post.php' === $pagenow) {
                $current_post_id = (int) $current_post->ID;
                $current_post_type = $current_post->post_type;
            } else {
                $current_post_type = $screen && $screen->post_type ? $screen->post_type : 'post';
            }
        }
        
        // Data of the modal. Merged into dotesFaqAdmin instead of replacing it: admin.js
        // (Dotes_FAQ_Admin_Assets) localizes the same object on these screens.
        $modal_data = array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('dotes_faq_admin_nonce'),
            'context' => array(
                'is_editing_post' => $is_editing_post,
                'current_post_id' => $current_post_id,
                'current_post_type' => $current_post_type,
                'current_post_title' => $current_post_id ? get_the_title($current_post_id) : '',
                'pagenow' => $pagenow
            ),
            'strings' => array(
                'confirm_delete' => __('Are you sure you want to delete this FAQ?', 'dotes-faq-generator'),
                'saving' => __('Saving...', 'dotes-faq-generator'),
                'saved' => __('Saved!', 'dotes-faq-generator'),
                'error' => __('Error!', 'dotes-faq-generator'),
                'success' => __('Success!', 'dotes-faq-generator'),
                'loading' => __('Loading...', 'dotes-faq-generator')
            )
        );
        wp_add_inline_script(
            'dotes-faq-global-modal',
            'window.dotesFaqAdmin = Object.assign(window.dotesFaqAdmin || {}, ' . wp_json_encode($modal_data) . ');',
            'before'
        );
        
        ?>
<?php include DOTES_FAQ_GENERATOR_PLUGIN_PATH . 'templates/admin/editor-modal.php'; ?>
        <?php
    }
}
