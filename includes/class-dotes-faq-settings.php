<?php
/**
 * Plugin settings: defaults, sanitization, AJAX save/reset.
 *
 * @package Dotes_FAQ_Generator
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class Dotes_FAQ_Settings {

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
     * Register settings
     */
    public function register_settings() {
        register_setting(
            'dotes_faq_generator_settings', 
            'dotes_faq_generator_settings',
            array($this, 'sanitize_settings')
        );
    }

    /**
     * Get default settings
     */
    public function get_default_settings() {
        $defaults = array(
            // Display mode
            'default_mode' => 'accordion',
            
            // Interface options
            'show_search' => true,
            'show_helpful_buttons' => true,
            'auto_open_first' => false,
            
            // SEO and Schema
            'enable_structured_data' => true,
            'ip_collection' => 'anonymize',
            
            // Performance
            'items_per_page' => 10,
            
            // Visual customization
            'primary_color' => '#075e54',
            'secondary_color' => '#25d366',
            
            // Custom texts
            'search_placeholder' => __('Buscar perguntas...', 'dotes-faq-generator'),
            'no_results_text' => __('Nenhuma pergunta encontrada.', 'dotes-faq-generator'),
            'helpful_text' => __('Esta resposta foi útil?', 'dotes-faq-generator'),
            'thanks_text' => __('Obrigado pelo seu feedback!', 'dotes-faq-generator'),
        );
        
        /**
         * Filters the default plugin settings (Pro: extra settings).
         *
         * @param array $defaults Defaults.
         */
        return (array) apply_filters('dotes_faq_default_settings', $defaults);
    }

    /**
     * Get current settings
     * OPTIMIZED: Cache settings to avoid repeated database calls
     */
    public function get_current_settings() {
        // Use static cache for settings within same request
        static $settings_cache = null;
        
        if ($settings_cache === null) {
            $defaults = $this->get_default_settings();
            $saved = get_option('dotes_faq_generator_settings', array());
            $settings_cache = wp_parse_args($saved, $defaults);
        }
        
        return $settings_cache;
    }

    /**
     * Sanitize settings
     */
    public function sanitize_settings($settings) {
        $sanitized = array();
        $defaults = $this->get_default_settings();
        
        $stored = wp_parse_args((array) get_option('dotes_faq_generator_settings', array()), $defaults);
        
        // Nothing to sanitize (e.g. a backup without settings): keep what is stored. Returning the
        // defaults here used to switch every checkbox on.
        if (!is_array($settings) || empty($settings)) {
            return $stored;
        }
        
        // Each settings tab posts only its own fields, with "_section" (geral, pro...): unchecked
        // boxes of the other tabs must not be switched off. Without "_section" (import, code)
        // every field is processed.
        $section = isset($settings['_section']) ? sanitize_key($settings['_section']) : 'all';
        
        if ('geral' !== $section && 'all' !== $section) {
            $sanitized = array_intersect_key($stored, $defaults);
            unset($sanitized['enabled']);
            /** This filter is documented below. */
            $sanitized = (array) apply_filters('dotes_faq_sanitize_settings', $sanitized, $settings);
            foreach ($stored as $key => $value) {
                if (!array_key_exists($key, $sanitized) && is_scalar($value) && 'enabled' !== $key) {
                    $sanitized[$key] = $value;
                }
            }
            return $sanitized;
        }
        
        // Display mode
        $allowed_modes = array_keys($this->plugin->get_display_modes());
        $sanitized['default_mode'] = isset($settings['default_mode']) && in_array($settings['default_mode'], $allowed_modes) ? $settings['default_mode'] : $defaults['default_mode'];
        
        // Interface options - checkboxes desmarcados não enviam dados
        $sanitized['show_search'] = !empty($settings['show_search']);
        $sanitized['show_helpful_buttons'] = !empty($settings['show_helpful_buttons']);
        $sanitized['auto_open_first'] = !empty($settings['auto_open_first']);
        
        // SEO and Schema - checkboxes desmarcados não enviam dados
        $sanitized['enable_structured_data'] = !empty($settings['enable_structured_data']);
        $sanitized['ip_collection'] = (isset($settings['ip_collection']) && 'off' === $settings['ip_collection']) ? 'off' : 'anonymize';
        
        // Performance - checkboxes desmarcados não enviam dados
        $sanitized['items_per_page'] = isset($settings['items_per_page']) ? max(1, min(100, (int) $settings['items_per_page'])) : 10;
        
        // Visual customization
        $sanitized['primary_color'] = isset($settings['primary_color']) ? $this->sanitize_color($settings['primary_color']) : '#075e54';
        $sanitized['secondary_color'] = isset($settings['secondary_color']) ? $this->sanitize_color($settings['secondary_color']) : '#25d366';
        
        // Custom texts
        $sanitized['search_placeholder'] = isset($settings['search_placeholder']) ? sanitize_text_field($settings['search_placeholder']) : $defaults['search_placeholder'];
        $sanitized['no_results_text'] = isset($settings['no_results_text']) ? sanitize_text_field($settings['no_results_text']) : $defaults['no_results_text'];
        $sanitized['helpful_text'] = isset($settings['helpful_text']) ? sanitize_text_field($settings['helpful_text']) : $defaults['helpful_text'];
        $sanitized['thanks_text'] = isset($settings['thanks_text']) ? sanitize_text_field($settings['thanks_text']) : $defaults['thanks_text'];
        
        /**
         * Filters the sanitized settings before they are stored (Pro: sanitize its own keys).
         *
         * @param array $sanitized Sanitized settings.
         * @param array $settings  Raw input.
         */
        $sanitized = (array) apply_filters('dotes_faq_sanitize_settings', $sanitized, $settings);
        
        // Keep stored keys that nobody sanitized (settings of an inactive extension).
        foreach ($stored as $key => $value) {
            if (!array_key_exists($key, $sanitized) && is_scalar($value) && 'enabled' !== $key) {
                $sanitized[$key] = $value;
            }
        }
        
        return $sanitized;
    }

    /**
     * Sanitize color value
     */
    private function sanitize_color($color) {
        if (empty($color)) {
            return '';
        }
        
        // Remove # if present
        $color = ltrim($color, '#');
        
        // Check if it's a valid hex color
        if (preg_match('/^[a-fA-F0-9]{6}$/', $color)) {
            return '#' . $color;
        } elseif (preg_match('/^[a-fA-F0-9]{3}$/', $color)) {
            return '#' . $color;
        }
        
        return '';
    }
}
