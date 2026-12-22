<?php
/**
 * FAQPage structured data (JSON-LD).
 *
 * @package Dotes_FAQ_Generator
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class Dotes_FAQ_Schema {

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
     * Generate structured data for FAQs
     */
    public function get_structured_data($faqs, $return_html = true) {
        $settings = $this->plugin->settings->get_current_settings();
        
        // Check if structured data is enabled
        if (!isset($settings['enable_structured_data']) || !$settings['enable_structured_data']) {
            return '';
        }
        
        $structured_data = $this->build_data($faqs);
        
        if (empty($structured_data)) {
            return '';
        }
        
        $json_data = wp_json_encode($structured_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
        
        if ($return_html) {
            return wp_get_inline_script_tag($json_data, array('type' => 'application/ld+json'));
        }
        
        return $json_data;
    }

    /**
     * FAQPage data (with @context) for a list of items, or an empty array.
     *
     * @param array $faqs Item rows.
     * @return array
     */
    private function build_data($faqs) {
        /**
         * Filters the FAQ items that go into the FAQPage structured data.
         *
         * @param array $faqs Item rows.
         */
        $faqs = (array) apply_filters('dotes_faq_schema_faqs', $faqs);
        
        if (empty($faqs)) {
            return array();
        }
        
        $structured_data = array(
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array()
        );
        
        foreach ($faqs as $faq) {
            // Skip inactive FAQs
            if (!$faq->is_active) {
                continue;
            }
            
            $structured_data['mainEntity'][] = array(
                '@type' => 'Question',
                'name' => wp_strip_all_tags($faq->question),
                'acceptedAnswer' => array(
                    '@type' => 'Answer',
                    'text' => wp_strip_all_tags($faq->answer)
                )
            );
        }
        
        /**
         * Filters the FAQPage structured data array.
         *
         * @param array $structured_data JSON-LD data.
         * @param array $faqs            Item rows.
         */
        $structured_data = (array) apply_filters('dotes_faq_schema_data', $structured_data, $faqs);
        
        // Only continue if we have questions
        if (empty($structured_data['mainEntity'])) {
            return array();
        }
        
        return $structured_data;
    }

    /**
     * Add structured data to head for SEO.
     *
     * With Dotes Auto Schema active, the FAQPage goes into its single @graph
     * (see add_to_schema_graph()) and nothing is printed here.
     */
    public function add_structured_data_to_head() {
        if (!$this->is_enabled() || $this->uses_schema_graph()) {
            return;
        }
        
        $structured_data = $this->get_page_data();
        
        if (!empty($structured_data)) {
            $structured_data_json = wp_json_encode($structured_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
            
            if ($structured_data_json) {
                wp_print_inline_script_tag($structured_data_json, array('type' => 'application/ld+json'));
            }
        }
    }

    /**
     * Adds the FAQPage of the page to the @graph of Dotes Auto Schema
     * (filter dotes_schema_graph). An existing FAQPage node (e.g. from a
     * Dotes Auto Schema FAQ block) gets the questions instead, so the page
     * keeps a single FAQPage.
     *
     * @param array[]      $nodes Graph nodes.
     * @param WP_Post|null $post  Current post on singular views.
     * @return array[]
     */
    public function add_to_schema_graph($nodes, $post = null) {
        if (!is_array($nodes) || !$this->is_enabled() || !$this->uses_schema_graph()) {
            return $nodes;
        }
        
        $structured_data = $this->get_page_data();
        if (empty($structured_data)) {
            return $nodes;
        }
        unset($structured_data['@context']);
        
        foreach ($nodes as $index => $node) {
            $type = isset($node['@type']) ? (array) $node['@type'] : array();
            if (!in_array('FAQPage', $type, true)) {
                continue;
            }
            $existing = isset($node['mainEntity']) && is_array($node['mainEntity']) ? array_values($node['mainEntity']) : array();
            $names = array();
            foreach ($existing as $question) {
                if (isset($question['name'])) {
                    $names[] = (string) $question['name'];
                }
            }
            foreach ($structured_data['mainEntity'] as $question) {
                if (!in_array((string) $question['name'], $names, true)) {
                    $existing[] = $question;
                }
            }
            $nodes[$index]['mainEntity'] = $existing;
            return $nodes;
        }
        
        if (empty($structured_data['@id']) && $post instanceof WP_Post) {
            $structured_data['@id'] = get_permalink($post) . '#faqpage';
        }
        $nodes[] = $structured_data;
        
        return $nodes;
    }

    /**
     * Whether the FAQPage data is enabled in the settings and not turned off
     * by the dotes_faq_output_schema filter.
     *
     * @return bool
     */
    private function is_enabled() {
        $settings = $this->plugin->settings->get_current_settings();
        
        // Check if structured data is enabled
        if (!isset($settings['enable_structured_data']) || !$settings['enable_structured_data']) {
            return false;
        }
        
        /**
         * Whether to output the FAQPage JSON-LD. Return false when another
         * plugin (an SEO plugin, a schema plugin) already outputs FAQPage for the page.
         *
         * @param bool $output Default true.
         */
        return (bool) apply_filters('dotes_faq_output_schema', true);
    }

    /**
     * Whether Dotes Auto Schema prints the @graph of this request, so the
     * FAQPage goes into it instead of a script of its own.
     *
     * @return bool
     */
    public function uses_schema_graph() {
        $uses = class_exists('Dotes_Schema_Graph') && get_option('dotes_auto_schema_enabled', true);
        
        if ($uses && is_singular() && method_exists('Dotes_Schema_Graph', 'get_post_mode')) {
            // Schema turned off for this post in Dotes Auto Schema: no @graph is printed.
            $uses = 'disable' !== Dotes_Schema_Graph::get_post_mode(get_queried_object_id());
        }
        
        /**
         * Whether the FAQPage goes into the @graph of Dotes Auto Schema
         * (filter dotes_schema_graph) instead of its own JSON-LD script.
         *
         * @param bool $uses Default: true when Dotes Auto Schema is active.
         */
        return (bool) apply_filters('dotes_faq_use_schema_graph', $uses);
    }

    /**
     * FAQPage data of the current page (FAQs of shortcodes, blocks, the post
     * metabox and extensions), or an empty array.
     *
     * @return array
     */
    private function get_page_data() {
        $settings = $this->plugin->settings->get_current_settings();

        global $post;
        $all_faqs = array();
        $faq_ids = array();
        
        // Check for shortcode FAQs in current post content
        if (is_singular() && is_a($post, 'WP_Post') && has_shortcode($post->post_content, 'dotes_faq')) {
            // Parse shortcodes to get FAQ IDs
            $pattern = get_shortcode_regex(array('dotes_faq'));
            if (preg_match_all('/' . $pattern . '/s', $post->post_content, $matches)) {
                foreach ($matches[3] as $attrs_string) {
                    $attrs = shortcode_parse_atts($attrs_string);
                    
                    if (isset($attrs['id'])) {
                        $faq_ids[] = intval($attrs['id']);
                    } elseif (isset($attrs['category'])) {
                        $default_limit = isset($settings['items_per_page']) ? intval($settings['items_per_page']) : 10;
                        $category_faqs = $this->plugin->renderer->get_faqs_by_category($attrs['category'], isset($attrs['limit']) ? intval($attrs['limit']) : $default_limit);
                        $all_faqs = array_merge($all_faqs, $category_faqs);
                    }
                }
            }
        }
        
        // FAQ blocks in current post content
        if (is_singular() && is_a($post, 'WP_Post') && has_block('dotes-faq/faq', $post)) {
            foreach ($this->find_faq_blocks(parse_blocks($post->post_content)) as $attrs) {
                if (!empty($attrs['id'])) {
                    $faq_ids[] = intval($attrs['id']);
                } else {
                    $default_limit = isset($settings['items_per_page']) ? intval($settings['items_per_page']) : 10;
                    $limit = !empty($attrs['limit']) ? intval($attrs['limit']) : $default_limit;
                    if (!empty($attrs['category'])) {
                        $all_faqs = array_merge($all_faqs, $this->plugin->renderer->get_faqs_by_category($attrs['category'], $limit));
                    }
                }
            }
        }
        
        // FAQs selected in the post metabox (inserted by Content_Injector::auto_insert_metabox_faqs)
        if (is_singular($this->plugin->metabox->get_post_types()) && is_a($post, 'WP_Post')) {
            $faq_ids = array_merge($faq_ids, $this->selected_faqs(get_post_meta($post->ID, '_dotes_faq_settings', true), 'auto_insert'));
        }
        
        /**
         * Filters the FAQ IDs (groups or questions) shown on the current page, for
         * the FAQPage data (extensions add the FAQs they insert automatically).
         *
         * @param int[] $faq_ids FAQ IDs.
         */
        $faq_ids = (array) apply_filters('dotes_faq_schema_faq_ids', $faq_ids);
        
        // Every question of each group (not only the first one)
        foreach (array_unique(array_map('intval', $faq_ids)) as $faq_id) {
            $all_faqs = array_merge($all_faqs, $this->plugin->renderer->get_faq_items($faq_id));
        }
        
        // Remove duplicates based on FAQ ID
        $unique_faqs = array();
        $faq_ids_added = array();
        
        foreach ($all_faqs as $faq) {
            if (!in_array($faq->id, $faq_ids_added)) {
                $unique_faqs[] = $faq;
                $faq_ids_added[] = $faq->id;
            }
        }
        
        return empty($unique_faqs) ? array() : $this->build_data($unique_faqs);
    }

    /**
     * FAQ IDs selected in a "_dotes_faq_settings" meta when the given flag is on.
     *
     * @param mixed  $faq_settings Meta value.
     * @param string $flag         Flag key (auto_insert).
     * @return int[]
     */
    public function selected_faqs($faq_settings, $flag) {
        if (!is_array($faq_settings) || empty($faq_settings[$flag]) || '1' !== (string) $faq_settings[$flag] || empty($faq_settings['selected_faqs'])) {
            return array();
        }
        return array_map('intval', (array) $faq_settings['selected_faqs']);
    }

    /**
     * Attributes of every dotes-faq/faq block (including nested ones).
     *
     * @param array $blocks Parsed blocks.
     * @return array[]
     */
    private function find_faq_blocks($blocks) {
        $found = array();
        foreach ((array) $blocks as $block) {
            if (isset($block['blockName']) && 'dotes-faq/faq' === $block['blockName']) {
                $found[] = (array) $block['attrs'];
            }
            if (!empty($block['innerBlocks'])) {
                $found = array_merge($found, $this->find_faq_blocks($block['innerBlocks']));
            }
        }
        return $found;
    }
}
