<?php
/**
 * Admin tab: FAQ list. The table (columns, search, pages) is built by DataTables in admin.js.
 *
 * @package Dotes_FAQ_Generator
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
                        <div class="faq-management-header">
                            <div class="faq-actions">
                                <button type="button" class="button button-primary" id="add-faq-btn">
                                    <i class="fas fa-plus" aria-hidden="true"></i> <?php esc_html_e('Adicionar Nova FAQ', 'dotes-faq-generator'); ?>
                                </button>
                            </div>
                            <p class="description"><?php esc_html_e('Cada FAQ reúne até 10 perguntas. Mostre no site pelo bloco "FAQ (Dotes)", pelo shortcode [dotes_faq id="10"] (o número da coluna "FAQ") ou pela caixa "FAQ do Post".', 'dotes-faq-generator'); ?></p>
                        </div>

                        <div id="faq-list-container">
                            <table id="faq-datatable" class="table table-striped table-bordered" style="width:100%"></table>
                        </div>
