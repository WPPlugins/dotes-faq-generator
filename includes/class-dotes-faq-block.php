<?php
/**
 * Native block "dotes-faq/faq" (server-side rendered with the shortcode renderer).
 *
 * @package Dotes_FAQ_Generator
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class Dotes_FAQ_Block {
    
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
     * Register the editor script and the block type (hooked on init).
     */
    public function register() {
        if (!function_exists('register_block_type')) {
            return;
        }
        
        wp_register_script(
            'dotes-faq-block-editor',
            DOTES_FAQ_GENERATOR_PLUGIN_URL . 'js/block-faq.js',
            array('wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n'),
            DOTES_FAQ_GENERATOR_VERSION,
            true
        );
        if (function_exists('wp_set_script_translations')) {
            wp_set_script_translations('dotes-faq-block-editor', 'dotes-faq-generator', dotes_faq_generator_script_translations_path());
        }
        
        register_block_type(DOTES_FAQ_GENERATOR_PLUGIN_PATH . 'blocks/faq', array(
            'render_callback' => array($this, 'render'),
        ));
    }
    
    /**
     * Pass the FAQ groups and categories to the block editor (enqueue_block_editor_assets).
     */
    public function editor_data() {
        global $wpdb;
        
        $groups = $wpdb->get_results(
            "SELECT id, title FROM {$wpdb->prefix}dotes_faq_groups WHERE is_active = 1 ORDER BY title ASC LIMIT 500"
        );
        $categories = $wpdb->get_results(
            "SELECT id, name, slug FROM {$wpdb->prefix}dotes_faq_categories WHERE is_active = 1 ORDER BY sort_order ASC, name ASC"
        );
        
        $settings = $this->plugin->settings->get_current_settings();
        
        wp_localize_script('dotes-faq-block-editor', 'dotesFaqBlock', array(
            'groups' => array_map(function ($group) {
                return array('value' => (int) $group->id, 'label' => $group->title);
            }, (array) $groups),
            'categories' => array_map(function ($category) {
                return array('value' => $category->slug, 'label' => $category->name);
            }, (array) $categories),
            'modes' => $this->plugin->get_display_modes(),
            'defaultMode' => $settings['default_mode'] ?? 'accordion',
        ));
    }
    
    /**
     * Render callback: map the block attributes onto the shortcode attributes.
     *
     * @param array $attributes Block attributes.
     * @return string
     */
    public function render($attributes) {
        $atts = array();
        
        if (!empty($attributes['id'])) {
            $atts['id'] = absint($attributes['id']);
        } elseif (!empty($attributes['category'])) {
            $atts['category'] = sanitize_title($attributes['category']);
        }
        if (!empty($attributes['limit'])) {
            $atts['limit'] = absint($attributes['limit']);
        }
        if (!empty($attributes['toggle'])) {
            $atts['toggle'] = sanitize_key($attributes['toggle']);
        }
        if (isset($attributes['title']) && '' !== $attributes['title']) {
            $atts['title'] = sanitize_text_field($attributes['title']);
        }
        $atts['search'] = !isset($attributes['search']) || $attributes['search'] ? 'true' : 'false';
        
        $html = $this->plugin->shortcode->render_faq_shortcode($atts);
        if ('' === $html) {
            return '';
        }
        
        return '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
    }
}
