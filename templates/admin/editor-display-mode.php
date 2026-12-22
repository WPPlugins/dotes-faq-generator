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
                                <th><label><i class="fas fa-eye"></i> <?php esc_html_e('Modo de exibição', 'dotes-faq-generator'); ?></label></th>
                                <td>
                                    <select name="style_display_mode" class="customization-input">
                                        <option value="inherit"><?php esc_html_e('Padrão das configurações', 'dotes-faq-generator'); ?></option>
                                        <?php foreach (dotes_faq_generator()->get_display_modes() as $dotes_faq_mode => $dotes_faq_mode_label) : ?>
                                        <option value="<?php echo esc_attr($dotes_faq_mode); ?>"><?php echo esc_html($dotes_faq_mode_label); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <p class="description"><?php esc_html_e('Como esta FAQ aparece no site. O atributo toggle do shortcode e o bloco também podem escolher o modo.', 'dotes-faq-generator'); ?></p>
                                </td>
                            </tr>
