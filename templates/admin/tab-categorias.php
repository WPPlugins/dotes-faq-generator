<?php
/**
 * Admin tab: categories.
 *
 * @package Dotes_FAQ_Generator
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
                        <h2><i class="fas fa-tags"></i> <?php esc_html_e('Gerenciar Categorias', 'dotes-faq-generator'); ?></h2>
                        
                        <div class="category-management-header">
                            <div class="category-actions">
                                <button type="button" class="button button-primary" id="add-category-btn">
                                    <i class="fas fa-plus"></i> <?php esc_html_e('Adicionar Nova Categoria', 'dotes-faq-generator'); ?>
                                </button>
                            </div>
                        </div>
                        
                        <div id="categories-list">
                            <!-- Categories will be loaded here via AJAX -->
                        </div>
