<?php
/**
 * Admin modal: add/edit FAQ.
 *
 * @package Dotes_FAQ_Generator
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
        <!-- Modal para adicionar/editar FAQ -->
        <div id="faq-editor-modal" class="dotes-modal" style="display: none;">
            <div class="dotes-modal-content">
                <div class="dotes-modal-header">
                    <h3 id="faq-modal-title"><?php esc_html_e('New FAQ', 'dotes-faq-generator'); ?></h3>
                    <button type="button" class="dotes-modal-close" aria-label="<?php esc_attr_e('Close', 'dotes-faq-generator'); ?>">×</button>
                </div>
                
                <div class="dotes-modal-body">
                    <form id="faq-form">
                        <input type="hidden" id="faq_id" name="faq_id" value="">
                        
                        <table class="form-table">
                            <tr>
                                <th><label for="faq_category"><?php esc_html_e('Category', 'dotes-faq-generator'); ?></label></th>
                                <td>
                                    <select id="faq_category" name="category_id" required>
                                        <option value=""><?php esc_html_e('Select a category', 'dotes-faq-generator'); ?></option>
                                    </select>
                                    <p class="description"><?php esc_html_e('Category the FAQ will be organized under.', 'dotes-faq-generator'); ?></p>
                                </td>
                            </tr>
                            
                            <tr>
                                <th><label for="faq_title"><?php esc_html_e('FAQ title', 'dotes-faq-generator'); ?></label></th>
                                <td>
                                    <input type="text" id="faq_title" name="faq_title" class="large-text" placeholder="<?php esc_attr_e('Optional', 'dotes-faq-generator'); ?>">
                                    <p class="description"><?php esc_html_e('Shown above the questions. If left blank, no title is displayed.', 'dotes-faq-generator'); ?></p>
                                </td>
                            </tr>
                            
                            <tr>
                                <th style="vertical-align: top; padding-top: 20px;">
                                    <label><?php esc_html_e('Questions and answers', 'dotes-faq-generator'); ?></label>
                                </th>
                                <td>
                                    <div id="faq-questions-container">
                                        <div class="faq-question-item" data-index="0">
                                            <div class="faq-question-header">
                                                <h4><?php esc_html_e('Question 1', 'dotes-faq-generator'); ?></h4>
                                                <button type="button" class="remove-question button-link-delete" style="display: none;">
                                                    <i class="fas fa-times" aria-hidden="true"></i> <?php esc_html_e('Remove', 'dotes-faq-generator'); ?>
                                                </button>
                                            </div>
                                            <div class="faq-question-fields">
                                                <label class="question-label"><?php esc_html_e('Question:', 'dotes-faq-generator'); ?></label>
                                                <input type="text" name="faq_questions[0][question]" class="large-text faq-question-input" required>
                                                
                                                <label class="answer-label"><?php esc_html_e('Answer:', 'dotes-faq-generator'); ?></label>
                                                <div class="answer-editor-container">
                                                    <textarea name="faq_questions[0][answer]" id="faq_answer_0" class="faq-answer-textarea" rows="6" required></textarea>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="faq-questions-actions">
                                        <button type="button" id="add-question" class="button button-secondary">
                                            <i class="fas fa-plus" aria-hidden="true"></i> <?php esc_html_e('Add question', 'dotes-faq-generator'); ?>
                                        </button>
                                    </div>
                                    
                                    <p class="description">
                                        <?php esc_html_e('Group questions on the same topic, up to 10 per FAQ.', 'dotes-faq-generator'); ?>
                                    </p>
                                </td>
                            </tr>
                            
                            <tr>
                                <th>
                                    <i class="fas fa-star" aria-hidden="true"></i>
                                    <?php esc_html_e('Featured', 'dotes-faq-generator'); ?>
                                </th>
                                <td class="fancy_checkbox">
                                    <input type="checkbox" id="faq_featured" name="featured" value="1">
                                    <label for="faq_featured">
                                        <strong><?php esc_html_e('Mark as featured FAQ', 'dotes-faq-generator'); ?></strong>
                                    </label>
                                    <p class="description"><?php esc_html_e('Shown first in listings, with the "Featured" badge, and in the shortcode with featured="true".', 'dotes-faq-generator'); ?></p>
                                </td>
                            </tr>
                            
<?php include DOTES_FAQ_GENERATOR_PLUGIN_PATH . 'templates/admin/editor-display-mode.php'; ?>
                            <?php
                            /**
                             * Prints extra rows (<tr>) of the FAQ editors. Fields named "style_*" are
                             * sent with the FAQ and stored through the dotes_faq_style_fields filter;
                             * other fields can be added with the jQuery event "dotesFaq:collectData".
                             *
                             * @param string $context admin-modal|editor-modal.
                             */
                            do_action('dotes_faq_editor_rows', 'admin-modal');
                            ?>
                        </table>
                    </form>
                </div>
                
                <div class="dotes-modal-footer">
                    <button type="button" class="button button-primary save-faq">
                        <?php esc_html_e('Save FAQ', 'dotes-faq-generator'); ?>
                    </button>
                    <button type="button" class="button button-secondary dotes-modal-close">
                        <?php esc_html_e('Cancel', 'dotes-faq-generator'); ?>
                    </button>
                </div>
            </div>
        </div>
