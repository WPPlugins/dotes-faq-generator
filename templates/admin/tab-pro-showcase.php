<?php
/**
 * "Pro" tab when no add-on fills it: what FAQ Generator Pro adds, with illustrations.
 *
 * Information only: the previews are static drawings with fictitious data (no controls,
 * nothing of the Pro code ships in this plugin).
 *
 * Variables: $dotes_faq_pro_url (string), $dotes_faq_pro_installed (bool).
 *
 * @package Dotes_FAQ_Generator
 */

if (!defined('ABSPATH')) {
    exit;
}

$dotes_faq_example = __('Exemplo com dados fictícios', 'dotes-faq-generator');

$dotes_faq_level = static function ($rate) {
    return $rate >= 70 ? 'is-strong' : ($rate >= 40 ? 'is-fair' : 'is-weak');
};

$dotes_faq_top = array(
    array(__('Qual o prazo de entrega?', 'dotes-faq-generator'), 1840, 92),
    array(__('Posso trocar o tamanho?', 'dotes-faq-generator'), 1215, 81),
    array(__('Quais as formas de pagamento?', 'dotes-faq-generator'), 990, 64),
    array(__('O frete é grátis?', 'dotes-faq-generator'), 742, 38),
);

$dotes_faq_compare = array(
    array(__('FAQs e categorias sem limite', 'dotes-faq-generator'), true, true),
    array(__('Bloco, shortcode e inserção pelo editor', 'dotes-faq-generator'), true, true),
    array(__('Modos acordeão e lista', 'dotes-faq-generator'), true, true),
    array(__('Schema FAQPage (e integração com o Auto Schema)', 'dotes-faq-generator'), true, true),
    array(__('Busca e votos "foi útil?"', 'dotes-faq-generator'), true, true),
    array(__('Exportar e importar', 'dotes-faq-generator'), true, true),
    array(__('Regras de exibição automática', 'dotes-faq-generator'), false, true),
    array(__('FAQs por categoria e tag', 'dotes-faq-generator'), false, true),
    array(__('Analytics: perguntas mais vistas, satisfação e origem', 'dotes-faq-generator'), false, true),
    array(__('Estilo por FAQ: cores, fontes, espaçamento e ícones', 'dotes-faq-generator'), false, true),
    array(__('Modos blocos e abas', 'dotes-faq-generator'), false, true),
    array(__('FAQs em tipos de conteúdo personalizados e aba "FAQs neste post"', 'dotes-faq-generator'), false, true),
);
?>
<div class="dotes-faq-showcase">

    <section class="dotes-faq-sc-hero">
        <span class="dotes-faq-sc-pill"><?php esc_html_e('FAQ Generator Pro', 'dotes-faq-generator'); ?></span>
        <h2><?php esc_html_e('Suas FAQs trabalhando sozinhas, em todo o site.', 'dotes-faq-generator'); ?></h2>
        <p><?php esc_html_e('Cadastre uma vez, mostre onde importa e descubra quais respostas resolvem a dúvida do visitante. Sem colar shortcode post por post.', 'dotes-faq-generator'); ?></p>

        <?php if ($dotes_faq_pro_installed) : ?>
            <p class="dotes-faq-showcase__notice">
                <?php esc_html_e('O FAQ Generator Pro está instalado, mas a licença não está ativa.', 'dotes-faq-generator'); ?>
                <a href="<?php echo esc_url(admin_url('options-general.php?page=dotes-license')); ?>"><?php esc_html_e('Ativar licença', 'dotes-faq-generator'); ?></a>
            </p>
        <?php else : ?>
            <div class="dotes-faq-sc-actions">
                <a class="dotes-faq-sc-cta" href="<?php echo esc_url($dotes_faq_pro_url); ?>" target="_blank" rel="noopener"><?php esc_html_e('Conhecer o FAQ Generator Pro', 'dotes-faq-generator'); ?> <span aria-hidden="true">→</span></a>
                <a class="dotes-faq-sc-link" href="#dotes-faq-sc-compare"><?php esc_html_e('Comparar grátis e Pro', 'dotes-faq-generator'); ?></a>
            </div>
        <?php endif; ?>

        <ul class="dotes-faq-sc-assurances">
            <li><?php esc_html_e('Add-on do plugin que você já usa', 'dotes-faq-generator'); ?></li>
            <li><?php esc_html_e('Suas FAQs e configurações continuam como estão', 'dotes-faq-generator'); ?></li>
            <li><?php esc_html_e('Sem migração: ativou, está funcionando', 'dotes-faq-generator'); ?></li>
        </ul>
    </section>

    <!-- Rules -->
    <section class="dotes-faq-sc-feature">
        <div class="dotes-faq-sc-copy">
            <span class="dotes-faq-sc-kicker"><?php esc_html_e('Regras de exibição', 'dotes-faq-generator'); ?></span>
            <h3><?php esc_html_e('Uma FAQ, centenas de páginas, zero trabalho manual', 'dotes-faq-generator'); ?></h3>
            <ul class="dotes-faq-sc-checks">
                <li><?php esc_html_e('Diga onde a FAQ aparece: site inteiro, tipo de conteúdo, categoria, post, produto do WooCommerce ou URL.', 'dotes-faq-generator'); ?></li>
                <li><?php esc_html_e('Exceções com a mesma facilidade (ex.: menos no checkout).', 'dotes-faq-generator'); ?></li>
                <li><?php esc_html_e('Antes ou depois do conteúdo, e o schema acompanha.', 'dotes-faq-generator'); ?></li>
            </ul>
        </div>
        <div class="dotes-faq-sc-visual" aria-hidden="true">
            <span class="dotes-faq-sc-example"><?php echo esc_html($dotes_faq_example); ?></span>
            <div class="dotes-faq-sc-window">
                <div class="dotes-faq-sc-window__bar"><i></i><i></i><i></i><span><?php esc_html_e('FAQ "Frete e entregas" › Exibição automática', 'dotes-faq-generator'); ?></span></div>
                <div class="dotes-faq-sc-rules">
                    <div class="dotes-faq-sc-rule-head"><?php esc_html_e('Mostrar em', 'dotes-faq-generator'); ?> <b><?php esc_html_e('Depois do conteúdo', 'dotes-faq-generator'); ?></b></div>
                    <div class="dotes-faq-sc-rule is-include"><span><?php esc_html_e('Produtos da categoria', 'dotes-faq-generator'); ?></span><b><?php esc_html_e('Calçados', 'dotes-faq-generator'); ?></b></div>
                    <div class="dotes-faq-sc-rule is-include"><span><?php esc_html_e('Posts da categoria', 'dotes-faq-generator'); ?></span><b><?php esc_html_e('Guia de tamanhos', 'dotes-faq-generator'); ?></b></div>
                    <div class="dotes-faq-sc-rule-head"><?php esc_html_e('Exceto', 'dotes-faq-generator'); ?></div>
                    <div class="dotes-faq-sc-rule is-exclude"><span><?php esc_html_e('URL', 'dotes-faq-generator'); ?></span><b>/checkout/*</b></div>
                    <p class="dotes-faq-sc-rule-result"><?php esc_html_e('Aparece em 214 páginas', 'dotes-faq-generator'); ?></p>
                </div>
            </div>
        </div>
    </section>

    <!-- Analytics -->
    <section class="dotes-faq-sc-feature is-reversed">
        <div class="dotes-faq-sc-copy">
            <span class="dotes-faq-sc-kicker"><?php esc_html_e('Analytics', 'dotes-faq-generator'); ?></span>
            <h3><?php esc_html_e('Saiba quais respostas resolvem e quais confundem', 'dotes-faq-generator'); ?></h3>
            <ul class="dotes-faq-sc-checks">
                <li><?php esc_html_e('Perguntas mais vistas e mais abertas, por período.', 'dotes-faq-generator'); ?></li>
                <li><?php esc_html_e('Satisfação de cada resposta pelos votos "foi útil?".', 'dotes-faq-generator'); ?></li>
                <li><?php esc_html_e('Origem das visitas, dispositivos e horários.', 'dotes-faq-generator'); ?></li>
                <li><?php esc_html_e('Tudo no seu próprio banco de dados, exportável em CSV.', 'dotes-faq-generator'); ?></li>
            </ul>
        </div>
        <div class="dotes-faq-sc-visual" aria-hidden="true">
            <span class="dotes-faq-sc-example"><?php echo esc_html($dotes_faq_example); ?></span>
            <div class="dotes-faq-sc-window">
                <div class="dotes-faq-sc-window__bar"><i></i><i></i><i></i><span><?php esc_html_e('Analytics › últimos 30 dias', 'dotes-faq-generator'); ?></span></div>
                <div class="dotes-faq-sc-kpis">
                    <div><b>12.480</b><span><?php esc_html_e('perguntas exibidas', 'dotes-faq-generator'); ?></span></div>
                    <div><b>3.210</b><span><?php esc_html_e('perguntas abertas', 'dotes-faq-generator'); ?></span></div>
                    <div><b>84%</b><span><?php esc_html_e('satisfação', 'dotes-faq-generator'); ?></span></div>
                </div>
                <table class="dotes-faq-sc-rank">
                    <tbody>
                        <?php foreach ($dotes_faq_top as $dotes_faq_row) : ?>
                            <tr>
                                <td><?php echo esc_html($dotes_faq_row[0]); ?></td>
                                <td><?php echo esc_html(number_format_i18n($dotes_faq_row[1])); ?></td>
                                <td><span class="dotes-faq-sc-badge <?php echo esc_attr($dotes_faq_level($dotes_faq_row[2])); ?>"><?php echo esc_html($dotes_faq_row[2]); ?>%</span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="dotes-faq-sc-locked">
                    <div class="dotes-faq-sc-report">
                        <div class="dotes-faq-sc-report__body">
                            <div><strong><?php esc_html_e('Origem das visitas', 'dotes-faq-generator'); ?></strong><span class="dotes-faq-sc-bar"><span style="width: 62%;"></span></span><p><?php esc_html_e('Google 62% · Direto 21% · Instagram 9%', 'dotes-faq-generator'); ?></p></div>
                            <div><strong><?php esc_html_e('Dispositivos', 'dotes-faq-generator'); ?></strong><span class="dotes-faq-sc-bar"><span style="width: 71%;"></span></span><p><?php esc_html_e('Celular 71% · Computador 26%', 'dotes-faq-generator'); ?></p></div>
                        </div>
                    </div>
                    <span class="dotes-faq-sc-lock"><?php esc_html_e('Relatório completo no Pro', 'dotes-faq-generator'); ?></span>
                </div>
            </div>
        </div>
    </section>

    <!-- Style and modes -->
    <section class="dotes-faq-sc-feature">
        <div class="dotes-faq-sc-copy">
            <span class="dotes-faq-sc-kicker"><?php esc_html_e('Estilo e modos de exibição', 'dotes-faq-generator'); ?></span>
            <h3><?php esc_html_e('Cada FAQ com a cara da página onde ela está', 'dotes-faq-generator'); ?></h3>
            <ul class="dotes-faq-sc-checks">
                <li><?php esc_html_e('Modos blocos e abas, além de acordeão e lista.', 'dotes-faq-generator'); ?></li>
                <li><?php esc_html_e('Cores, fontes, espaçamento e ícones próprios em cada FAQ.', 'dotes-faq-generator'); ?></li>
                <li><?php esc_html_e('Prévia ao vivo enquanto você edita.', 'dotes-faq-generator'); ?></li>
            </ul>
        </div>
        <div class="dotes-faq-sc-visual" aria-hidden="true">
            <span class="dotes-faq-sc-example"><?php echo esc_html($dotes_faq_example); ?></span>
            <div class="dotes-faq-sc-tabsmode">
                <div class="dotes-faq-sc-tabsmode__nav">
                    <span class="is-active"><?php esc_html_e('Entrega', 'dotes-faq-generator'); ?></span>
                    <span><?php esc_html_e('Trocas', 'dotes-faq-generator'); ?></span>
                    <span><?php esc_html_e('Pagamento', 'dotes-faq-generator'); ?></span>
                </div>
                <div class="dotes-faq-sc-tabsmode__panel">
                    <strong><?php esc_html_e('Qual o prazo de entrega?', 'dotes-faq-generator'); ?></strong>
                    <span class="dotes-faq-sc-line"></span>
                    <span class="dotes-faq-sc-line is-short"></span>
                </div>
            </div>
            <div class="dotes-faq-sc-blocksmode">
                <div><b>+</b><?php esc_html_e('Posso trocar o tamanho?', 'dotes-faq-generator'); ?></div>
                <div><b>+</b><?php esc_html_e('O frete é grátis?', 'dotes-faq-generator'); ?></div>
            </div>
        </div>
    </section>

    <!-- Terms -->
    <section class="dotes-faq-sc-feature is-reversed">
        <div class="dotes-faq-sc-copy">
            <span class="dotes-faq-sc-kicker"><?php esc_html_e('FAQs por categoria e tag', 'dotes-faq-generator'); ?></span>
            <h3><?php esc_html_e('Escolha na categoria, apareça em todos os posts dela', 'dotes-faq-generator'); ?></h3>
            <ul class="dotes-faq-sc-checks">
                <li><?php esc_html_e('Selecione FAQs na tela de cada categoria, tag ou taxonomia.', 'dotes-faq-generator'); ?></li>
                <li><?php esc_html_e('Elas entram nos posts do termo e na página de arquivo dele.', 'dotes-faq-generator'); ?></li>
                <li><?php esc_html_e('FAQs também em tipos de conteúdo personalizados.', 'dotes-faq-generator'); ?></li>
            </ul>
        </div>
        <div class="dotes-faq-sc-visual" aria-hidden="true">
            <span class="dotes-faq-sc-example"><?php echo esc_html($dotes_faq_example); ?></span>
            <div class="dotes-faq-sc-window">
                <div class="dotes-faq-sc-window__bar"><i></i><i></i><i></i><span><?php esc_html_e('Categoria: Receitas', 'dotes-faq-generator'); ?></span></div>
                <div class="dotes-faq-sc-term">
                    <p><b><?php esc_html_e('FAQs desta categoria', 'dotes-faq-generator'); ?></b></p>
                    <label><span class="dotes-faq-sc-check is-on"></span><?php esc_html_e('Posso congelar as receitas?', 'dotes-faq-generator'); ?></label>
                    <label><span class="dotes-faq-sc-check is-on"></span><?php esc_html_e('Como substituir o glúten?', 'dotes-faq-generator'); ?></label>
                    <label><span class="dotes-faq-sc-check"></span><?php esc_html_e('Quanto rende cada receita?', 'dotes-faq-generator'); ?></label>
                    <p class="dotes-faq-sc-rule-result"><?php esc_html_e('Mostradas em 87 posts e no arquivo da categoria', 'dotes-faq-generator'); ?></p>
                </div>
            </div>
        </div>
    </section>

    <!-- Comparison -->
    <section class="dotes-faq-sc-compare" id="dotes-faq-sc-compare">
        <h3><?php esc_html_e('Grátis ou Pro?', 'dotes-faq-generator'); ?></h3>
        <table>
            <thead>
                <tr>
                    <th><?php esc_html_e('Recurso', 'dotes-faq-generator'); ?></th>
                    <th><?php esc_html_e('Grátis', 'dotes-faq-generator'); ?></th>
                    <th class="is-pro"><?php esc_html_e('Pro', 'dotes-faq-generator'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($dotes_faq_compare as $dotes_faq_row) : ?>
                    <tr>
                        <td><?php echo esc_html($dotes_faq_row[0]); ?></td>
                        <?php foreach (array(1, 2) as $dotes_faq_col) : ?>
                            <td class="<?php echo 2 === $dotes_faq_col ? 'is-pro' : ''; ?>">
                                <?php if ($dotes_faq_row[$dotes_faq_col]) : ?>
                                    <span class="dotes-faq-sc-yes" role="img" aria-label="<?php esc_attr_e('Incluído', 'dotes-faq-generator'); ?>">✓</span>
                                <?php else : ?>
                                    <span class="dotes-faq-sc-no" role="img" aria-label="<?php esc_attr_e('Não incluído', 'dotes-faq-generator'); ?>">—</span>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <?php if (!$dotes_faq_pro_installed) : ?>
        <section class="dotes-faq-sc-final">
            <div>
                <h3><?php esc_html_e('Pronto para suas FAQs trabalharem por você?', 'dotes-faq-generator'); ?></h3>
                <p><?php esc_html_e('Instale o Pro ao lado deste plugin e tudo o que você já cadastrou continua valendo.', 'dotes-faq-generator'); ?></p>
            </div>
            <a class="dotes-faq-sc-cta" href="<?php echo esc_url($dotes_faq_pro_url); ?>" target="_blank" rel="noopener"><?php esc_html_e('Conhecer o FAQ Generator Pro', 'dotes-faq-generator'); ?> <span aria-hidden="true">→</span></a>
        </section>
    <?php endif; ?>
</div>
