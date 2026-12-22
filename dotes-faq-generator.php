<?php
/**
 * Plugin Name:       Dotes FAQ Generator
 * Plugin URI:        https://dotes.com.br/plugins/dotes-faq-generator/
 * Description:       Create FAQ groups and show them as an accordion or open list with a block or shortcode, FAQPage structured data, "was this helpful?" votes and FAQs selected per post.
 * Version:           1.3.4
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Dotes
 * Author URI:        https://dotes.com.br/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       dotes-faq-generator
 * Domain Path:       /languages
 *
 * @package Dotes_FAQ_Generator
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Plugin constants
define('DOTES_FAQ_GENERATOR_VERSION', '1.3.4');
define('DOTES_FAQ_GENERATOR_DB_VERSION', '1.10.0');
define('DOTES_FAQ_GENERATOR_PLUGIN_URL', plugin_dir_url(__FILE__));
define('DOTES_FAQ_GENERATOR_PLUGIN_PATH', plugin_dir_path(__FILE__));

// Include required files
require_once __DIR__ . '/vendor/dotes-support/dotes-support.php'; // Subaba "Suporte Pro" padronizada (componente compartilhado dos plugins Dotes).
require_once DOTES_FAQ_GENERATOR_PLUGIN_PATH . 'includes/class-dotes-faq-private-files.php';
require_once DOTES_FAQ_GENERATOR_PLUGIN_PATH . 'includes/class-dotes-faq-privacy.php';
require_once DOTES_FAQ_GENERATOR_PLUGIN_PATH . 'database/schema.php';
require_once DOTES_FAQ_GENERATOR_PLUGIN_PATH . 'includes/class-dotes-faq-settings.php';
require_once DOTES_FAQ_GENERATOR_PLUGIN_PATH . 'includes/class-dotes-faq-admin-page.php';
require_once DOTES_FAQ_GENERATOR_PLUGIN_PATH . 'includes/class-dotes-faq-admin-assets.php';
require_once DOTES_FAQ_GENERATOR_PLUGIN_PATH . 'includes/class-dotes-faq-editor-modal.php';
require_once DOTES_FAQ_GENERATOR_PLUGIN_PATH . 'includes/class-dotes-faq-ajax-save.php';
require_once DOTES_FAQ_GENERATOR_PLUGIN_PATH . 'includes/class-dotes-faq-ajax-items.php';
require_once DOTES_FAQ_GENERATOR_PLUGIN_PATH . 'includes/class-dotes-faq-ajax-groups.php';
require_once DOTES_FAQ_GENERATOR_PLUGIN_PATH . 'includes/class-dotes-faq-ajax-categories.php';
require_once DOTES_FAQ_GENERATOR_PLUGIN_PATH . 'includes/class-dotes-faq-backup.php';
require_once DOTES_FAQ_GENERATOR_PLUGIN_PATH . 'includes/class-dotes-faq-post-metabox.php';
require_once DOTES_FAQ_GENERATOR_PLUGIN_PATH . 'includes/class-dotes-faq-frontend-assets.php';
require_once DOTES_FAQ_GENERATOR_PLUGIN_PATH . 'includes/class-dotes-faq-inline-assets.php';
require_once DOTES_FAQ_GENERATOR_PLUGIN_PATH . 'includes/class-dotes-faq-renderer.php';
require_once DOTES_FAQ_GENERATOR_PLUGIN_PATH . 'includes/class-dotes-faq-shortcode.php';
require_once DOTES_FAQ_GENERATOR_PLUGIN_PATH . 'includes/class-dotes-faq-block.php';
require_once DOTES_FAQ_GENERATOR_PLUGIN_PATH . 'includes/class-dotes-faq-schema.php';
require_once DOTES_FAQ_GENERATOR_PLUGIN_PATH . 'includes/class-dotes-faq-votes.php';
require_once DOTES_FAQ_GENERATOR_PLUGIN_PATH . 'includes/class-dotes-faq-content-injector.php';
/**
 * The pt_BR translation ships with the plugin. WordPress prefers the language pack of
 * translate.wordpress.org when the site has one; before WordPress 6.8 the "Domain Path"
 * header alone does not load the bundled files.
 */
function dotes_faq_generator_load_textdomain() {
    load_plugin_textdomain('dotes-faq-generator', false, dirname(plugin_basename(DOTES_FAQ_GENERATOR_PLUGIN_PATH . 'dotes-faq-generator.php')) . '/languages'); // phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- bundled pt_BR on WordPress before 6.8.
}
add_action('init', 'dotes_faq_generator_load_textdomain', 0);

/**
 * Folder of the bundled script translations, or '' when the site has the language pack
 * (with a folder, WordPress would prefer the bundled file over the pack).
 *
 * @return string
 */
function dotes_faq_generator_script_translations_path() {
    $pack = WP_LANG_DIR . '/plugins/dotes-faq-generator-' . determine_locale() . '.mo';
    return file_exists($pack) ? '' : DOTES_FAQ_GENERATOR_PLUGIN_PATH . 'languages';
}

Dotes_FAQ_Private_Files::register();
Dotes_FAQ_Privacy::register();
// Create/upgrade tables only when the stored DB version differs.
add_action('plugins_loaded', 'dotes_faq_generator_check_database');

// Main plugin class
class Dotes_FAQ_Generator {
    
    /**
     * Single instance.
     *
     * @var Dotes_FAQ_Generator|null
     */
    private static $instance = null;
    
    /** @var Dotes_FAQ_Settings */
    public $settings;
    
    /** @var Dotes_FAQ_Admin_Page */
    public $admin_page;
    
    /** @var Dotes_FAQ_Admin_Assets */
    public $admin_assets;
    
    /** @var Dotes_FAQ_Editor_Modal */
    public $editor_modal;
    
    /** @var Dotes_FAQ_Ajax_Save */
    public $ajax_save;
    
    /** @var Dotes_FAQ_Ajax_Items */
    public $ajax_items;
    
    /** @var Dotes_FAQ_Ajax_Groups */
    public $ajax_groups;
    
    /** @var Dotes_FAQ_Ajax_Categories */
    public $ajax_categories;
    
    /** @var Dotes_FAQ_Backup */
    public $backup;
    
    /** @var Dotes_FAQ_Post_Metabox */
    public $metabox;
    
    /** @var Dotes_FAQ_Frontend_Assets */
    public $frontend_assets;
    
    /** @var Dotes_FAQ_Inline_Assets */
    public $inline_assets;
    
    /** @var Dotes_FAQ_Renderer */
    public $renderer;
    
    /** @var Dotes_FAQ_Shortcode */
    public $shortcode;
    
    /** @var Dotes_FAQ_Block */
    public $block;
    
    /** @var Dotes_FAQ_Schema */
    public $schema;
    
    /** @var Dotes_FAQ_Votes */
    public $votes;
    
    /** @var Dotes_FAQ_Content_Injector */
    public $content;
    
    /**
     * Get the plugin instance.
     *
     * @return Dotes_FAQ_Generator
     */
    public static function instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->settings = new Dotes_FAQ_Settings($this);
        $this->admin_page = new Dotes_FAQ_Admin_Page($this);
        $this->admin_assets = new Dotes_FAQ_Admin_Assets($this);
        $this->editor_modal = new Dotes_FAQ_Editor_Modal($this);
        $this->ajax_save = new Dotes_FAQ_Ajax_Save($this);
        $this->ajax_items = new Dotes_FAQ_Ajax_Items($this);
        $this->ajax_groups = new Dotes_FAQ_Ajax_Groups($this);
        $this->ajax_categories = new Dotes_FAQ_Ajax_Categories($this);
        $this->backup = new Dotes_FAQ_Backup($this);
        $this->metabox = new Dotes_FAQ_Post_Metabox($this);
        $this->frontend_assets = new Dotes_FAQ_Frontend_Assets($this);
        $this->inline_assets = new Dotes_FAQ_Inline_Assets($this);
        $this->renderer = new Dotes_FAQ_Renderer($this);
        $this->shortcode = new Dotes_FAQ_Shortcode($this);
        $this->block = new Dotes_FAQ_Block($this);
        $this->schema = new Dotes_FAQ_Schema($this);
        $this->votes = new Dotes_FAQ_Votes($this);
        $this->content = new Dotes_FAQ_Content_Injector($this);
        
        add_action('init', array($this, 'init'));
        add_action('init', array($this->block, 'register'));
        add_action('enqueue_block_editor_assets', array($this->block, 'editor_data'));
        add_action('admin_menu', array($this->admin_page, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this->admin_assets, 'admin_scripts'));
        add_action('enqueue_block_editor_assets', array($this->admin_assets, 'enqueue_gutenberg_assets'));
        add_action('media_buttons', array($this->admin_assets, 'add_classic_editor_button'));
        add_action('admin_footer', array($this->editor_modal, 'add_global_faq_modal'));
        add_action('admin_init', array($this->settings, 'register_settings'));
        
        // Metabox functionality
        add_action('add_meta_boxes', array($this->metabox, 'add_faq_metabox'));
        add_action('save_post', array($this->metabox, 'save_faq_metabox'));
        
        // AJAX handlers
        
        // FAQ CRUD AJAX handlers
        add_action('wp_ajax_dotes_faq_save_item', array($this->ajax_save, 'ajax_save_faq_item'));
        add_action('wp_ajax_dotes_faq_save_multiple_items', array($this->ajax_save, 'ajax_save_multiple_items'));
        add_action('wp_ajax_dotes_faq_get_item', array($this->ajax_items, 'ajax_get_faq_item'));
        add_action('wp_ajax_dotes_faq_update_item', array($this->ajax_items, 'ajax_update_faq_item'));
        add_action('wp_ajax_dotes_faq_get_faqs_datatable', array($this->ajax_groups, 'ajax_get_faqs_datatable'));
        
        
        // Category CRUD AJAX handlers
        add_action('wp_ajax_dotes_faq_save_category', array($this->ajax_categories, 'ajax_save_category'));
        add_action('wp_ajax_dotes_faq_get_categories', array($this->ajax_categories, 'ajax_get_categories'));
        add_action('wp_ajax_dotes_faq_delete_category', array($this->ajax_categories, 'ajax_delete_category'));
        
        // Backup/Import AJAX handlers
        add_action('wp_ajax_dotes_faq_export_data', array($this->backup, 'ajax_export_data'));
        add_action('wp_ajax_dotes_faq_import_data', array($this->backup, 'ajax_import_data'));
        
        // Check vote status AJAX handler
        add_action('wp_ajax_dotes_faq_check_vote', array($this->votes, 'ajax_check_vote'));
        add_action('wp_ajax_nopriv_dotes_faq_check_vote', array($this->votes, 'ajax_check_vote'));
        
        // Frontend AJAX handlers
        add_action('wp_ajax_dotes_faq_helpful_vote', array($this->votes, 'ajax_helpful_vote'));
        add_action('wp_ajax_nopriv_dotes_faq_helpful_vote', array($this->votes, 'ajax_helpful_vote'));
        
        // Fresh nonce for public requests of pages served from a cache
        add_action('wp_ajax_dotes_faq_nonce', array($this->votes, 'ajax_public_nonce'));
        add_action('wp_ajax_nopriv_dotes_faq_nonce', array($this->votes, 'ajax_public_nonce'));
        
        // Group-based CRUD handlers
        add_action('wp_ajax_dotes_faq_get_group', array($this->ajax_groups, 'ajax_get_faq_group'));
        add_action('wp_ajax_dotes_faq_delete_group', array($this->ajax_groups, 'ajax_delete_faq_group'));
        add_action('wp_ajax_dotes_faq_toggle_group_status', array($this->ajax_groups, 'ajax_toggle_group_status'));
    }
    
    public function init() {
        // Plugin initialization
        add_shortcode('dotes_faq', array($this->shortcode, 'render_faq_shortcode'));
        
        // Hook for script enqueue
        add_action('wp_enqueue_scripts', array($this->frontend_assets, 'enqueue_frontend_scripts'));
        
        // Add structured data to head if enabled
        add_action('wp_head', array($this->schema, 'add_structured_data_to_head'));
        add_filter('dotes_schema_graph', array($this->schema, 'add_to_schema_graph'), 10, 2);
        
        // FAQs selected in the post metabox
        add_filter('the_content', array($this->content, 'auto_insert_metabox_faqs'));
    }
    
    /**
     * Capability needed to create and edit FAQs (settings screen, post editor modal and
     * their AJAX actions).
     *
     * @return string
     */
    public static function capability() {
        /**
         * Filters the capability needed to create and edit FAQs. The FAQ tools of the post
         * editor are shown only to users who have it.
         *
         * @param string $capability Default "manage_options".
         */
        return (string) apply_filters('dotes_faq_capability', 'manage_options');
    }

    /**
     * Display modes available in the settings, the editor and the block.
     *
     * @return array mode => label
     */
    public function get_display_modes() {
        $modes = array(
            'accordion' => __('Accordion', 'dotes-faq-generator'),
            'list' => __('Open list', 'dotes-faq-generator'),
        );
        
        /**
         * Filters the available display modes (the Pro add-on registers "blocks" and "tabs").
         *
         * @param array $modes mode => label.
         */
        return (array) apply_filters('dotes_faq_display_modes', $modes);
    }
    
    /**
     * A registered display mode: unknown values (e.g. a mode of a deactivated
     * extension) fall back to the default mode, then to the accordion.
     *
     * @param string $mode Display mode.
     * @return string
     */
    public function valid_display_mode($mode) {
        $modes = $this->get_display_modes();
        $mode = sanitize_key((string) $mode);
        if (isset($modes[$mode])) {
            return $mode;
        }
        $settings = $this->settings->get_current_settings();
        $default = sanitize_key((string) ($settings['default_mode'] ?? ''));
        return isset($modes[$default]) ? $default : 'accordion';
    }
    
    /**
     * Initialize database
     */
    public function init_database() {
        require_once DOTES_FAQ_GENERATOR_PLUGIN_PATH . 'database/schema.php';
        dotes_faq_generator_check_database();
    }
    
}

// Plugin activation hook
register_activation_hook(__FILE__, 'dotes_faq_generator_upgrade');

/**
 * Main plugin instance.
 *
 * @return Dotes_FAQ_Generator
 */
function dotes_faq_generator() {
    return Dotes_FAQ_Generator::instance();
}

// Initialize plugin
dotes_faq_generator();
