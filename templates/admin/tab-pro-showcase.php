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

$dotes_faq_example = __('Example with sample data', 'dotes-faq-generator');

$dotes_faq_level = static function ($rate) {
    return $rate >= 70 ? 'is-strong' : ($rate >= 40 ? 'is-fair' : 'is-weak');
};

$dotes_faq_top = array(
    array(__('How long does delivery take?', 'dotes-faq-generator'), 1840, 92),
    array(__('Can I exchange the size?', 'dotes-faq-generator'), 1215, 81),
    array(__('What payment methods are available?', 'dotes-faq-generator'), 990, 64),
    array(__('Is shipping free?', 'dotes-faq-generator'), 742, 38),
);

$dotes_faq_compare = array(
    array(__('Unlimited FAQs and categories', 'dotes-faq-generator'), true, true),
    array(__('Block, shortcode and insertion from the editor', 'dotes-faq-generator'), true, true),
    array(__('Accordion and list modes', 'dotes-faq-generator'), true, true),
    array(__('FAQPage schema (and Auto Schema integration)', 'dotes-faq-generator'), true, true),
    array(__('Search and "was this helpful?" votes', 'dotes-faq-generator'), true, true),
    array(__('Export and import', 'dotes-faq-generator'), true, true),
    array(__('Automatic display rules', 'dotes-faq-generator'), false, true),
    array(__('FAQs by category and tag', 'dotes-faq-generator'), false, true),
    array(__('Analytics: most viewed questions, satisfaction and traffic sources', 'dotes-faq-generator'), false, true),
    array(__('Per-FAQ styling: colors, fonts, spacing and icons', 'dotes-faq-generator'), false, true),
    array(__('Blocks and tabs modes', 'dotes-faq-generator'), false, true),
    array(__('FAQs in custom post types and a "FAQs in this post" tab', 'dotes-faq-generator'), false, true),
);
?>
<div class="dotes-faq-showcase">

    <section class="dotes-faq-sc-hero">
        <span class="dotes-faq-sc-pill"><?php esc_html_e('FAQ Generator Pro', 'dotes-faq-generator'); ?></span>
        <h2><?php esc_html_e('Your FAQs working on their own, across the whole site.', 'dotes-faq-generator'); ?></h2>
        <p><?php esc_html_e('Add them once, show them where it matters and find out which answers solve your visitors\' questions. No more pasting shortcodes post by post.', 'dotes-faq-generator'); ?></p>

        <?php if ($dotes_faq_pro_installed) : ?>
            <p class="dotes-faq-showcase__notice">
                <?php esc_html_e('FAQ Generator Pro is installed, but the license is not active.', 'dotes-faq-generator'); ?>
                <a href="<?php echo esc_url(admin_url('options-general.php?page=dotes-license')); ?>"><?php esc_html_e('Activate license', 'dotes-faq-generator'); ?></a>
            </p>
        <?php else : ?>
            <div class="dotes-faq-sc-actions">
                <a class="dotes-faq-sc-cta" href="<?php echo esc_url($dotes_faq_pro_url); ?>" target="_blank" rel="noopener"><?php esc_html_e('Discover FAQ Generator Pro', 'dotes-faq-generator'); ?> <span aria-hidden="true">→</span></a>
                <a class="dotes-faq-sc-link" href="#dotes-faq-sc-compare"><?php esc_html_e('Compare Free and Pro', 'dotes-faq-generator'); ?></a>
            </div>
        <?php endif; ?>

        <ul class="dotes-faq-sc-assurances">
            <li><?php esc_html_e('An add-on for the plugin you already use', 'dotes-faq-generator'); ?></li>
            <li><?php esc_html_e('Your FAQs and settings stay as they are', 'dotes-faq-generator'); ?></li>
            <li><?php esc_html_e('No migration: activate it and it just works', 'dotes-faq-generator'); ?></li>
        </ul>
    </section>

    <!-- Rules -->
    <section class="dotes-faq-sc-feature">
        <div class="dotes-faq-sc-copy">
            <span class="dotes-faq-sc-kicker"><?php esc_html_e('Display rules', 'dotes-faq-generator'); ?></span>
            <h3><?php esc_html_e('One FAQ, hundreds of pages, zero manual work', 'dotes-faq-generator'); ?></h3>
            <ul class="dotes-faq-sc-checks">
                <li><?php esc_html_e('Choose where the FAQ appears: entire site, post type, category, post, WooCommerce product or URL.', 'dotes-faq-generator'); ?></li>
                <li><?php esc_html_e('Exceptions are just as easy (e.g. everywhere except checkout).', 'dotes-faq-generator'); ?></li>
                <li><?php esc_html_e('Before or after the content, and the schema comes along.', 'dotes-faq-generator'); ?></li>
            </ul>
        </div>
        <div class="dotes-faq-sc-visual" aria-hidden="true">
            <span class="dotes-faq-sc-example"><?php echo esc_html($dotes_faq_example); ?></span>
            <div class="dotes-faq-sc-window">
                <div class="dotes-faq-sc-window__bar"><i></i><i></i><i></i><span><?php esc_html_e('FAQ "Shipping and delivery" › Automatic display', 'dotes-faq-generator'); ?></span></div>
                <div class="dotes-faq-sc-rules">
                    <div class="dotes-faq-sc-rule-head"><?php esc_html_e('Show on', 'dotes-faq-generator'); ?> <b><?php esc_html_e('After the content', 'dotes-faq-generator'); ?></b></div>
                    <div class="dotes-faq-sc-rule is-include"><span><?php esc_html_e('Products in category', 'dotes-faq-generator'); ?></span><b><?php esc_html_e('Shoes', 'dotes-faq-generator'); ?></b></div>
                    <div class="dotes-faq-sc-rule is-include"><span><?php esc_html_e('Posts in category', 'dotes-faq-generator'); ?></span><b><?php esc_html_e('Size guide', 'dotes-faq-generator'); ?></b></div>
                    <div class="dotes-faq-sc-rule-head"><?php esc_html_e('Except', 'dotes-faq-generator'); ?></div>
                    <div class="dotes-faq-sc-rule is-exclude"><span><?php esc_html_e('URL', 'dotes-faq-generator'); ?></span><b>/checkout/*</b></div>
                    <p class="dotes-faq-sc-rule-result"><?php esc_html_e('Shown on 214 pages', 'dotes-faq-generator'); ?></p>
                </div>
            </div>
        </div>
    </section>

    <!-- Analytics -->
    <section class="dotes-faq-sc-feature is-reversed">
        <div class="dotes-faq-sc-copy">
            <span class="dotes-faq-sc-kicker"><?php esc_html_e('Analytics', 'dotes-faq-generator'); ?></span>
            <h3><?php esc_html_e('Find out which answers help and which ones confuse', 'dotes-faq-generator'); ?></h3>
            <ul class="dotes-faq-sc-checks">
                <li><?php esc_html_e('Most viewed and most opened questions, by period.', 'dotes-faq-generator'); ?></li>
                <li><?php esc_html_e('Satisfaction with each answer from "was this helpful?" votes.', 'dotes-faq-generator'); ?></li>
                <li><?php esc_html_e('Traffic sources, devices and times of day.', 'dotes-faq-generator'); ?></li>
                <li><?php esc_html_e('Everything in your own database, exportable to CSV.', 'dotes-faq-generator'); ?></li>
            </ul>
        </div>
        <div class="dotes-faq-sc-visual" aria-hidden="true">
            <span class="dotes-faq-sc-example"><?php echo esc_html($dotes_faq_example); ?></span>
            <div class="dotes-faq-sc-window">
                <div class="dotes-faq-sc-window__bar"><i></i><i></i><i></i><span><?php esc_html_e('Analytics › last 30 days', 'dotes-faq-generator'); ?></span></div>
                <div class="dotes-faq-sc-kpis">
                    <div><b>12.480</b><span><?php esc_html_e('questions displayed', 'dotes-faq-generator'); ?></span></div>
                    <div><b>3.210</b><span><?php esc_html_e('questions opened', 'dotes-faq-generator'); ?></span></div>
                    <div><b>84%</b><span><?php esc_html_e('satisfaction', 'dotes-faq-generator'); ?></span></div>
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
                            <div><strong><?php esc_html_e('Traffic sources', 'dotes-faq-generator'); ?></strong><span class="dotes-faq-sc-bar"><span style="width: 62%;"></span></span><p><?php esc_html_e('Google 62% · Direct 21% · Instagram 9%', 'dotes-faq-generator'); ?></p></div>
                            <div><strong><?php esc_html_e('Devices', 'dotes-faq-generator'); ?></strong><span class="dotes-faq-sc-bar"><span style="width: 71%;"></span></span><p><?php esc_html_e('Mobile 71% · Desktop 26%', 'dotes-faq-generator'); ?></p></div>
                        </div>
                    </div>
                    <span class="dotes-faq-sc-lock"><?php esc_html_e('Full report in Pro', 'dotes-faq-generator'); ?></span>
                </div>
            </div>
        </div>
    </section>

    <!-- Style and modes -->
    <section class="dotes-faq-sc-feature">
        <div class="dotes-faq-sc-copy">
            <span class="dotes-faq-sc-kicker"><?php esc_html_e('Styling and display modes', 'dotes-faq-generator'); ?></span>
            <h3><?php esc_html_e('Each FAQ matching the look of the page it is on', 'dotes-faq-generator'); ?></h3>
            <ul class="dotes-faq-sc-checks">
                <li><?php esc_html_e('Blocks and tabs modes, in addition to accordion and list.', 'dotes-faq-generator'); ?></li>
                <li><?php esc_html_e('Custom colors, fonts, spacing and icons for each FAQ.', 'dotes-faq-generator'); ?></li>
                <li><?php esc_html_e('Live preview while you edit.', 'dotes-faq-generator'); ?></li>
            </ul>
        </div>
        <div class="dotes-faq-sc-visual" aria-hidden="true">
            <span class="dotes-faq-sc-example"><?php echo esc_html($dotes_faq_example); ?></span>
            <div class="dotes-faq-sc-tabsmode">
                <div class="dotes-faq-sc-tabsmode__nav">
                    <span class="is-active"><?php esc_html_e('Delivery', 'dotes-faq-generator'); ?></span>
                    <span><?php esc_html_e('Exchanges', 'dotes-faq-generator'); ?></span>
                    <span><?php esc_html_e('Payment', 'dotes-faq-generator'); ?></span>
                </div>
                <div class="dotes-faq-sc-tabsmode__panel">
                    <strong><?php esc_html_e('How long does delivery take?', 'dotes-faq-generator'); ?></strong>
                    <span class="dotes-faq-sc-line"></span>
                    <span class="dotes-faq-sc-line is-short"></span>
                </div>
            </div>
            <div class="dotes-faq-sc-blocksmode">
                <div><b>+</b><?php esc_html_e('Can I exchange the size?', 'dotes-faq-generator'); ?></div>
                <div><b>+</b><?php esc_html_e('Is shipping free?', 'dotes-faq-generator'); ?></div>
            </div>
        </div>
    </section>

    <!-- Terms -->
    <section class="dotes-faq-sc-feature is-reversed">
        <div class="dotes-faq-sc-copy">
            <span class="dotes-faq-sc-kicker"><?php esc_html_e('FAQs by category and tag', 'dotes-faq-generator'); ?></span>
            <h3><?php esc_html_e('Choose it on the category, show it on all of its posts', 'dotes-faq-generator'); ?></h3>
            <ul class="dotes-faq-sc-checks">
                <li><?php esc_html_e('Select FAQs on the screen of each category, tag or taxonomy.', 'dotes-faq-generator'); ?></li>
                <li><?php esc_html_e('They appear in the term\'s posts and on its archive page.', 'dotes-faq-generator'); ?></li>
                <li><?php esc_html_e('FAQs in custom post types too.', 'dotes-faq-generator'); ?></li>
            </ul>
        </div>
        <div class="dotes-faq-sc-visual" aria-hidden="true">
            <span class="dotes-faq-sc-example"><?php echo esc_html($dotes_faq_example); ?></span>
            <div class="dotes-faq-sc-window">
                <div class="dotes-faq-sc-window__bar"><i></i><i></i><i></i><span><?php esc_html_e('Category: Recipes', 'dotes-faq-generator'); ?></span></div>
                <div class="dotes-faq-sc-term">
                    <p><b><?php esc_html_e('FAQs for this category', 'dotes-faq-generator'); ?></b></p>
                    <label><span class="dotes-faq-sc-check is-on"></span><?php esc_html_e('Can I freeze the recipes?', 'dotes-faq-generator'); ?></label>
                    <label><span class="dotes-faq-sc-check is-on"></span><?php esc_html_e('How do I replace gluten?', 'dotes-faq-generator'); ?></label>
                    <label><span class="dotes-faq-sc-check"></span><?php esc_html_e('How many servings does each recipe make?', 'dotes-faq-generator'); ?></label>
                    <p class="dotes-faq-sc-rule-result"><?php esc_html_e('Shown in 87 posts and on the category archive', 'dotes-faq-generator'); ?></p>
                </div>
            </div>
        </div>
    </section>

    <!-- Comparison -->
    <section class="dotes-faq-sc-compare" id="dotes-faq-sc-compare">
        <h3><?php esc_html_e('Free or Pro?', 'dotes-faq-generator'); ?></h3>
        <table>
            <thead>
                <tr>
                    <th><?php esc_html_e('Feature', 'dotes-faq-generator'); ?></th>
                    <th><?php esc_html_e('Free', 'dotes-faq-generator'); ?></th>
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
                                    <span class="dotes-faq-sc-yes" role="img" aria-label="<?php esc_attr_e('Included', 'dotes-faq-generator'); ?>">✓</span>
                                <?php else : ?>
                                    <span class="dotes-faq-sc-no" role="img" aria-label="<?php esc_attr_e('Not included', 'dotes-faq-generator'); ?>">—</span>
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
                <h3><?php esc_html_e('Ready for your FAQs to work for you?', 'dotes-faq-generator'); ?></h3>
                <p><?php esc_html_e('Install Pro alongside this plugin and everything you have already added keeps working.', 'dotes-faq-generator'); ?></p>
            </div>
            <a class="dotes-faq-sc-cta" href="<?php echo esc_url($dotes_faq_pro_url); ?>" target="_blank" rel="noopener"><?php esc_html_e('Discover FAQ Generator Pro', 'dotes-faq-generator'); ?> <span aria-hidden="true">→</span></a>
        </section>
    <?php endif; ?>
</div>
