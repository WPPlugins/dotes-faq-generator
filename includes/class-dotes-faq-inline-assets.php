<?php
/**
 * CSS added to the frontend stylesheet: global colours and per-FAQ rules
 * supplied by extensions (always through wp_add_inline_style()).
 *
 * @package Dotes_FAQ_Generator
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class Dotes_FAQ_Inline_Assets {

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
     * Enqueue the frontend stylesheet and the per-FAQ CSS of a listing.
     *
     * @param array $settings Plugin settings.
     * @param array $faqs     Rendered item rows.
     * @return string Always '' (kept for callers that append the result).
     */
    public function get_frontend_css($settings, $faqs = array()) {
        // Static rules live in css/frontend.css (enqueued once, with the colours).
        $this->plugin->frontend_assets->enqueue_style();
        
        $css = '';
        foreach ($faqs as $faq) {
            $meta_data = json_decode((string) $faq->meta_data, true);
            if (is_array($meta_data) && $meta_data) {
                $css .= $this->item_css($meta_data, '.dotes-faq-item[data-faq-id="' . absint($faq->id) . '"]');
            }
        }
        
        $this->add_css($css);
        return '';
    }

    /**
     * Dynamic CSS added to the frontend stylesheet: colour variables.
     *
     * @param array $settings Plugin settings.
     * @return string
     */
    public function get_global_inline_css($settings) {
        $primary_color = sanitize_hex_color($settings['primary_color'] ?? '') ?: '#075e54';
        $secondary_color = sanitize_hex_color($settings['secondary_color'] ?? '') ?: '#25d366';
        
        return ':root{--dotes-faq-primary:' . $primary_color . ';--dotes-faq-secondary:' . $secondary_color . ';}';
    }

    /**
     * Per-FAQ CSS of a group or single FAQ.
     *
     * @param array|null $meta_data FAQ meta data.
     * @param string     $unique_id ID of the rendered container.
     * @return string Always '' (kept for callers that append the result).
     */
    public function generate_faq_styles($meta_data, $unique_id) {
        if (!empty($meta_data) && is_array($meta_data)) {
            $this->add_css($this->item_css($meta_data, '#' . sanitize_html_class($unique_id)));
        }
        return '';
    }

    /**
     * CSS rules of one FAQ.
     *
     * @param array  $meta_data FAQ meta data.
     * @param string $selector  Scope selector (container ID or item selector).
     * @return string
     */
    private function item_css($meta_data, $selector) {
        /**
         * Filters the CSS rules of one rendered FAQ (Pro: per-FAQ styles).
         * Return rules scoped to $selector, without a <style> tag.
         *
         * @param string $css       CSS rules.
         * @param array  $meta_data FAQ meta data.
         * @param string $selector  Scope selector.
         */
        return (string) apply_filters('dotes_faq_item_css', '', $meta_data, $selector);
    }

    /**
     * Add CSS rules to the page with wp_add_inline_style().
     *
     * FAQs are rendered after the page head, so the rules go to a style handle
     * printed in the footer (late styles); a new handle is used when it was printed.
     *
     * @param string $css CSS rules.
     */
    private function add_css($css) {
        static $count = 0;
        $css = trim(wp_strip_all_tags((string) $css));
        if ('' === $css) {
            return;
        }
        $handle = 'dotes-faq-items' . ($count ? '-' . $count : '');
        if (wp_style_is($handle, 'done')) {
            $count++;
            $handle = 'dotes-faq-items-' . $count;
        }
        if (!wp_style_is($handle, 'registered')) {
            wp_register_style($handle, false, array('dotes-faq-frontend'), DOTES_FAQ_GENERATOR_VERSION);
        }
        wp_enqueue_style($handle);
        wp_add_inline_style($handle, $css);
    }

    /**
     * Get frontend JavaScript
     */
    public function get_frontend_js($settings, $display_mode = 'accordion') {
        // The behaviour script is enqueued once per page (it used to be printed after every FAQ).
        $this->plugin->frontend_assets->enqueue_script();
        return '';
    }
}
