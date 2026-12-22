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
                    <h3><?php esc_html_e('Criar nova FAQ', 'dotes-faq-generator'); ?></h3>
                    <button type="button" class="dotes-modal-close global-modal-close">×</button>
                </div>
                
                <div class="dotes-modal-body">
                    <!-- Abas do Modal -->
                    <div class="global-modal-tabs">
                        <nav class="nav-tab-wrapper">
                            <a href="#tab-create" class="nav-tab nav-tab-active"><?php esc_html_e('Criar nova FAQ', 'dotes-faq-generator'); ?></a>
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
                                <th><label for="global_faq_category"><?php esc_html_e('Categoria', 'dotes-faq-generator'); ?> <span style="color: red;">*</span></label></th>
                                <td>
                                    <select id="global_faq_category" name="category_id" required>
                                        <option value=""><?php esc_html_e('Selecione uma categoria', 'dotes-faq-generator'); ?></option>
                                        <!-- Categories will be loaded dynamically -->
                                    </select>
                                    <p class="description"><?php esc_html_e('Categoria onde a FAQ será organizada.', 'dotes-faq-generator'); ?></p>
                                </td>
                            </tr>
                            
                            <tr>
                                <th><label for="global_faq_title"><?php esc_html_e('Título da FAQ', 'dotes-faq-generator'); ?></label></th>
                                <td>
                                    <input type="text" id="global_faq_title" name="faq_title" class="large-text" placeholder="<?php esc_attr_e('Opcional', 'dotes-faq-generator'); ?>">
                                    <p class="description"><?php esc_html_e('Aparece acima das perguntas. Em branco, nenhum título é exibido.', 'dotes-faq-generator'); ?></p>
                                </td>
                            </tr>
                            
                            <tr>
                                <th style="vertical-align: top; padding-top: 20px;">
                                    <label><?php esc_html_e('Perguntas e respostas', 'dotes-faq-generator'); ?> <span style="color: red;">*</span></label>
                                </th>
                                <td>
                                    <!-- Versão simplificada para contexto do editor -->
                                    <div class="faq-question-simple" style="display: none;">
                                        <div class="faq-question-fields">
                                            <label class="question-label"><?php esc_html_e('Pergunta:', 'dotes-faq-generator'); ?> <span style="color: red;">*</span></label>
                                            <input type="text" name="question" id="global_faq_question" class="large-text faq-question-input" required>
                                            
                                            <label class="answer-label"><?php esc_html_e('Resposta:', 'dotes-faq-generator'); ?> <span style="color: red;">*</span></label>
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
                                                    <h4><?php esc_html_e('Pergunta 1', 'dotes-faq-generator'); ?></h4>
                                                    <button type="button" class="remove-question button-link-delete" style="display: none;">
                                                        <i class="fas fa-times"></i> <?php esc_html_e('Remover', 'dotes-faq-generator'); ?>
                                                    </button>
                                                </div>
                                                <div class="faq-question-fields">
                                                    <label class="question-label"><?php esc_html_e('Pergunta:', 'dotes-faq-generator'); ?> <span style="color: red;">*</span></label>
                                                    <input type="text" name="global_faq_questions[0][question]" class="large-text faq-question-input" required>
                                                    
                                                    <label class="answer-label"><?php esc_html_e('Resposta:', 'dotes-faq-generator'); ?> <span style="color: red;">*</span></label>
                                                    <div class="answer-editor-container">
                                                        <textarea name="global_faq_questions[0][answer]" id="global_faq_answer_0" class="faq-answer-textarea" rows="6" required></textarea>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="faq-questions-actions">
                                            <button type="button" id="global-add-question" class="button button-secondary">
                                                <i class="fas fa-plus"></i> <?php esc_html_e('Adicionar pergunta', 'dotes-faq-generator'); ?>
                                            </button>
                                        </div>
                                        
                                        <p class="description">
                                            <?php esc_html_e('Reúna perguntas do mesmo assunto, até 10 por FAQ.', 'dotes-faq-generator'); ?>
                                        </p>
                                    </div>
                                </td>
                            </tr>
                            
                            <tr>
                                <th>
                                    <i class="fas fa-star"></i>
                                    <?php esc_html_e('Destaque', 'dotes-faq-generator'); ?>
                                </th>
                                <td class="fancy_checkbox">
                                    <input type="checkbox" id="global_faq_featured" name="featured" value="1">
                                    <label for="global_faq_featured">
                                        <strong><?php esc_html_e('Marcar como FAQ em destaque', 'dotes-faq-generator'); ?></strong>
                                    </label>
                                    <p class="description"><?php esc_html_e('Aparece primeiro nas listagens, com o selo "Destaque", e no shortcode com featured="true".', 'dotes-faq-generator'); ?></p>
                                </td>
                            </tr>
                            
                            <tr class="faq-insert-position-row">
                                <th style="vertical-align: top; padding-top: 20px;">
                                    <label>
                                        <i class="fas fa-map-marker-alt"></i>
                                        <?php esc_html_e('Inserir no conteúdo', 'dotes-faq-generator'); ?>
                                    </label>
                                </th>
                                <td>
                                    <table class="form-table position-mode-table">
                                        <tbody>
                                            <tr class="fancy_checkbox">
                                                <td>
                                                    <input type="radio" name="faq_position" value="before" id="simple-position-before" checked>
                                                    <label for="simple-position-before"><strong><?php esc_html_e('Antes do conteúdo', 'dotes-faq-generator'); ?></strong></label>
                                                </td>
                                            </tr>
                                            <tr class="fancy_checkbox">
                                                <td>
                                                    <input type="radio" name="faq_position" value="after" id="simple-position-after">
                                                    <label for="simple-position-after"><strong><?php esc_html_e('Depois do conteúdo', 'dotes-faq-generator'); ?></strong></label>
                                                </td>
                                            </tr>
                                            <tr class="fancy_checkbox">
                                                <td>
                                                    <input type="radio" name="faq_position" value="both" id="simple-position-both">
                                                    <label for="simple-position-both"><strong><?php esc_html_e('Antes e depois', 'dotes-faq-generator'); ?></strong></label>
                                                </td>
                                            </tr>
                                            <tr class="fancy_checkbox">
                                                <td>
                                                    <input type="radio" name="faq_position" value="shortcode" id="simple-position-shortcode">
                                                    <label for="simple-position-shortcode"><strong><?php esc_html_e('Não inserir (só mostrar o shortcode)', 'dotes-faq-generator'); ?></strong></label>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                    <p class="description">
                                        <i class="fas fa-info-circle"></i>
                                        <?php esc_html_e('Onde o shortcode da nova FAQ é colocado no post que está sendo editado.', 'dotes-faq-generator'); ?>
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
                            <i class="fas fa-save"></i> <?php esc_html_e('Salvar FAQ', 'dotes-faq-generator'); ?>
                        </button>
                        <button type="button" class="button dotes-modal-close global-modal-close">
                            <?php esc_html_e('Cancelar', 'dotes-faq-generator'); ?>
                        </button>
                    </div>
                    </div>

                    <?php do_action('dotes_faq_modal_tabs', 'content'); ?>

                </div>
            </div>
        </div>
