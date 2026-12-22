<?php
/**
 * Admin tab: general settings.
 *
 * Variables: $settings (current settings), $this (Dotes_FAQ_Admin_Page).
 *
 * @package Dotes_FAQ_Generator
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
        <form id="dotes-faq-settings-form" method="post" action="options.php">
            <?php settings_fields('dotes_faq_generator_settings'); ?>
            <input type="hidden" name="dotes_faq_generator_settings[_section]" value="geral">

            <p class="dotes-faq-settings-intro"><?php esc_html_e('How FAQs appear on the site. Each FAQ can have its own display mode in the editor; the setting here applies to the rest.', 'dotes-faq-generator'); ?></p>

            <div class="dotes-faq-section">
                <h3><span class="dashicons dashicons-list-view" aria-hidden="true"></span><?php esc_html_e('Display', 'dotes-faq-generator'); ?></h3>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="default_mode"><?php esc_html_e('Default display mode', 'dotes-faq-generator'); ?></label></th>
                        <td>
                            <select id="default_mode" name="dotes_faq_generator_settings[default_mode]">
                                <?php foreach ($this->plugin->get_display_modes() as $dotes_faq_mode => $dotes_faq_mode_label) : ?>
                                <option value="<?php echo esc_attr($dotes_faq_mode); ?>" <?php selected($settings['default_mode'], $dotes_faq_mode); ?>><?php echo esc_html($dotes_faq_mode_label); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <p class="description"><?php esc_html_e('Accordion: opens one question at a time. List: all answers are visible.', 'dotes-faq-generator'); ?></p>
                        </td>
                    </tr>
                    <tr class="fancy_checkbox">
                        <th scope="row"><?php esc_html_e('First question', 'dotes-faq-generator'); ?></th>
                        <td>
                            <input type="checkbox" id="auto_open_first" name="dotes_faq_generator_settings[auto_open_first]" value="1" <?php checked(!empty($settings['auto_open_first'])); ?>>
                            <label for="auto_open_first"><strong><?php esc_html_e('Open the first question automatically', 'dotes-faq-generator'); ?></strong></label>
                            <p class="description"><?php esc_html_e('Accordion mode only.', 'dotes-faq-generator'); ?></p>
                        </td>
                    </tr>
                    <tr class="fancy_checkbox">
                        <th scope="row"><?php esc_html_e('Search', 'dotes-faq-generator'); ?></th>
                        <td>
                            <input type="checkbox" id="show_search" name="dotes_faq_generator_settings[show_search]" value="1" <?php checked(!empty($settings['show_search'])); ?>>
                            <label for="show_search"><strong><?php esc_html_e('Show the search field in FAQ listings', 'dotes-faq-generator'); ?></strong></label>
                            <p class="description"><?php esc_html_e('Listings by category or of all FAQs ([dotes_faq] without "id"). The search="false" attribute hides the field in a specific listing.', 'dotes-faq-generator'); ?></p>
                        </td>
                    </tr>
                    <tr class="fancy_checkbox">
                        <th scope="row"><?php esc_html_e('Feedback', 'dotes-faq-generator'); ?></th>
                        <td>
                            <input type="checkbox" id="show_helpful_buttons" name="dotes_faq_generator_settings[show_helpful_buttons]" value="1" <?php checked(!empty($settings['show_helpful_buttons'])); ?>>
                            <label for="show_helpful_buttons"><strong><?php esc_html_e('Show "Was this answer helpful?" with Yes and No buttons', 'dotes-faq-generator'); ?></strong></label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="items_per_page"><?php esc_html_e('Listing limit', 'dotes-faq-generator'); ?></label></th>
                        <td>
                            <input type="number" id="items_per_page" name="dotes_faq_generator_settings[items_per_page]" value="<?php echo esc_attr($settings['items_per_page']); ?>" min="1" max="100" class="small-text">
                            <p class="description"><?php esc_html_e('How many questions a listing by category or of all FAQs shows when the "limit" attribute is not set.', 'dotes-faq-generator'); ?></p>
                        </td>
                    </tr>
                </table>
            </div>

            <div class="dotes-faq-section">
                <h3><span class="dashicons dashicons-search" aria-hidden="true"></span><?php esc_html_e('SEO and privacy', 'dotes-faq-generator'); ?></h3>
                <p class="dotes-faq-section__intro"><?php esc_html_e('The FAQPage schema describes questions and answers for search engines and AI assistants. Since 2023 Google shows the FAQ rich result only for government and health websites, but the schema still helps them understand the content. With Dotes Auto Schema active, the FAQPage is added to its graph.', 'dotes-faq-generator'); ?></p>
                <table class="form-table" role="presentation">
                    <tr class="fancy_checkbox">
                        <th scope="row"><?php esc_html_e('Structured data', 'dotes-faq-generator'); ?></th>
                        <td>
                            <input type="checkbox" id="enable_structured_data" name="dotes_faq_generator_settings[enable_structured_data]" value="1" <?php checked(!empty($settings['enable_structured_data'])); ?>>
                            <label for="enable_structured_data"><strong><?php esc_html_e('Generate the FAQPage schema (JSON-LD) on pages with FAQs', 'dotes-faq-generator'); ?></strong></label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ip_collection"><?php esc_html_e('Visitor IP', 'dotes-faq-generator'); ?></label></th>
                        <td>
                            <select id="ip_collection" name="dotes_faq_generator_settings[ip_collection]">
                                <option value="anonymize" <?php selected($settings['ip_collection'], 'anonymize'); ?>><?php esc_html_e('Store anonymized (recommended)', 'dotes-faq-generator'); ?></option>
                                <option value="off" <?php selected($settings['ip_collection'], 'off'); ?>><?php esc_html_e('Do not store', 'dotes-faq-generator'); ?></option>
                            </select>
                            <p class="description"><?php esc_html_e('Anonymized: the last block of the IPv4 address (or the last 80 bits of IPv6) is set to zero. It is used to prevent repeated votes. With "Do not store", only logged-in users are prevented from voting twice.', 'dotes-faq-generator'); ?></p>
                        </td>
                    </tr>
                </table>
            </div>

            <div class="dotes-faq-section" id="dotes-faq-visual-settings">
                <h3><span class="dashicons dashicons-art" aria-hidden="true"></span><?php esc_html_e('Appearance', 'dotes-faq-generator'); ?></h3>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="primary_color"><?php esc_html_e('Primary color', 'dotes-faq-generator'); ?></label></th>
                        <td>
                            <input type="text" id="primary_color" name="dotes_faq_generator_settings[primary_color]" value="<?php echo esc_attr($settings['primary_color']); ?>" class="color-picker">
                            <p class="description"><?php esc_html_e('Open question, icons, keyboard focus and feedback buttons.', 'dotes-faq-generator'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="secondary_color"><?php esc_html_e('Secondary color', 'dotes-faq-generator'); ?></label></th>
                        <td>
                            <input type="text" id="secondary_color" name="dotes_faq_generator_settings[secondary_color]" value="<?php echo esc_attr($settings['secondary_color']); ?>" class="color-picker">
                            <p class="description"><?php esc_html_e('Hover color for questions and the "Featured" badge.', 'dotes-faq-generator'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Custom CSS', 'dotes-faq-generator'); ?></th>
                        <td>
                            <p class="description"><?php esc_html_e('Use WordPress Additional CSS (Appearance > Customize > Additional CSS, or Styles in the site editor). FAQs use classes that start with .dotes-faq-.', 'dotes-faq-generator'); ?></p>
                        </td>
                    </tr>
                </table>
            </div>

            <div class="dotes-faq-section">
                <h3><span class="dashicons dashicons-editor-quote" aria-hidden="true"></span><?php esc_html_e('Texts', 'dotes-faq-generator'); ?></h3>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="search_placeholder"><?php esc_html_e('Search field', 'dotes-faq-generator'); ?></label></th>
                        <td><input type="text" id="search_placeholder" name="dotes_faq_generator_settings[search_placeholder]" value="<?php echo esc_attr($settings['search_placeholder']); ?>" class="regular-text"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="no_results_text"><?php esc_html_e('Search with no results', 'dotes-faq-generator'); ?></label></th>
                        <td><input type="text" id="no_results_text" name="dotes_faq_generator_settings[no_results_text]" value="<?php echo esc_attr($settings['no_results_text']); ?>" class="regular-text"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="helpful_text"><?php esc_html_e('Feedback question', 'dotes-faq-generator'); ?></label></th>
                        <td><input type="text" id="helpful_text" name="dotes_faq_generator_settings[helpful_text]" value="<?php echo esc_attr($settings['helpful_text']); ?>" class="regular-text"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="thanks_text"><?php esc_html_e('Thank-you message after voting', 'dotes-faq-generator'); ?></label></th>
                        <td><input type="text" id="thanks_text" name="dotes_faq_generator_settings[thanks_text]" value="<?php echo esc_attr($settings['thanks_text']); ?>" class="regular-text"></td>
                    </tr>
                </table>
            </div>

            <?php
            /**
             * Prints extra rows (<tr>) in a table after the built-in sections. Fields use the
             * name dotes_faq_generator_settings[key]; sanitize them with the
             * dotes_faq_sanitize_settings filter (the "_section" of this form is "geral").
             *
             * @param array $settings Current settings.
             */
            if (has_action('dotes_faq_settings_rows')) :
                ?>
                <div class="dotes-faq-section">
                    <table class="form-table" role="presentation"><?php do_action('dotes_faq_settings_rows', $settings); ?></table>
                </div>
            <?php endif; ?>

            <?php Dotes_FAQ_Admin_Page::render_save_bar(); ?>
        </form>
