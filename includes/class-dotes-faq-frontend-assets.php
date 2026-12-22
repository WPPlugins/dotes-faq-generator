<?php
/**
 * Frontend asset loading (stylesheet and behaviour script).
 *
 * @package Dotes_FAQ_Generator
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class Dotes_FAQ_Frontend_Assets {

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
     * Enqueue frontend scripts
     * OPTIMIZED: Only load when the page has a FAQ shortcode/block or FAQs inserted automatically
     */
    public function enqueue_frontend_scripts() {
        if (!$this->should_load_frontend_assets()) {
            return;
        }
        
        $this->enqueue_style();
        $this->enqueue_script();
    }

    /**
     * Check if frontend assets should be loaded on current page
     *
     * FAQs rendered later (widgets, archives) still enqueue the assets while
     * rendering; this check only lets them load in the page head.
     */
    private function should_load_frontend_assets() {
        global $post;
        
        $load = false;
        
        // Shortcode or block in the current post
        if (is_a($post, 'WP_Post') && (has_shortcode($post->post_content, 'dotes_faq') || has_block('dotes-faq/faq', $post))) {
            $load = true;
        }
        
        // FAQs selected in the post metabox
        if (!$load && is_singular($this->plugin->metabox->get_post_types()) && is_a($post, 'WP_Post')) {
            $faq_settings = get_post_meta($post->ID, '_dotes_faq_settings', true);
            $load = is_array($faq_settings) && !empty($faq_settings['auto_insert']) && !empty($faq_settings['selected_faqs']);
        }
        
        /**
         * Filters whether the FAQ stylesheet and script load in the page head
         * (extensions that insert FAQs automatically return true).
         *
         * @param bool $load Whether to load.
         */
        return (bool) apply_filters('dotes_faq_should_load_assets', $load);
    }

    /**
     * Enqueue the frontend stylesheet (once) with the colour variables.
     */
    public function enqueue_style() {
        if (wp_style_is('dotes-faq-frontend', 'enqueued') || wp_style_is('dotes-faq-frontend', 'done')) {
            return;
        }
        wp_enqueue_style('dotes-faq-frontend', DOTES_FAQ_GENERATOR_PLUGIN_URL . 'css/frontend.css', array(), DOTES_FAQ_GENERATOR_VERSION);
        wp_add_inline_style('dotes-faq-frontend', $this->plugin->inline_assets->get_global_inline_css($this->plugin->settings->get_current_settings()));
    }

    /**
     * Enqueue the frontend behaviour script (once) with its configuration.
     */
    public function enqueue_script() {
        if (wp_script_is('dotes-faq-frontend', 'enqueued') || wp_script_is('dotes-faq-frontend', 'done')) {
            return;
        }
        $settings = $this->plugin->settings->get_current_settings();
        wp_enqueue_script('dotes-faq-frontend', DOTES_FAQ_GENERATOR_PLUGIN_URL . 'js/frontend.js', array('jquery'), DOTES_FAQ_GENERATOR_VERSION, true);
        wp_localize_script('dotes-faq-frontend', 'dotes_faq_frontend', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('dotes_faq_helpful'),
            'default_mode' => $settings['default_mode'] ?? 'accordion',
            'auto_open_first' => !empty($settings['auto_open_first']),
            'i18n' => array(
                'no_results' => !empty($settings['no_results_text']) ? $settings['no_results_text'] : __('Nenhuma pergunta encontrada.', 'dotes-faq-generator'),
                'thanks' => !empty($settings['thanks_text']) ? $settings['thanks_text'] : __('Obrigado pelo seu feedback!', 'dotes-faq-generator'),
                'already_voted' => __('Você já avaliou esta FAQ como:', 'dotes-faq-generator'),
                'helpful' => __('Útil', 'dotes-faq-generator'),
                'not_helpful' => __('Não útil', 'dotes-faq-generator'),
                'yes' => __('Sim', 'dotes-faq-generator'),
                'no' => __('Não', 'dotes-faq-generator'),
                'vote_error' => __('Your vote could not be saved. Please reload the page and try again.', 'dotes-faq-generator'),
            ),
        ));
    }
}
