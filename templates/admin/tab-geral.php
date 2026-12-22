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

            <p class="dotes-faq-settings-intro"><?php esc_html_e('Como as FAQs aparecem no site. Cada FAQ pode ter o próprio modo de exibição no editor; o que estiver aqui vale para as demais.', 'dotes-faq-generator'); ?></p>

            <div class="dotes-faq-section">
                <h3><span class="dashicons dashicons-list-view" aria-hidden="true"></span><?php esc_html_e('Exibição', 'dotes-faq-generator'); ?></h3>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="default_mode"><?php esc_html_e('Modo de exibição padrão', 'dotes-faq-generator'); ?></label></th>
                        <td>
                            <select id="default_mode" name="dotes_faq_generator_settings[default_mode]">
                                <?php foreach ($this->plugin->get_display_modes() as $dotes_faq_mode => $dotes_faq_mode_label) : ?>
                                <option value="<?php echo esc_attr($dotes_faq_mode); ?>" <?php selected($settings['default_mode'], $dotes_faq_mode); ?>><?php echo esc_html($dotes_faq_mode_label); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <p class="description"><?php esc_html_e('Acordeão: abre uma pergunta por vez. Lista: todas as respostas ficam visíveis.', 'dotes-faq-generator'); ?></p>
                        </td>
                    </tr>
                    <tr class="fancy_checkbox">
                        <th scope="row"><?php esc_html_e('Primeira pergunta', 'dotes-faq-generator'); ?></th>
                        <td>
                            <input type="checkbox" id="auto_open_first" name="dotes_faq_generator_settings[auto_open_first]" value="1" <?php checked(!empty($settings['auto_open_first'])); ?>>
                            <label for="auto_open_first"><strong><?php esc_html_e('Abrir a primeira pergunta automaticamente', 'dotes-faq-generator'); ?></strong></label>
                            <p class="description"><?php esc_html_e('Só no modo acordeão.', 'dotes-faq-generator'); ?></p>
                        </td>
                    </tr>
                    <tr class="fancy_checkbox">
                        <th scope="row"><?php esc_html_e('Busca', 'dotes-faq-generator'); ?></th>
                        <td>
                            <input type="checkbox" id="show_search" name="dotes_faq_generator_settings[show_search]" value="1" <?php checked(!empty($settings['show_search'])); ?>>
                            <label for="show_search"><strong><?php esc_html_e('Mostrar o campo de busca nas listagens de FAQs', 'dotes-faq-generator'); ?></strong></label>
                            <p class="description"><?php esc_html_e('Listagens por categoria ou de todas as FAQs ([dotes_faq] sem "id"). O atributo search="false" esconde o campo numa listagem específica.', 'dotes-faq-generator'); ?></p>
                        </td>
                    </tr>
                    <tr class="fancy_checkbox">
                        <th scope="row"><?php esc_html_e('Avaliação', 'dotes-faq-generator'); ?></th>
                        <td>
                            <input type="checkbox" id="show_helpful_buttons" name="dotes_faq_generator_settings[show_helpful_buttons]" value="1" <?php checked(!empty($settings['show_helpful_buttons'])); ?>>
                            <label for="show_helpful_buttons"><strong><?php esc_html_e('Mostrar "Esta resposta foi útil?" com os botões Sim e Não', 'dotes-faq-generator'); ?></strong></label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="items_per_page"><?php esc_html_e('Limite das listagens', 'dotes-faq-generator'); ?></label></th>
                        <td>
                            <input type="number" id="items_per_page" name="dotes_faq_generator_settings[items_per_page]" value="<?php echo esc_attr($settings['items_per_page']); ?>" min="1" max="100" class="small-text">
                            <p class="description"><?php esc_html_e('Quantas perguntas uma listagem por categoria ou de todas as FAQs mostra, quando o atributo "limit" não é informado.', 'dotes-faq-generator'); ?></p>
                        </td>
                    </tr>
                </table>
            </div>

            <div class="dotes-faq-section">
                <h3><span class="dashicons dashicons-search" aria-hidden="true"></span><?php esc_html_e('SEO e privacidade', 'dotes-faq-generator'); ?></h3>
                <p class="dotes-faq-section__intro"><?php esc_html_e('O schema FAQPage descreve perguntas e respostas para buscadores e assistentes de IA. Desde 2023 o Google mostra o resultado de FAQ em destaque só para sites governamentais e de saúde, mas o schema continua ajudando a entender o conteúdo. Com o Dotes Auto Schema ativo, o FAQPage entra no grafo dele.', 'dotes-faq-generator'); ?></p>
                <table class="form-table" role="presentation">
                    <tr class="fancy_checkbox">
                        <th scope="row"><?php esc_html_e('Dados estruturados', 'dotes-faq-generator'); ?></th>
                        <td>
                            <input type="checkbox" id="enable_structured_data" name="dotes_faq_generator_settings[enable_structured_data]" value="1" <?php checked(!empty($settings['enable_structured_data'])); ?>>
                            <label for="enable_structured_data"><strong><?php esc_html_e('Gerar o schema FAQPage (JSON-LD) nas páginas com FAQs', 'dotes-faq-generator'); ?></strong></label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ip_collection"><?php esc_html_e('IP dos visitantes', 'dotes-faq-generator'); ?></label></th>
                        <td>
                            <select id="ip_collection" name="dotes_faq_generator_settings[ip_collection]">
                                <option value="anonymize" <?php selected($settings['ip_collection'], 'anonymize'); ?>><?php esc_html_e('Guardar anonimizado (recomendado)', 'dotes-faq-generator'); ?></option>
                                <option value="off" <?php selected($settings['ip_collection'], 'off'); ?>><?php esc_html_e('Não guardar', 'dotes-faq-generator'); ?></option>
                            </select>
                            <p class="description"><?php esc_html_e('Anonimizado: o último bloco do IPv4 (ou os últimos 80 bits do IPv6) é zerado. Serve para impedir votos repetidos. Com "Não guardar", só usuários logados ficam impedidos de votar duas vezes.', 'dotes-faq-generator'); ?></p>
                        </td>
                    </tr>
                </table>
            </div>

            <div class="dotes-faq-section" id="dotes-faq-visual-settings">
                <h3><span class="dashicons dashicons-art" aria-hidden="true"></span><?php esc_html_e('Aparência', 'dotes-faq-generator'); ?></h3>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="primary_color"><?php esc_html_e('Cor primária', 'dotes-faq-generator'); ?></label></th>
                        <td>
                            <input type="text" id="primary_color" name="dotes_faq_generator_settings[primary_color]" value="<?php echo esc_attr($settings['primary_color']); ?>" class="color-picker">
                            <p class="description"><?php esc_html_e('Pergunta aberta, ícones, foco do teclado e botões de avaliação.', 'dotes-faq-generator'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="secondary_color"><?php esc_html_e('Cor secundária', 'dotes-faq-generator'); ?></label></th>
                        <td>
                            <input type="text" id="secondary_color" name="dotes_faq_generator_settings[secondary_color]" value="<?php echo esc_attr($settings['secondary_color']); ?>" class="color-picker">
                            <p class="description"><?php esc_html_e('Tom ao passar o mouse sobre as perguntas e selo "Destaque".', 'dotes-faq-generator'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('CSS personalizado', 'dotes-faq-generator'); ?></th>
                        <td>
                            <p class="description"><?php esc_html_e('Use o CSS adicional do WordPress (Aparência > Personalizar > CSS adicional, ou Estilos no editor do site). As FAQs usam classes que começam com .dotes-faq-.', 'dotes-faq-generator'); ?></p>
                        </td>
                    </tr>
                </table>
            </div>

            <div class="dotes-faq-section">
                <h3><span class="dashicons dashicons-editor-quote" aria-hidden="true"></span><?php esc_html_e('Textos', 'dotes-faq-generator'); ?></h3>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="search_placeholder"><?php esc_html_e('Campo de busca', 'dotes-faq-generator'); ?></label></th>
                        <td><input type="text" id="search_placeholder" name="dotes_faq_generator_settings[search_placeholder]" value="<?php echo esc_attr($settings['search_placeholder']); ?>" class="regular-text"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="no_results_text"><?php esc_html_e('Busca sem resultados', 'dotes-faq-generator'); ?></label></th>
                        <td><input type="text" id="no_results_text" name="dotes_faq_generator_settings[no_results_text]" value="<?php echo esc_attr($settings['no_results_text']); ?>" class="regular-text"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="helpful_text"><?php esc_html_e('Pergunta da avaliação', 'dotes-faq-generator'); ?></label></th>
                        <td><input type="text" id="helpful_text" name="dotes_faq_generator_settings[helpful_text]" value="<?php echo esc_attr($settings['helpful_text']); ?>" class="regular-text"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="thanks_text"><?php esc_html_e('Agradecimento após o voto', 'dotes-faq-generator'); ?></label></th>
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
