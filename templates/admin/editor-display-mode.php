<?php
/**
 * FAQ editors: per-FAQ display mode row.
 *
 * @package Dotes_FAQ_Generator
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
                            <tr>
                                <th><label><i class="fas fa-eye"></i> <?php esc_html_e('Display mode', 'dotes-faq-generator'); ?></label></th>
                                <td>
                                    <select name="style_display_mode" class="customization-input">
                                        <option value="inherit"><?php esc_html_e('Default (plugin settings)', 'dotes-faq-generator'); ?></option>
                                        <?php foreach (dotes_faq_generator()->get_display_modes() as $dotes_faq_mode => $dotes_faq_mode_label) : ?>
                                        <option value="<?php echo esc_attr($dotes_faq_mode); ?>"><?php echo esc_html($dotes_faq_mode_label); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <p class="description"><?php esc_html_e('How this FAQ appears on the site. The shortcode\'s toggle attribute and the block can also choose the mode.', 'dotes-faq-generator'); ?></p>
                                </td>
                            </tr>
