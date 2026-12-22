<?php
/**
 * FAQ HTML rendering (groups, single items, helpful buttons).
 *
 * @package Dotes_FAQ_Generator
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class Dotes_FAQ_Renderer {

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
     * Get single FAQ by ID
     */
    public function get_faq_by_id($faq_id) {
        global $wpdb;
        
        // First try as group
        $group = $wpdb->get_row($wpdb->prepare(
            "SELECT g.*, c.name as category_name, c.color as category_color 
             FROM {$wpdb->prefix}dotes_faq_groups g
             LEFT JOIN {$wpdb->prefix}dotes_faq_categories c ON g.category_id = c.id
             WHERE g.id = %d AND g.is_active = 1",
            intval($faq_id)
        ));
        
        if ($group) {
            // Get first question from this group to represent it
            $faq = $wpdb->get_row($wpdb->prepare(
                "SELECT f.*, c.name as category_name, c.color as category_color 
                 FROM {$wpdb->prefix}dotes_faq_items f
                 LEFT JOIN {$wpdb->prefix}dotes_faq_categories c ON f.category_id = c.id
                 WHERE f.faq_group_id = %d AND f.is_active = 1
                 ORDER BY f.sort_order ASC LIMIT 1",
                $group->id
            ));
            return $faq;
        }
        
        // Try as individual FAQ item
        return $wpdb->get_row($wpdb->prepare(
            "SELECT f.*, c.name as category_name, c.color as category_color 
             FROM {$wpdb->prefix}dotes_faq_items f
             LEFT JOIN {$wpdb->prefix}dotes_faq_categories c ON f.category_id = c.id
             WHERE f.id = %d AND f.is_active = 1",
            intval($faq_id)
        ));
    }

    /**
     * All active items behind a shortcode/selection ID: every question of a
     * group, or the single item when the ID is an individual FAQ.
     *
     * @param int $faq_id Group ID or item ID.
     * @return array
     */
    public function get_faq_items($faq_id) {
        global $wpdb;
        
        $group_id = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}dotes_faq_groups WHERE id = %d AND is_active = 1",
            intval($faq_id)
        ));
        
        if ($group_id) {
            return $wpdb->get_results($wpdb->prepare(
                "SELECT f.*, c.name as category_name, c.color as category_color 
                 FROM {$wpdb->prefix}dotes_faq_items f
                 LEFT JOIN {$wpdb->prefix}dotes_faq_categories c ON f.category_id = c.id
                 WHERE f.faq_group_id = %d AND f.is_active = 1
                 ORDER BY f.sort_order ASC",
                $group_id
            ));
        }
        
        $faq = $this->get_faq_by_id($faq_id);
        return $faq ? array($faq) : array();
    }

    /**
     * Resolve the shortcode "category" attribute (ID or slug) to a category ID.
     *
     * @param int|string $category Category ID or slug.
     * @return int 0 when not found.
     */
    public function resolve_category_id($category) {
        global $wpdb;
        
        if (is_numeric($category)) {
            return absint($category);
        }
        
        return (int) $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}dotes_faq_categories WHERE slug = %s AND is_active = 1",
            sanitize_title($category)
        ));
    }

    /**
     * Get FAQs by category (ID or slug)
     */
    public function get_faqs_by_category($category, $limit = 10) {
        global $wpdb;
        
        $category_id = $this->resolve_category_id($category);
        
        if (!$category_id) {
            return array();
        }
        
        // Same selection and order as the [dotes_faq category="..."] listing
        return $wpdb->get_results($wpdb->prepare(
            "SELECT f.*, GREATEST(f.featured, COALESCE(g.featured, 0)) AS featured, c.name as category_name, c.color as category_color 
             FROM {$wpdb->prefix}dotes_faq_items f
             LEFT JOIN {$wpdb->prefix}dotes_faq_groups g ON f.faq_group_id = g.id
             LEFT JOIN {$wpdb->prefix}dotes_faq_categories c ON f.category_id = c.id
             WHERE f.category_id = %d AND f.is_active = 1 AND (g.id IS NULL OR g.is_active = 1)
             ORDER BY featured DESC, f.sort_order ASC, f.id DESC LIMIT %d",
            $category_id,
            intval($limit)
        ));
    }

    /**
     * Render FAQ group HTML
     */
    public function render_faq_group_html($group, $faqs, $atts) {
        $group_meta = json_decode($group->meta_data ?? '{}', true);
        $unique_id = 'dotes-faq-' . $group->id . '-' . uniqid();
        $display_mode = $this->resolve_display_mode($group_meta, $atts);
        
        $output = '<div class="dotes-faq-container dotes-faq-group" id="' . esc_attr($unique_id) . '" data-toggle="' . esc_attr($display_mode) . '">';
        
        // Group title, unless hidden or automatic (the first question, possibly cut at 50 characters + "...").
        $first = (string) $faqs[0]->question;
        $title = (string) $group->title;
        $automatic = $title === $first || ('...' === mb_substr($title, -3) && 0 === mb_strpos($first, mb_substr($title, 0, -3)));
        if ('' !== $title && $atts['title'] !== 'false' && !$automatic) {
            $output .= '<h3 class="dotes-faq-title">' . esc_html($group->title) . '</h3>';
        }
        
        $output .= '<div class="dotes-faq-items">';
        
        foreach ($faqs as $index => $faq) {
            $faq_meta = json_decode($faq->meta_data ?? '{}', true);
            $item_id = $unique_id . '-item-' . $faq->id;
            
            $output .= '<div class="dotes-faq-item" data-faq-id="' . esc_attr($faq->id) . '">';
            $output .= '<div class="dotes-faq-question">';
            $output .= '<button type="button" class="dotes-faq-toggle" aria-expanded="false" aria-controls="' . esc_attr($item_id . '-answer') . '">';
            $output .= '<span class="dotes-faq-question-text">' . esc_html($faq->question) . '</span>';
            
            // Apply icon based on meta_data or use chevron as default
            $icon_type = $faq_meta['icon_type'] ?? $faq_meta['style_icon_type'] ?? 'chevron';
            $output .= $this->icon_html($icon_type, (array) $faq_meta);
            
            $output .= '</button>';
            $output .= '</div>';
            $output .= '<div class="dotes-faq-answer" id="' . esc_attr($item_id . '-answer') . '" style="display: none;">';
            $output .= '<div class="dotes-faq-answer-content">' . wp_kses_post($faq->answer) . '</div>';
            $output .= $this->generate_helpful_buttons($faq->id);
            $output .= '</div>';
            $output .= '</div>';
        }
        
        $output .= '</div>';
        $output .= '</div>';
        
        // Get settings for CSS/JS
        $settings = $this->plugin->settings->get_current_settings();
        
        // Add complete frontend CSS and JavaScript
        $output .= $this->plugin->inline_assets->get_frontend_css($settings, $faqs);
        $output .= $this->plugin->inline_assets->get_frontend_js($settings, $display_mode);
        
        // Generate and apply custom styles for this group
        $output .= $this->plugin->inline_assets->generate_faq_styles($group_meta, $unique_id);
        
        return $output;
    }

    /**
     * Display mode for a FAQ: its own setting unless "inherit", then the shortcode/global mode.
     *
     * @param array|null $meta Decoded meta_data.
     * @param array      $atts Shortcode attributes (toggle already resolved).
     * @return string
     */
    private function resolve_display_mode($meta, $atts) {
        if (is_array($meta) && !empty($meta['display_mode']) && 'inherit' !== $meta['display_mode']) {
            $mode = $meta['display_mode'];
        } elseif (!empty($atts['toggle'])) {
            $mode = $atts['toggle'];
        } else {
            $settings = $this->plugin->settings->get_current_settings();
            $mode = $settings['default_mode'] ?? 'accordion';
        }
        
        /**
         * Filters the display mode of a rendered FAQ.
         *
         * @param string     $mode Display mode (accordion, list, or a mode added by dotes_faq_display_modes).
         * @param array|null $meta FAQ meta data (null for category listings).
         * @param array      $atts Shortcode attributes.
         */
        return $this->plugin->valid_display_mode(apply_filters('dotes_faq_display_mode', $mode, $meta, $atts));
    }

    /**
     * Render single FAQ HTML (legacy support)
     */
    public function render_single_faq_html($faq, $atts) {
        $faq_meta = json_decode($faq->meta_data ?? '{}', true);
        $unique_id = 'dotes-faq-' . $faq->id . '-' . uniqid();
        $item_id = $unique_id . '-item-' . $faq->id;
        
        $display_mode = $this->resolve_display_mode($faq_meta, $atts);
        
        $output = '<div class="dotes-faq-container dotes-faq-single" id="' . esc_attr($unique_id) . '" data-toggle="' . esc_attr($display_mode) . '">';
        $output .= '<div class="dotes-faq-items">';
        $output .= '<div class="dotes-faq-item" data-faq-id="' . esc_attr($faq->id) . '">';
        $output .= '<div class="dotes-faq-question">';
        $output .= '<button type="button" class="dotes-faq-toggle" aria-expanded="false" aria-controls="' . esc_attr($item_id . '-answer') . '">';
        $output .= '<span class="dotes-faq-question-text">' . esc_html($faq->question) . '</span>';
        
        // Apply icon based on meta_data or use chevron as default
        $icon_type = $faq_meta['icon_type'] ?? $faq_meta['style_icon_type'] ?? 'chevron';
        $output .= $this->icon_html($icon_type, (array) $faq_meta);
        
        $output .= '</button>';
        $output .= '</div>';
        $output .= '<div class="dotes-faq-answer" id="' . esc_attr($item_id . '-answer') . '" style="display: none;">';
        $output .= '<div class="dotes-faq-answer-content">' . wp_kses_post($faq->answer) . '</div>';
        $output .= $this->generate_helpful_buttons($faq->id);
        $output .= '</div>';
        $output .= '</div>';
        $output .= '</div>';
        $output .= '</div>';
        
        // Stylesheet and behaviour script (once per page), then the styles of this FAQ
        $settings = $this->plugin->settings->get_current_settings();
        $output .= $this->plugin->inline_assets->get_frontend_css($settings);
        $output .= $this->plugin->inline_assets->get_frontend_js($settings, $display_mode);
        $output .= $this->plugin->inline_assets->generate_faq_styles($faq_meta, $unique_id);
        
        return $output;
    }

    /**
     * Icon of a question. Carries the closed and open classes so the frontend script can
     * switch between them (chevron, plus/minus, extension icons...).
     *
     * @param string $icon_type Icon type from the FAQ style.
     * @param array  $meta      FAQ meta data.
     * @return string
     */
    public function icon_html($icon_type = 'chevron', $meta = array()) {
        $closed = $this->get_icon_class($icon_type, false, $meta);
        $open   = $this->get_icon_class($icon_type, true, $meta);
        return '<i class="dotes-faq-icon ' . esc_attr($closed) . '" data-icon-closed="' . esc_attr($closed) . '" data-icon-open="' . esc_attr($open) . '" aria-hidden="true"></i>';
    }

    /**
     * Get icon class based on type and state
     */
    private function get_icon_class($icon_type, $is_open = false, $meta = array()) {
        /**
         * Filters the icon CSS class of a FAQ question.
         *
         * @param string $class     Icon class.
         * @param string $icon_type Icon type from the FAQ style.
         * @param bool   $is_open   Open state.
         * @param array  $meta      FAQ meta data.
         */
        return (string) apply_filters('dotes_faq_icon_class', $this->default_icon_class($icon_type, $is_open, $meta), $icon_type, $is_open, $meta);
    }

    /**
     * Built-in icon: a chevron (extensions map the other icon types).
     */
    private function default_icon_class($icon_type, $is_open = false, $meta = array()) {
        return $is_open ? 'fas fa-chevron-up' : 'fas fa-chevron-down';
    }

    /**
     * Generate helpful buttons HTML
     */
    private function generate_helpful_buttons($faq_id) {
        $settings = $this->plugin->settings->get_current_settings();
        
        // Check if helpful buttons are enabled
        if (empty($settings['show_helpful_buttons'])) {
            return '';
        }
        
        global $wpdb;
        
        // Get current counts
        $faq = $wpdb->get_row($wpdb->prepare(
            "SELECT helpful_count, not_helpful_count FROM {$wpdb->prefix}dotes_faq_items WHERE id = %d",
            $faq_id
        ));
        
        if (!$faq) {
            return '';
        }
        
        $helpful_count = intval($faq->helpful_count);
        $not_helpful_count = intval($faq->not_helpful_count);
        
        $output = '<div class="dotes-faq-helpful">';
        $output .= '<p class="dotes-faq-helpful-text">' . esc_html(!empty($settings['helpful_text']) ? $settings['helpful_text'] : __('Was this answer helpful?', 'dotes-faq-generator')) . '</p>';
        $output .= '<div class="dotes-faq-helpful-buttons">';
        $output .= '<button type="button" class="dotes-faq-helpful-btn helpful" data-faq-id="' . esc_attr($faq_id) . '" data-action="helpful">';
        $output .= '👍 ' . esc_html__('Yes', 'dotes-faq-generator') . ' (' . esc_html(number_format_i18n($helpful_count)) . ')';
        $output .= '</button>';
        $output .= '<button type="button" class="dotes-faq-helpful-btn not-helpful" data-faq-id="' . esc_attr($faq_id) . '" data-action="not_helpful">';
        $output .= '👎 ' . esc_html__('No', 'dotes-faq-generator') . ' (' . esc_html(number_format_i18n($not_helpful_count)) . ')';
        $output .= '</button>';
        $output .= '</div>';
        $output .= '</div>';
        
        return $output;
    }
}
