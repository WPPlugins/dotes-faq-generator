<?php
/**
 * Admin tab: support.
 *
 * @package Dotes_FAQ_Generator
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

        <h2><?php esc_html_e('Support', 'dotes-faq-generator'); ?></h2>

        <div class="suporte-container">
            
            <div class="dotes-subtabs">
                <ul class="dotes-subtabs-nav">
                    <li><a href="#subtab-sistema" class="active"><i class="fas fa-cogs"></i> <?php esc_html_e('System', 'dotes-faq-generator'); ?></a></li>
                    <li><a href="#subtab-faq"><i class="fas fa-question-circle"></i> <?php esc_html_e('FAQ', 'dotes-faq-generator'); ?></a></li>
                    <li><a href="#subtab-backup"><i class="fas fa-download"></i> <?php esc_html_e('Backup/Import', 'dotes-faq-generator'); ?></a></li>
                    <li><a href="#subtab-suporte-pro"><i class="fas fa-headset"></i> <?php esc_html_e('Pro support', 'dotes-faq-generator'); ?></a></li>
                </ul>

                <!-- Aba Sistema -->
                <div id="subtab-sistema" class="subtab-content active">
                    <div class="suporte-section">
                        <h3><i class="fas fa-cogs"></i> <?php esc_html_e('System information', 'dotes-faq-generator'); ?></h3>
                        <table class="form-table">
                            <tr>
                                <th><?php esc_html_e('Plugin', 'dotes-faq-generator'); ?></th>
                                <td><code>Dotes FAQ Generator v<?php echo esc_html(DOTES_FAQ_GENERATOR_VERSION); ?></code></td>
                            </tr>
                            <tr>
                                <th><?php esc_html_e('WordPress', 'dotes-faq-generator'); ?></th>
                                <td><code><?php echo esc_html($wp_version); ?></code></td>
                            </tr>
                            <tr>
                                <th><?php esc_html_e('PHP', 'dotes-faq-generator'); ?></th>
                                <td><code><?php echo esc_html(PHP_VERSION); ?></code></td>
                            </tr>
                            <tr>
                                <th><?php esc_html_e('Active theme', 'dotes-faq-generator'); ?></th>
                                <td><code><?php echo esc_html($theme->get('Name') . ' v' . $theme->get('Version')); ?></code></td>
                            </tr>
                            <tr>
                                <th><?php esc_html_e('Active plugins', 'dotes-faq-generator'); ?></th>
                                <td><code><?php echo esc_html(number_format_i18n((int) $total_plugins)); ?></code></td>
                            </tr>
                            <tr>
                                <th><?php esc_html_e('Site URL', 'dotes-faq-generator'); ?></th>
                                <td><code><?php echo esc_html(get_site_url()); ?></code></td>
                            </tr>
                            <tr>
                                <th><?php esc_html_e('Active FAQs', 'dotes-faq-generator'); ?></th>
                                <td><code><?php echo esc_html(number_format_i18n((int) $total_faqs)); ?></code></td>
                            </tr>
                            <tr>
                                <th><?php esc_html_e('Active categories', 'dotes-faq-generator'); ?></th>
                                <td><code><?php echo esc_html(number_format_i18n((int) $total_categories)); ?></code></td>
                            </tr>
                        </table>
                        
                        <p>
                            <button type="button" class="button" id="copiar-info-sistema">
                                <i class="fas fa-copy"></i> <?php esc_html_e('Copy system information', 'dotes-faq-generator'); ?>
                            </button>
                            <button type="button" class="button" id="download-relatorio">
                                <i class="fas fa-download"></i> <?php esc_html_e('Download as .txt file', 'dotes-faq-generator'); ?>
                            </button>
                        </p>
                    </div>
                </div>

                <!-- Aba Backup/Import -->
                <div id="subtab-backup" class="subtab-content">
                    <div class="suporte-section">
                        <h3><i class="fas fa-download"></i> <?php esc_html_e('Data backup and import', 'dotes-faq-generator'); ?></h3>
                        <p><?php esc_html_e('Export your FAQ data for backup or for import into another site. All data, including FAQs, categories, groups and settings, will be preserved.', 'dotes-faq-generator'); ?></p>
                        
                        <div class="backup-import-container">
                            <div class="backup-section">
                                <h4><i class="fas fa-file-export"></i> <?php esc_html_e('Export data', 'dotes-faq-generator'); ?></h4>
                                <p><?php esc_html_e('Download a JSON file with all your FAQ data:', 'dotes-faq-generator'); ?></p>
                                
                                <table class="form-table">
                                    <tr>
                                        <th><?php esc_html_e('Include in backup:', 'dotes-faq-generator'); ?></th>
                                        <td>
                                            <label>
                                                <input type="checkbox" id="export_faqs" checked>
                                                <?php esc_html_e('FAQs and questions', 'dotes-faq-generator'); ?> <span class="count-badge"><?php /* translators: %s: number of items. */ echo esc_html(sprintf(_n('%s item', '%s items', (int) $total_faqs, 'dotes-faq-generator'), number_format_i18n((int) $total_faqs))); ?></span>
                                            </label><br>
                                            <label>
                                                <input type="checkbox" id="export_categories" checked>
                                                <?php esc_html_e('Categories', 'dotes-faq-generator'); ?> <span class="count-badge"><?php /* translators: %s: number of items. */ echo esc_html(sprintf(_n('%s item', '%s items', (int) $total_categories, 'dotes-faq-generator'), number_format_i18n((int) $total_categories))); ?></span>
                                            </label><br>
                                            <label>
                                                <input type="checkbox" id="export_settings" checked>
                                                <?php esc_html_e('Plugin settings', 'dotes-faq-generator'); ?>
                                            </label>
                                            <?php
                                            /**
                                             * Prints extra backup sections: <label><input type="checkbox" class="dotes-faq-export-option" value="section"> Label</label>.
                                             * The section arrives as $include[section] in the dotes_faq_export_data filter.
                                             */
                                            do_action('dotes_faq_export_options');
                                            ?>
                                        </td>
                                    </tr>
                                </table>
                                
                                <p>
                                    <button type="button" class="button button-primary" id="export-data-btn">
                                        <i class="fas fa-download"></i> <?php esc_html_e('Export data', 'dotes-faq-generator'); ?>
                                    </button>
                                </p>
                                
                                <div id="export-progress" style="display: none;">
                                    <p><i class="fas fa-spinner fa-spin"></i> <?php esc_html_e('Preparing backup file...', 'dotes-faq-generator'); ?></p>
                                </div>
                            </div>
                            
                            <hr style="margin: 30px 0;">
                            
                            <div class="import-section">
                                <h4><i class="fas fa-file-import"></i> <?php esc_html_e('Import data', 'dotes-faq-generator'); ?></h4>
                                <p><?php esc_html_e('Restore data from a previous backup or import data from another site:', 'dotes-faq-generator'); ?></p>
                                
                                <div class="import-warning" style="background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                                    <h4 style="color: #856404; margin-top: 0;"><i class="fas fa-exclamation-triangle"></i> <?php esc_html_e('Warning', 'dotes-faq-generator'); ?></h4>
                                    <p style="color: #856404; margin-bottom: 0;"><?php esc_html_e('Importing may overwrite existing data. We recommend making a backup before continuing.', 'dotes-faq-generator'); ?></p>
                                </div>
                                
                                <table class="form-table">
                                    <tr>
                                        <th><?php esc_html_e('Backup file:', 'dotes-faq-generator'); ?></th>
                                        <td>
                                            <input type="file" id="import_file" accept=".json" style="margin-bottom: 10px;">
                                            <p class="description"><?php esc_html_e('Select a JSON file generated by this plugin\'s export.', 'dotes-faq-generator'); ?></p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th><?php esc_html_e('Import mode:', 'dotes-faq-generator'); ?></th>
                                        <td>
                                            <label>
                                                <input type="radio" name="import_mode" value="merge" checked>
                                                <?php esc_html_e('Merge', 'dotes-faq-generator'); ?> - <span class="description"><?php esc_html_e('Add to existing data (recommended)', 'dotes-faq-generator'); ?></span>
                                            </label><br>
                                            <label>
                                                <input type="radio" name="import_mode" value="replace">
                                                <?php esc_html_e('Replace', 'dotes-faq-generator'); ?> - <span class="description"><?php esc_html_e('Delete existing data and import', 'dotes-faq-generator'); ?></span>
                                            </label>
                                        </td>
                                    </tr>
                                </table>
                                
                                <p>
                                    <button type="button" class="button button-secondary" id="import-data-btn" disabled>
                                        <i class="fas fa-upload"></i> <?php esc_html_e('Import data', 'dotes-faq-generator'); ?>
                                    </button>
                                </p>
                                
                                <div id="import-progress" style="display: none;">
                                    <p><i class="fas fa-spinner fa-spin"></i> <?php esc_html_e('Importing data...', 'dotes-faq-generator'); ?></p>
                                    <div id="import-status"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Aba FAQ -->
                <div id="subtab-faq" class="subtab-content">
                    <div class="suporte-section">
                        <h3><i class="fas fa-question-circle"></i> <?php esc_html_e('Frequently asked questions', 'dotes-faq-generator'); ?></h3>
                        <?php
                        $dotes_faq_help = array(
                            __('Creating and showing FAQs', 'dotes-faq-generator') => array(
                                array(
                                    __('How do I create a FAQ?', 'dotes-faq-generator'),
                                    __('In the "FAQs" tab, click "Add new FAQ", choose the category and write the questions and answers (up to 10 per FAQ). The title is optional. You can also create one right in the post editor, with the "Insert FAQ" button (classic editor) or the "FAQ Generator" panel (block editor).', 'dotes-faq-generator'),
                                ),
                                array(
                                    __('How do I show a FAQ on a page?', 'dotes-faq-generator'),
                                    __('In three ways: the "FAQ (Dotes)" block in the block editor; the shortcode [dotes_faq id="123"]; or the "Post FAQ" box on the post edit screen, which inserts the selected FAQs before or after the content.', 'dotes-faq-generator'),
                                ),
                                array(
                                    __('What are the shortcodes?', 'dotes-faq-generator'),
                                    __('[dotes_faq id="123"] shows one FAQ. [dotes_faq category="geral"] shows the questions of a category (ID or slug). [dotes_faq] shows the questions of all FAQs, up to the "Listing limit" in the General tab. Optional attributes: limit="5", toggle="list" (or accordion), search="false", title="false" and featured="true" (featured FAQs only).', 'dotes-faq-generator'),
                                ),
                                array(
                                    __('How do I change the colors and look?', 'dotes-faq-generator'),
                                    __('In the "General" tab, "Appearance" section: primary color and secondary color (custom CSS goes in WordPress Additional CSS). Per-FAQ styling (colors, fonts, spacing, icons) is a Pro feature.', 'dotes-faq-generator'),
                                ),
                            ),
                            __('SEO, votes and data', 'dotes-faq-generator') => array(
                                array(
                                    __('Does the plugin generate the FAQPage schema?', 'dotes-faq-generator'),
                                    __('Yes, automatically, on pages with FAQs (block, shortcode with "id" or "category", and the "Post FAQ" box). Since 2023 Google shows the FAQ rich result only for government and health websites, but the schema still helps search engines and AI assistants. With Dotes Auto Schema active, the FAQPage is added to its graph.', 'dotes-faq-generator'),
                                ),
                                array(
                                    __('How do the "was this helpful?" votes work?', 'dotes-faq-generator'),
                                    __('Each visitor votes once per question (by anonymized IP or by logged-in user). Totals appear in FAQs displayed by "id"; reports by period and satisfaction are in Pro. The buttons are turned on or off in the General tab.', 'dotes-faq-generator'),
                                ),
                                array(
                                    __('How do I back up my FAQs?', 'dotes-faq-generator'),
                                    __('In Support › Backup/Import: export a .json file and import it into another site or after a move. "Merge" adds what is in the file; "Replace" swaps out the current content.', 'dotes-faq-generator'),
                                ),
                                array(
                                    __('What happens if I remove the plugin?', 'dotes-faq-generator'),
                                    __('Deactivating deletes nothing. Deleting the plugin removes the FAQs, categories, votes and settings. Make a backup first if you want to keep the FAQs.', 'dotes-faq-generator'),
                                ),
                            ),
                            __('Pro features', 'dotes-faq-generator') => array(
                                array(
                                    __('Can I show a FAQ on many posts without inserting it into each one?', 'dotes-faq-generator'),
                                    __('Yes, with FAQ Generator Pro: in each FAQ\'s editor you set display rules (entire site, post type, category, post, WooCommerce product, URL) and exceptions. You can also choose FAQs on the screen of each category or tag.', 'dotes-faq-generator'),
                                ),
                                array(
                                    __('How do I know which questions are viewed most?', 'dotes-faq-generator'),
                                    __('The Pro Analytics tab shows the most viewed and most opened questions, satisfaction from votes, traffic sources, devices and times of day, with CSV export.', 'dotes-faq-generator'),
                                ),
                                array(
                                    __('I bought Pro. How do I activate it?', 'dotes-faq-generator'),
                                    __('Install and activate the FAQ Generator Pro plugin alongside this one and paste the license key in Settings › Dotes License. Your FAQs and settings keep working.', 'dotes-faq-generator'),
                                ),
                            ),
                        );
                        ?>
                        <div class="faq-container">
                            <?php foreach ($dotes_faq_help as $dotes_faq_group => $dotes_faq_items) : ?>
                                <h4 class="faq-group"><?php echo esc_html($dotes_faq_group); ?></h4>
                                <?php foreach ($dotes_faq_items as $dotes_faq_item) : ?>
                                    <div class="faq-item">
                                        <h4 class="faq-question"><i class="fas fa-chevron-right"></i> <?php echo esc_html($dotes_faq_item[0]); ?></h4>
                                        <div class="faq-answer"><p><?php echo esc_html($dotes_faq_item[1]); ?></p></div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                            <p class="faq-more"><a href="#tab-pro" class="dotes-tab-link"><?php esc_html_e('See everything Pro adds', 'dotes-faq-generator'); ?> →</a></p>
                        </div>
                    </div>
                </div>

                <!-- Aba Suporte Pro (padrão Dotes: vendor/dotes-support), sempre a última -->
                <div id="subtab-suporte-pro" class="subtab-content">
                    <?php
                    dotes_support_pro_panel(
                        array(
                            'slug'        => 'dotes-faq-generator',
                            'pro_slug'    => 'dotes-faq-generator-pro',
                            'pro_name'    => 'FAQ Generator Pro',
                            'pro_url'     => (string) apply_filters('dotes_faq_pro_url', 'https://dotes.com.br/plugins/dotes-faq-generator/') . '#planos',
                            'text_domain' => 'dotes-faq-generator',
                            'strings'     => array(
                                'badge'          => __('Pro only', 'dotes-faq-generator'),
                                'title'          => __('Talk directly to the team that builds the plugin', 'dotes-faq-generator'),
                                /* translators: %s: Pro plugin name. */
                                'intro'          => __('Subscribers of %s send their question or issue from right here, with the site information attached, and get the answer from the Dotes team by email.', 'dotes-faq-generator'),
                                'type_label'     => __('Type', 'dotes-faq-generator'),
                                'type_value'     => __('Bug', 'dotes-faq-generator'),
                                'subject_label'  => __('Subject', 'dotes-faq-generator'),
                                'subject_value'  => __('The block does not show on mobile', 'dotes-faq-generator'),
                                'message_label'  => __('Message', 'dotes-faq-generator'),
                                'message_value'  => __('Since the last theme update, the block is blank on some pages…', 'dotes-faq-generator'),
                                'attach'         => __('Attach the system information', 'dotes-faq-generator'),
                                'send'           => __('Send to the team', 'dotes-faq-generator'),
                                'lock'           => __('Available in Pro', 'dotes-faq-generator'),
                                'perk_answer'    => __('Answer from the team within 2 business days', 'dotes-faq-generator'),
                                'perk_answer_d'  => __('The people who build the plugin answer, not a bot.', 'dotes-faq-generator'),
                                'perk_queue'     => __('Priority in the queue', 'dotes-faq-generator'),
                                'perk_queue_d'   => __('Subscriber tickets are answered first.', 'dotes-faq-generator'),
                                'perk_info'      => __('Site information in one click', 'dotes-faq-generator'),
                                'perk_info_d'    => __('Versions, theme and plugins go along, if you want: no back-and-forth emails.', 'dotes-faq-generator'),
                                'perk_setup'     => __('Help with setup', 'dotes-faq-generator'),
                                'perk_setup_d'   => __('From the first setup to the specific cases of your site.', 'dotes-faq-generator'),
                                'perk_updates'   => __('Automatic updates', 'dotes-faq-generator'),
                                'perk_updates_d' => __('Fixes and new features arrive through the WordPress dashboard.', 'dotes-faq-generator'),
                                /* translators: %s: Pro plugin name. */
                                'cta'            => __('Discover %s', 'dotes-faq-generator'),
                                'quick_title'    => __('Quick answer', 'dotes-faq-generator'),
                                'quick_text'     => __('The most common questions are already answered in the FAQ.', 'dotes-faq-generator'),
                                'quick_button'   => __('See the FAQ', 'dotes-faq-generator'),
                                'forum_title'    => __('Community forum', 'dotes-faq-generator'),
                                'forum_text'     => __('Free and public, on WordPress.org. Include the information from the System tab in your message.', 'dotes-faq-generator'),
                                'forum_button'   => __('Open the forum', 'dotes-faq-generator'),
                            ),
                        )
                    );
                    ?>
                </div>

            </div>

        </div>
