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

        <h2><?php esc_html_e('Suporte', 'dotes-faq-generator'); ?></h2>

        <div class="suporte-container">
            
            <div class="dotes-subtabs">
                <ul class="dotes-subtabs-nav">
                    <li><a href="#subtab-sistema" class="active"><i class="fas fa-cogs"></i> <?php esc_html_e('Sistema', 'dotes-faq-generator'); ?></a></li>
                    <li><a href="#subtab-faq"><i class="fas fa-question-circle"></i> <?php esc_html_e('FAQ', 'dotes-faq-generator'); ?></a></li>
                    <li><a href="#subtab-backup"><i class="fas fa-download"></i> <?php esc_html_e('Backup/Import', 'dotes-faq-generator'); ?></a></li>
                    <li><a href="#subtab-suporte-pro"><i class="fas fa-headset"></i> <?php esc_html_e('Suporte Pro', 'dotes-faq-generator'); ?></a></li>
                </ul>

                <!-- Aba Sistema -->
                <div id="subtab-sistema" class="subtab-content active">
                    <div class="suporte-section">
                        <h3><i class="fas fa-cogs"></i> <?php esc_html_e('Informações do Sistema', 'dotes-faq-generator'); ?></h3>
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
                                <th><?php esc_html_e('Tema Ativo', 'dotes-faq-generator'); ?></th>
                                <td><code><?php echo esc_html($theme->get('Name') . ' v' . $theme->get('Version')); ?></code></td>
                            </tr>
                            <tr>
                                <th><?php esc_html_e('Plugins Ativos', 'dotes-faq-generator'); ?></th>
                                <td><code><?php echo esc_html(number_format_i18n((int) $total_plugins)); ?></code></td>
                            </tr>
                            <tr>
                                <th><?php esc_html_e('URL do Site', 'dotes-faq-generator'); ?></th>
                                <td><code><?php echo esc_html(get_site_url()); ?></code></td>
                            </tr>
                            <tr>
                                <th><?php esc_html_e('FAQs Ativas', 'dotes-faq-generator'); ?></th>
                                <td><code><?php echo esc_html(number_format_i18n((int) $total_faqs)); ?></code></td>
                            </tr>
                            <tr>
                                <th><?php esc_html_e('Categorias Ativas', 'dotes-faq-generator'); ?></th>
                                <td><code><?php echo esc_html(number_format_i18n((int) $total_categories)); ?></code></td>
                            </tr>
                        </table>
                        
                        <p>
                            <button type="button" class="button" id="copiar-info-sistema">
                                <i class="fas fa-copy"></i> <?php esc_html_e('Copiar Informações do Sistema', 'dotes-faq-generator'); ?>
                            </button>
                            <button type="button" class="button" id="download-relatorio">
                                <i class="fas fa-download"></i> <?php esc_html_e('Baixar como arquivo .txt', 'dotes-faq-generator'); ?>
                            </button>
                        </p>
                    </div>
                </div>

                <!-- Aba Backup/Import -->
                <div id="subtab-backup" class="subtab-content">
                    <div class="suporte-section">
                        <h3><i class="fas fa-download"></i> <?php esc_html_e('Backup e Importação de Dados', 'dotes-faq-generator'); ?></h3>
                        <p><?php esc_html_e('Exporte seus dados do FAQ para backup ou importação em outro site. Todos os dados incluindo FAQs, categorias, grupos e configurações serão preservados.', 'dotes-faq-generator'); ?></p>
                        
                        <div class="backup-import-container">
                            <div class="backup-section">
                                <h4><i class="fas fa-file-export"></i> <?php esc_html_e('Exportar Dados', 'dotes-faq-generator'); ?></h4>
                                <p><?php esc_html_e('Baixe um arquivo JSON com todos os dados do seu FAQ:', 'dotes-faq-generator'); ?></p>
                                
                                <table class="form-table">
                                    <tr>
                                        <th><?php esc_html_e('Incluir no backup:', 'dotes-faq-generator'); ?></th>
                                        <td>
                                            <label>
                                                <input type="checkbox" id="export_faqs" checked>
                                                <?php esc_html_e('FAQs e Perguntas', 'dotes-faq-generator'); ?> <span class="count-badge"><?php /* translators: %s: number of items. */ echo esc_html(sprintf(_n('%s item', '%s items', (int) $total_faqs, 'dotes-faq-generator'), number_format_i18n((int) $total_faqs))); ?></span>
                                            </label><br>
                                            <label>
                                                <input type="checkbox" id="export_categories" checked>
                                                <?php esc_html_e('Categorias', 'dotes-faq-generator'); ?> <span class="count-badge"><?php /* translators: %s: number of items. */ echo esc_html(sprintf(_n('%s item', '%s items', (int) $total_categories, 'dotes-faq-generator'), number_format_i18n((int) $total_categories))); ?></span>
                                            </label><br>
                                            <label>
                                                <input type="checkbox" id="export_settings" checked>
                                                <?php esc_html_e('Configurações do Plugin', 'dotes-faq-generator'); ?>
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
                                        <i class="fas fa-download"></i> <?php esc_html_e('Exportar Dados', 'dotes-faq-generator'); ?>
                                    </button>
                                </p>
                                
                                <div id="export-progress" style="display: none;">
                                    <p><i class="fas fa-spinner fa-spin"></i> <?php esc_html_e('Preparando arquivo de backup...', 'dotes-faq-generator'); ?></p>
                                </div>
                            </div>
                            
                            <hr style="margin: 30px 0;">
                            
                            <div class="import-section">
                                <h4><i class="fas fa-file-import"></i> <?php esc_html_e('Importar Dados', 'dotes-faq-generator'); ?></h4>
                                <p><?php esc_html_e('Restaure dados de um backup anterior ou importe dados de outro site:', 'dotes-faq-generator'); ?></p>
                                
                                <div class="import-warning" style="background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                                    <h4 style="color: #856404; margin-top: 0;"><i class="fas fa-exclamation-triangle"></i> <?php esc_html_e('Atenção', 'dotes-faq-generator'); ?></h4>
                                    <p style="color: #856404; margin-bottom: 0;"><?php esc_html_e('A importação pode substituir dados existentes. Recomendamos fazer um backup antes de continuar.', 'dotes-faq-generator'); ?></p>
                                </div>
                                
                                <table class="form-table">
                                    <tr>
                                        <th><?php esc_html_e('Arquivo de Backup:', 'dotes-faq-generator'); ?></th>
                                        <td>
                                            <input type="file" id="import_file" accept=".json" style="margin-bottom: 10px;">
                                            <p class="description"><?php esc_html_e('Selecione um arquivo JSON gerado pela exportação deste plugin.', 'dotes-faq-generator'); ?></p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th><?php esc_html_e('Modo de Importação:', 'dotes-faq-generator'); ?></th>
                                        <td>
                                            <label>
                                                <input type="radio" name="import_mode" value="merge" checked>
                                                <?php esc_html_e('Mesclar', 'dotes-faq-generator'); ?> - <span class="description"><?php esc_html_e('Adicionar aos dados existentes (recomendado)', 'dotes-faq-generator'); ?></span>
                                            </label><br>
                                            <label>
                                                <input type="radio" name="import_mode" value="replace">
                                                <?php esc_html_e('Substituir', 'dotes-faq-generator'); ?> - <span class="description"><?php esc_html_e('Apagar dados existentes e importar', 'dotes-faq-generator'); ?></span>
                                            </label>
                                        </td>
                                    </tr>
                                </table>
                                
                                <p>
                                    <button type="button" class="button button-secondary" id="import-data-btn" disabled>
                                        <i class="fas fa-upload"></i> <?php esc_html_e('Importar Dados', 'dotes-faq-generator'); ?>
                                    </button>
                                </p>
                                
                                <div id="import-progress" style="display: none;">
                                    <p><i class="fas fa-spinner fa-spin"></i> <?php esc_html_e('Importando dados...', 'dotes-faq-generator'); ?></p>
                                    <div id="import-status"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Aba FAQ -->
                <div id="subtab-faq" class="subtab-content">
                    <div class="suporte-section">
                        <h3><i class="fas fa-question-circle"></i> <?php esc_html_e('Perguntas frequentes', 'dotes-faq-generator'); ?></h3>
                        <?php
                        $dotes_faq_help = array(
                            __('Criar e mostrar FAQs', 'dotes-faq-generator') => array(
                                array(
                                    __('Como crio uma FAQ?', 'dotes-faq-generator'),
                                    __('Na aba "FAQs", clique em "Adicionar Nova FAQ", escolha a categoria e escreva as perguntas e respostas (até 10 por FAQ). O título é opcional. Também dá para criar direto no editor do post, pelo botão "Inserir FAQ" (editor clássico) ou pelo painel "FAQ Generator" (editor de blocos).', 'dotes-faq-generator'),
                                ),
                                array(
                                    __('Como mostro uma FAQ numa página?', 'dotes-faq-generator'),
                                    __('De três jeitos: o bloco "FAQ (Dotes)" no editor de blocos; o shortcode [dotes_faq id="123"]; ou a caixa "FAQ do Post", na edição do post, que insere as FAQs escolhidas antes ou depois do conteúdo.', 'dotes-faq-generator'),
                                ),
                                array(
                                    __('Quais são os shortcodes?', 'dotes-faq-generator'),
                                    __('[dotes_faq id="123"] mostra uma FAQ. [dotes_faq category="geral"] mostra as perguntas de uma categoria (ID ou slug). [dotes_faq] mostra as perguntas de todas as FAQs, até o "Limite das listagens" da aba Geral. Atributos opcionais: limit="5", toggle="list" (ou accordion), search="false", title="false" e featured="true" (só as FAQs em destaque).', 'dotes-faq-generator'),
                                ),
                                array(
                                    __('Como mudo as cores e o visual?', 'dotes-faq-generator'),
                                    __('Na aba "Geral", seção "Aparência": cor primária e cor secundária (CSS próprio vai no CSS adicional do WordPress). Estilo próprio em cada FAQ (cores, fontes, espaçamento, ícones) é recurso do Pro.', 'dotes-faq-generator'),
                                ),
                            ),
                            __('SEO, votos e dados', 'dotes-faq-generator') => array(
                                array(
                                    __('O plugin gera o schema FAQPage?', 'dotes-faq-generator'),
                                    __('Sim, automaticamente, nas páginas com FAQ (bloco, shortcode com "id" ou "category" e caixa "FAQ do Post"). Desde 2023 o Google mostra o resultado de FAQ em destaque só para sites governamentais e de saúde, mas o schema continua ajudando buscadores e assistentes de IA. Com o Dotes Auto Schema ativo, o FAQPage entra no grafo dele.', 'dotes-faq-generator'),
                                ),
                                array(
                                    __('Como funcionam os votos "foi útil?"?', 'dotes-faq-generator'),
                                    __('Cada visitante vota uma vez por pergunta (pelo IP anonimizado ou pelo usuário logado). Os totais aparecem nas FAQs exibidas por "id"; relatórios por período e satisfação ficam no Pro. Os botões são ligados ou desligados na aba Geral.', 'dotes-faq-generator'),
                                ),
                                array(
                                    __('Como faço backup das FAQs?', 'dotes-faq-generator'),
                                    __('Em Suporte › Backup/Import: exporte um arquivo .json e importe-o em outro site ou depois de uma mudança. "Mesclar" adiciona o que está no arquivo; "Substituir" troca o conteúdo atual.', 'dotes-faq-generator'),
                                ),
                                array(
                                    __('O que acontece se eu remover o plugin?', 'dotes-faq-generator'),
                                    __('Desativar não apaga nada. Excluir o plugin apaga as FAQs, categorias, votos e configurações. Faça um backup antes, se quiser guardar as FAQs.', 'dotes-faq-generator'),
                                ),
                            ),
                            __('Recursos do Pro', 'dotes-faq-generator') => array(
                                array(
                                    __('Dá para mostrar uma FAQ em vários posts sem inserir em cada um?', 'dotes-faq-generator'),
                                    __('Sim, com o FAQ Generator Pro: no editor de cada FAQ você define regras de exibição (site inteiro, tipo de conteúdo, categoria, post, produto do WooCommerce, URL) e exceções. Também dá para escolher FAQs na tela de cada categoria ou tag.', 'dotes-faq-generator'),
                                ),
                                array(
                                    __('Como sei quais perguntas são mais vistas?', 'dotes-faq-generator'),
                                    __('A aba Analytics do Pro mostra as perguntas mais vistas e abertas, a satisfação pelos votos, a origem das visitas, dispositivos e horários, com exportação em CSV.', 'dotes-faq-generator'),
                                ),
                                array(
                                    __('Comprei o Pro. Como ativo?', 'dotes-faq-generator'),
                                    __('Instale e ative o plugin FAQ Generator Pro ao lado deste e cole a chave da licença em Configurações › Dotes License. Suas FAQs e configurações continuam valendo.', 'dotes-faq-generator'),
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
                            <p class="faq-more"><a href="#tab-pro" class="dotes-tab-link"><?php esc_html_e('Ver tudo o que o Pro acrescenta', 'dotes-faq-generator'); ?> →</a></p>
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
