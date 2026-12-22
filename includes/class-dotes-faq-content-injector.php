<?php
/**
 * Automatic insertion of the FAQs selected in the post metabox.
 *
 * @package Dotes_FAQ_Generator
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class Dotes_FAQ_Content_Injector {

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
     * Auto-insert FAQs based on metabox settings
     */
    public function auto_insert_metabox_faqs($content) {
        // Only in the main content of singular views of the metabox post types (not in
        // excerpts, widgets or content rendered by other plugins).
        if (!is_singular($this->plugin->metabox->get_post_types()) || !in_the_loop() || !is_main_query()) {
            return $content;
        }

        global $post;
        if (!$post || (int) $post->ID !== (int) get_queried_object_id()) {
            return $content;
        }
        $faq_settings = get_post_meta($post->ID, '_dotes_faq_settings', true);

        // Check if auto-insert is enabled
        if (empty($faq_settings['auto_insert']) || $faq_settings['auto_insert'] !== '1') {
            return $content;
        }

        // Check if we have selected FAQs
        if (empty($faq_settings['selected_faqs'])) {
            return $content;
        }

        // Generate FAQ content
        $faq_content = '';
        foreach ($faq_settings['selected_faqs'] as $faq_id) {
            $faq_content .= do_shortcode('[dotes_faq id="' . intval($faq_id) . '"]');
        }

        if (!$faq_content) {
            return $content;
        }

        // Insert based on position
        $position = isset($faq_settings['position']) ? $faq_settings['position'] : 'after';
        
        if ($position === 'before') {
            return $faq_content . $content;
        } else {
            return $content . $faq_content;
        }
    }
}
