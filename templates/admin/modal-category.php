<?php
/**
 * Admin modal: add/edit category.
 *
 * @package Dotes_FAQ_Generator
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
        <!-- Modal para Categoria -->
        <div id="category-editor-modal" class="dotes-modal" style="display: none;">
            <div class="dotes-modal-content">
                <div class="dotes-modal-header">
                    <h3 id="category-modal-title"><?php esc_html_e('New Category', 'dotes-faq-generator'); ?></h3>
                    <button type="button" class="dotes-modal-close"><?php esc_html_e('×', 'dotes-faq-generator'); ?></button>
                </div>
                
                <div class="dotes-modal-body">
                    <form id="category-form">
                        <input type="hidden" id="category_id" name="category_id" value="">
                        
                        <table class="form-table">
                            <tr>
                                <th>
                                    <label for="category_name">
                                        <i class="fas fa-tag"></i>
                                        <?php esc_html_e('Category name *', 'dotes-faq-generator'); ?>
                                    </label>
                                </th>
                                <td>
                                    <input type="text" name="category_name" id="category_name" class="regular-text" required>
                                    <p class="description"><?php esc_html_e('Category name shown to users.', 'dotes-faq-generator'); ?></p>
                                </td>
                            </tr>
                            
                            <tr>
                                <th>
                                    <label for="category_slug">
                                        <i class="fas fa-link"></i>
                                        <?php esc_html_e('Slug', 'dotes-faq-generator'); ?>
                                    </label>
                                </th>
                                <td>
                                    <input type="text" name="category_slug" id="category_slug" class="regular-text">
                                    <p class="description"><?php esc_html_e('Friendly URL (generated automatically if empty).', 'dotes-faq-generator'); ?></p>
                                </td>
                            </tr>
                            
                            <tr>
                                <th>
                                    <label for="category_description">
                                        <i class="fas fa-align-left"></i>
                                        <?php esc_html_e('Description', 'dotes-faq-generator'); ?>
                                    </label>
                                </th>
                                <td>
                                    <textarea name="category_description" id="category_description" rows="3" class="large-text"></textarea>
                                    <p class="description"><?php esc_html_e('Optional category description.', 'dotes-faq-generator'); ?></p>
                                </td>
                            </tr>
                            
                            <tr>
                                <th>
                                    <label for="category_icon">
                                        <i class="fas fa-icons"></i>
                                        <?php esc_html_e('Icon', 'dotes-faq-generator'); ?>
                                    </label>
                                </th>
                                <td>
                                    <input type="text" name="category_icon" id="category_icon" class="regular-text" placeholder="<?php esc_attr_e('fas fa-question-circle', 'dotes-faq-generator'); ?>">
                                    <p class="description"><?php esc_html_e('Font Awesome icon class (e.g. fas fa-question-circle).', 'dotes-faq-generator'); ?></p>
                                </td>
                            </tr>
                            
                            <tr>
                                <th>
                                    <label for="category_color">
                                        <i class="fas fa-palette"></i>
                                        <?php esc_html_e('Color', 'dotes-faq-generator'); ?>
                                    </label>
                                </th>
                                <td>
                                    <input type="color" name="category_color" id="category_color" value="#0073aa">
                                    <p class="description"><?php esc_html_e('Category color for visual identification.', 'dotes-faq-generator'); ?></p>
                                </td>
                            </tr>
                        </table>
                    </form>
                </div>
                
                <div class="dotes-modal-footer">
                    <button type="button" id="save-category" class="button button-primary save-category">
                        <?php esc_html_e('Save Category', 'dotes-faq-generator'); ?>
                    </button>
                    <button type="button" class="button button-secondary dotes-modal-close">
                        <?php esc_html_e('Cancel', 'dotes-faq-generator'); ?>
                    </button>
                </div>
            </div>
        </div>
