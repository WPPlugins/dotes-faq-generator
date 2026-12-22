<?php
/**
 * Admin menu and settings page (tabs: geral, FAQ, categorias, suporte; extensions add more).
 *
 * @package Dotes_FAQ_Generator
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class Dotes_FAQ_Admin_Page {

    /**
     * Main plugin instance.
     *
     * @var Dotes_FAQ_Generator
     */
    private $plugin;

    public function __construct($plugin) {
        $this->plugin = $plugin;
        $this->register_tabs();
    }

    /**
     * Admin tabs: slug => array(label, icon, menu title).
     *
     * @return array
     */
    public function get_tabs() {
        $tabs = array(
            'geral' => array('label' => __('General', 'dotes-faq-generator'), 'emoji' => '⚙️'),
            'faq' => array('label' => __('FAQs', 'dotes-faq-generator'), 'emoji' => '❓'),
            'categorias' => array('label' => __('Categories', 'dotes-faq-generator'), 'emoji' => '🏷️'),
            'pro' => array('label' => __('Pro', 'dotes-faq-generator'), 'emoji' => '⭐'),
            'suporte' => array('label' => __('Support', 'dotes-faq-generator'), 'emoji' => '🆘'),
        );
        
        /**
         * Filters the tabs of the plugin admin page. Content is printed by the
         * "dotes_faq_admin_tab_content_{slug}" action. The "pro" tab shows what the Pro
         * version adds unless an add-on prints its content.
         *
         * @param array $tabs slug => array( 'label' => string, 'emoji' => string, 'menu' => string (optional) ).
         */
        return (array) apply_filters('dotes_faq_admin_tabs', $tabs);
    }

    /**
     * Label of a tab with its emoji (tab navigation and admin submenu use the same).
     *
     * @param array  $tab  Tab data.
     * @param string $key  "label" or "menu".
     * @return string
     */
    private function tab_label($tab, $key = 'label') {
        $label = (string) ($tab[$key] ?? $tab['label'] ?? '');
        return !empty($tab['emoji']) ? $tab['emoji'] . ' ' . $label : $label;
    }

    /**
     * Sticky save bar of the settings forms.
     *
     * @param string $label Button label.
     */
    public static function render_save_bar($label = '') {
        ?>
        <div class="dotes-savebar">
            <button type="submit" class="button button-primary">
                <span class="dashicons dashicons-saved" aria-hidden="true"></span>
                <?php echo esc_html($label ?: __('Save settings', 'dotes-faq-generator')); ?>
            </button>
        </div>
        <?php
    }

    /**
     * Register the content callbacks of the built-in tabs.
     */
    public function register_tabs() {
        add_action('dotes_faq_admin_tab_content_geral', array($this, 'render_geral_tab'));
        add_action('dotes_faq_admin_tab_content_faq', array($this, 'render_faq_tab'));
        add_action('dotes_faq_admin_tab_content_categorias', array($this, 'render_categorias_tab'));
        add_action('dotes_faq_admin_tab_content_suporte', array($this, 'render_suporte_tab'));
    }

    /**
     * "Pro" tab when no add-on fills it: what the Pro version adds (information only).
     */
    public function render_pro_showcase() {
        /**
         * Filters the URL of the Pro version page.
         *
         * @param string $url Page URL.
         */
        $dotes_faq_pro_url       = (string) apply_filters('dotes_faq_pro_url', 'https://dotes.com.br/plugins/dotes-faq-generator/');
        $dotes_faq_pro_installed = defined('DOTES_FAQ_PRO_VERSION');
        include DOTES_FAQ_GENERATOR_PLUGIN_PATH . 'templates/admin/tab-pro-showcase.php';
    }

    public function add_admin_menu() {
        // Main menu page
        add_menu_page(
            __('FAQ Generator', 'dotes-faq-generator'),
            __('FAQ Generator', 'dotes-faq-generator'),
            'manage_options',
            'dotes-faq-generator',
            array($this, 'admin_page'),
            'dashicons-editor-help',
            30
        );
        
        // Submenus para navegação direta às abas - seguindo padrão dotes-base
        foreach ($this->get_tabs() as $slug => $tab) {
            add_submenu_page(
                'dotes-faq-generator',
                $tab['menu'] ?? $tab['label'],
                $this->tab_label($tab, 'menu'),
                'manage_options',
                'dotes-faq-generator#tab-' . sanitize_key($slug),
                array($this, 'admin_page_redirect')
            );
        }
        
        // Remove duplicate main menu item
        add_action('admin_menu', array($this, 'remove_duplicate_submenu'), 999);
    }

    public function admin_page_redirect() {
        $this->admin_page();
    }

    public function remove_duplicate_submenu() {
        remove_submenu_page('dotes-faq-generator', 'dotes-faq-generator');
    }

    public function admin_page() {
        $tabs = $this->get_tabs();
        $pro_active = has_action('dotes_faq_admin_tab_content_pro');
        $pro_installed = defined('DOTES_FAQ_PRO_VERSION');
        ?>
        <div class="wrap dotes-faq-tabs">
            <?php // WordPress places admin notices after this marker instead of inside the header. ?>
            <hr class="wp-header-end">
            <?php settings_errors(); ?>
            <div id="dotes-faq-tabs">
                <header class="dotes-header">
                    <a class="dotes-header__brand" href="https://dotes.com.br/" target="_blank" rel="noopener">
                        <img src="<?php echo esc_url(DOTES_FAQ_GENERATOR_PLUGIN_URL . 'assets/images/dotes-logo.svg'); ?>" alt="<?php esc_attr_e('Dotes', 'dotes-faq-generator'); ?>" width="96" height="31">
                    </a>
                    <span class="dotes-header__divider" aria-hidden="true"></span>
                    <div class="dotes-header__title">
                        <h1><?php esc_html_e('FAQ Generator', 'dotes-faq-generator'); ?></h1>
                        <p><?php esc_html_e('Frequently asked questions with FAQPage schema, votes and search', 'dotes-faq-generator'); ?></p>
                    </div>
                    <div class="dotes-header__meta">
                        <span class="dotes-header__version">v<?php echo esc_html(DOTES_FAQ_GENERATOR_VERSION); ?><?php if ($pro_installed) : ?> · Pro v<?php echo esc_html(DOTES_FAQ_PRO_VERSION); ?><?php endif; ?></span>
                        <?php if ($pro_active) : ?>
                            <span class="dotes-header__status is-pro"><?php esc_html_e('Pro active', 'dotes-faq-generator'); ?></span>
                        <?php elseif ($pro_installed) : ?>
                            <a class="dotes-header__status is-warning" href="<?php echo esc_url(admin_url('options-general.php?page=dotes-license')); ?>"><?php esc_html_e('Activate Pro license', 'dotes-faq-generator'); ?></a>
                        <?php else : ?>
                            <a class="dotes-header__status is-upgrade dotes-tab-link" href="#tab-pro"><?php esc_html_e('Discover Pro', 'dotes-faq-generator'); ?></a>
                        <?php endif; ?>
                    </div>
                </header>
                
                <nav class="dotes-tabs-nav">
                    <ul>
                        <?php foreach ($tabs as $slug => $tab) : ?>
                        <li><a href="#tab-<?php echo esc_attr(sanitize_key($slug)); ?>"><?php if (!empty($tab['emoji'])) : ?><span class="dotes-tab-emoji" aria-hidden="true"><?php echo esc_html($tab['emoji']); ?></span><?php elseif (!empty($tab['icon'])) : ?><i class="<?php echo esc_attr($tab['icon']); ?>" aria-hidden="true"></i> <?php endif; ?><?php echo esc_html($tab['label']); ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </nav>
                
                <div class="dotes-tab-content">
                    <?php foreach ($tabs as $slug => $tab) : $slug = sanitize_key($slug); ?>
                    <div id="tab-<?php echo esc_attr($slug); ?>" class="tab-content">
                        <?php
                        if ('pro' === $slug && !$pro_active) {
                            $this->render_pro_showcase();
                        } else {
                            /**
                             * Prints the content of an admin tab.
                             *
                             * @param Dotes_FAQ_Generator $plugin Main plugin instance.
                             */
                            do_action('dotes_faq_admin_tab_content_' . $slug, $this->plugin);
                        }
                        ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                
            </div>
        </div>
        
<?php include DOTES_FAQ_GENERATOR_PLUGIN_PATH . 'templates/admin/modal-faq.php'; ?>
<?php include DOTES_FAQ_GENERATOR_PLUGIN_PATH . 'templates/admin/modal-category.php'; ?>
        <?php
    }

    /**
     * Render FAQ tab
     */
    public function render_faq_tab() {
        include DOTES_FAQ_GENERATOR_PLUGIN_PATH . 'templates/admin/tab-faq.php';
    }

    /**
     * Render categories tab
     */
    public function render_categorias_tab() {
        include DOTES_FAQ_GENERATOR_PLUGIN_PATH . 'templates/admin/tab-categorias.php';
    }

    /**
     * Render Geral tab (Settings)
     */
    public function render_geral_tab() {
        $settings = $this->plugin->settings->get_current_settings();
        include DOTES_FAQ_GENERATOR_PLUGIN_PATH . 'templates/admin/tab-geral.php';
    }

    /**
     * Render Support Tab - Padrão Dotes
     */
    public function render_suporte_tab() {
        // Obter informações do sistema para diagnóstico
        global $wp_version;
        $theme = wp_get_theme();
        $plugins_ativos = get_option('active_plugins');
        $total_plugins = count($plugins_ativos);
        
        // Informações específicas do plugin
        global $wpdb;
        $total_faqs = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}dotes_faq_items WHERE is_active = 1");
        $total_categories = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}dotes_faq_categories WHERE is_active = 1");
        wp_enqueue_style('dotes-faq-admin-support', DOTES_FAQ_GENERATOR_PLUGIN_URL . 'css/admin-support.css', array(), DOTES_FAQ_GENERATOR_VERSION);
        wp_enqueue_script('dotes-faq-admin-support', DOTES_FAQ_GENERATOR_PLUGIN_URL . 'js/admin-support.js', array('jquery', 'wp-i18n'), DOTES_FAQ_GENERATOR_VERSION, true);
        wp_set_script_translations('dotes-faq-admin-support', 'dotes-faq-generator', dotes_faq_generator_script_translations_path());
        dotes_support_enqueue('dotes-faq-admin-support', 'dotes-faq-admin-support'); // CSS/JS da subaba "Suporte Pro" (impressos no rodapé).
        ?>
<?php include DOTES_FAQ_GENERATOR_PLUGIN_PATH . 'templates/admin/tab-suporte.php'; ?>
        <?php
    }
}
