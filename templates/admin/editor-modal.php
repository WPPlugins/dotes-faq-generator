<?php
/**
 * Editor modal: create a FAQ and insert it in the post (extensions add tabs).
 *
 * @package Dotes_FAQ_Generator
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
        <!-- Modal Global de FAQ -->
        <div id="global-faq-modal" class="dotes-modal" style="display: none;">
            <div class="dotes-modal-content dotes-modal-large">
                <div class="dotes-modal-header">
                    <h3><?php esc_html_e('Create new FAQ', 'dotes-faq-generator'); ?></h3>
                    <button type="button" class="dotes-modal-close global-modal-close">×</button>
                </div>
                
                <div class="dotes-modal-body">
                    <!-- Abas do Modal -->
                    <div class="global-modal-tabs">
                        <nav class="nav-tab-wrapper">
                            <a href="#tab-create" class="nav-tab nav-tab-active"><?php esc_html_e('Create new FAQ', 'dotes-faq-generator'); ?></a>
                            <?php
                            /**
                             * Prints extra tabs of the editor FAQ modal: echo <a href="#tab-{slug}" class="nav-tab">
                             * in 'nav' and <div id="tab-{slug}" class="global-tab-content" style="display:none"> in 'content'.
                             *
                             * @param string $part nav|content.
                             */
                            do_action('dotes_faq_modal_tabs', 'nav');
                            ?>
                        </nav>
                    </div>

                    <!-- Tab: Criar Nova FAQ -->
                    <div id="tab-create" class="global-tab-content active">
                    <form id="global-faq-form">
                        <table class="form-table">
                            <tr>
                                <th><label for="global_faq_category"><?php esc_html_e('Category', 'dotes-faq-generator'); ?> <span style="color: red;">*</span></label></th>
                                <td>
                                    <select id="global_faq_category" name="category_id" required>
                                        <option value=""><?php esc_html_e('Select a category', 'dotes-faq-generator'); ?></option>
                                        <!-- Categories will be loaded dynamically -->
                                    </select>
                                    <p class="description"><?php esc_html_e('Category the FAQ will be organized under.', 'dotes-faq-generator'); ?></p>
                                </td>
                            </tr>
                            
                            <tr>
                                <th><label for="global_faq_title"><?php esc_html_e('FAQ title', 'dotes-faq-generator'); ?></label></th>
                                <td>
                                    <input type="text" id="global_faq_title" name="faq_title" class="large-text" placeholder="<?php esc_attr_e('Optional', 'dotes-faq-generator'); ?>">
                                    <p class="description"><?php esc_html_e('Shown above the questions. If left blank, no title is displayed.', 'dotes-faq-generator'); ?></p>
                                </td>
                            </tr>
                            
                            <tr>
                                <th style="vertical-align: top; padding-top: 20px;">
                                    <label><?php esc_html_e('Questions and answers', 'dotes-faq-generator'); ?> <span style="color: red;">*</span></label>
                                </th>
                                <td>
                                    <!-- Versão simplificada para contexto do editor -->
                                    <div class="faq-question-simple" style="display: none;">
                                        <div class="faq-question-fields">
                                            <label class="question-label"><?php esc_html_e('Question:', 'dotes-faq-generator'); ?> <span style="color: red;">*</span></label>
                                            <input type="text" name="question" id="global_faq_question" class="large-text faq-question-input" required>
                                            
                                            <label class="answer-label"><?php esc_html_e('Answer:', 'dotes-faq-generator'); ?> <span style="color: red;">*</span></label>
                                            <div class="answer-editor-container">
                                                <textarea name="answer" id="global_faq_answer" class="faq-answer-textarea" rows="6" required></textarea>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Versão completa para modal admin -->
                                    <div class="faq-questions-multiple">
                                        <div id="global-faq-questions-container">
                                            <div class="faq-question-item" data-index="0">
                                                <div class="faq-question-header">
                                                    <h4><?php esc_html_e('Question 1', 'dotes-faq-generator'); ?></h4>
                                                    <button type="button" class="remove-question button-link-delete" style="display: none;">
                                                        <i class="fas fa-times"></i> <?php esc_html_e('Remove', 'dotes-faq-generator'); ?>
                                                    </button>
                                                </div>
                                                <div class="faq-question-fields">
                                                    <label class="question-label"><?php esc_html_e('Question:', 'dotes-faq-generator'); ?> <span style="color: red;">*</span></label>
                                                    <input type="text" name="global_faq_questions[0][question]" class="large-text faq-question-input" required>
                                                    
                                                    <label class="answer-label"><?php esc_html_e('Answer:', 'dotes-faq-generator'); ?> <span style="color: red;">*</span></label>
                                                    <div class="answer-editor-container">
                                                        <textarea name="global_faq_questions[0][answer]" id="global_faq_answer_0" class="faq-answer-textarea" rows="6" required></textarea>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="faq-questions-actions">
                                            <button type="button" id="global-add-question" class="button button-secondary">
                                                <i class="fas fa-plus"></i> <?php esc_html_e('Add question', 'dotes-faq-generator'); ?>
                                            </button>
                                        </div>
                                        
                                        <p class="description">
                                            <?php esc_html_e('Group questions on the same topic, up to 10 per FAQ.', 'dotes-faq-generator'); ?>
                                        </p>
                                    </div>
                                </td>
                            </tr>
                            
                            <tr>
                                <th>
                                    <i class="fas fa-star"></i>
                                    <?php esc_html_e('Featured', 'dotes-faq-generator'); ?>
                                </th>
                                <td class="fancy_checkbox">
                                    <input type="checkbox" id="global_faq_featured" name="featured" value="1">
                                    <label for="global_faq_featured">
                                        <strong><?php esc_html_e('Mark as featured FAQ', 'dotes-faq-generator'); ?></strong>
                                    </label>
                                    <p class="description"><?php esc_html_e('Shown first in listings, with the "Featured" badge, and in the shortcode with featured="true".', 'dotes-faq-generator'); ?></p>
                                </td>
                            </tr>
                            
                            <tr class="faq-insert-position-row">
                                <th style="vertical-align: top; padding-top: 20px;">
                                    <label>
                                        <i class="fas fa-map-marker-alt"></i>
                                        <?php esc_html_e('Insert into content', 'dotes-faq-generator'); ?>
                                    </label>
                                </th>
                                <td>
                                    <table class="form-table position-mode-table">
                                        <tbody>
                                            <tr class="fancy_checkbox">
                                                <td>
                                                    <input type="radio" name="faq_position" value="before" id="simple-position-before" checked>
                                                    <label for="simple-position-before"><strong><?php esc_html_e('Before the content', 'dotes-faq-generator'); ?></strong></label>
                                                </td>
                                            </tr>
                                            <tr class="fancy_checkbox">
                                                <td>
                                                    <input type="radio" name="faq_position" value="after" id="simple-position-after">
                                                    <label for="simple-position-after"><strong><?php esc_html_e('After the content', 'dotes-faq-generator'); ?></strong></label>
                                                </td>
                                            </tr>
                                            <tr class="fancy_checkbox">
                                                <td>
                                                    <input type="radio" name="faq_position" value="both" id="simple-position-both">
                                                    <label for="simple-position-both"><strong><?php esc_html_e('Before and after', 'dotes-faq-generator'); ?></strong></label>
                                                </td>
                                            </tr>
                                            <tr class="fancy_checkbox">
                                                <td>
                                                    <input type="radio" name="faq_position" value="shortcode" id="simple-position-shortcode">
                                                    <label for="simple-position-shortcode"><strong><?php esc_html_e('Do not insert (only show the shortcode)', 'dotes-faq-generator'); ?></strong></label>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                    <p class="description">
                                        <i class="fas fa-info-circle"></i>
                                        <?php esc_html_e('Where the new FAQ\'s shortcode is placed in the post being edited.', 'dotes-faq-generator'); ?>
                                    </p>
                                </td>
                            </tr>
                            
<?php include DOTES_FAQ_GENERATOR_PLUGIN_PATH . 'templates/admin/editor-display-mode.php'; ?>
                            <?php
                            /** This action is documented in templates/admin/modal-faq.php */
                            do_action('dotes_faq_editor_rows', 'editor-modal');
                            ?>
                        </table>
                    </form>
                    
                    <div class="dotes-modal-footer">
                        <button type="button" class="button button-primary global-save-faq">
                            <i class="fas fa-save"></i> <?php esc_html_e('Save FAQ', 'dotes-faq-generator'); ?>
                        </button>
                        <button type="button" class="button dotes-modal-close global-modal-close">
                            <?php esc_html_e('Cancel', 'dotes-faq-generator'); ?>
                        </button>
                    </div>
                    </div>

                    <?php do_action('dotes_faq_modal_tabs', 'content'); ?>

                </div>
            </div>
        </div>
