/**
 * Post editor: "Criar Nova FAQ" modal (create a FAQ group and insert its shortcode in the post).
 * Extensions add fields inside #global-faq-form (sent with the form) and tabs to the modal.
 */
jQuery(document).ready(function($) {
    var __ = wp.i18n.__;
    var sprintf = wp.i18n.sprintf;
    
    // Opens the FAQ modal (classic editor button and block editor panel).
    window.dotesFaqOpenModal = function() {
        // Load categories
        loadGlobalCategories();
        
        // Title and context of the modal
        setupContext();
        
        // Initialize TinyMCE for answer field
        initializeTinyMCE();
        
        $("#global-faq-modal").show();
        
        // Clear error notices when user starts typing
        var $modal = $("#global-faq-modal");
        $modal.find('input, textarea, select').on('input change', function() {
            $modal.find('.modal-notice-error').fadeOut(300, function() {
                $(this).remove();
            });
        });
    };

    // "Inserir FAQ" button of the classic editor (media buttons row).
    $(document).on('click', '#dotes-faq-classic-button', function(e) {
        e.preventDefault();
        window.dotesFaqOpenModal();
    });

    // Initialize TinyMCE for answer field
    function initializeTinyMCE() {
        setTimeout(function() {
            if (typeof tinymce !== 'undefined') {
                tinymce.init({
                    selector: '#global_faq_answer_0',
                    height: 200,
                    menubar: false,
                    plugins: 'lists link paste',
                    toolbar: 'undo redo | formatselect | bold italic | alignleft aligncenter alignright | bullist numlist | link | removeformat',
                    branding: false,
                    setup: function(editor) {
                        editor.on('change', function() {
                            editor.save();
                            // Clear any existing error notices when user starts typing
                            $('#global-faq-modal .modal-notice-error').fadeOut(300, function() {
                                $(this).remove();
                            });
                        });
                    }
                });
            }
        }, 300);
    }
    
    // Initialize multiple questions functionality
    function initializeMultipleQuestions() {
        // Add question handler
        $('#global-add-question').off('click').on('click', function() {
            // Next free index (after a removal the count can repeat an index in use).
            var index = 0;
            $('#global-faq-questions-container .faq-question-item').each(function() {
                index = Math.max(index, (parseInt($(this).attr('data-index'), 10) || 0) + 1);
            });
            var editorId = 'global_faq_answer_' + index;
            
            var newQuestion = '<div class="faq-question-item" data-index="' + index + '">' +
                '<div class="faq-question-header">' +
                    '<h4>' + $('<div>').text(sprintf(__('Question %d', 'dotes-faq-generator'), index + 1)).html() + '</h4>' +
                    '<button type="button" class="remove-question button-link-delete">' +
                        '<i class="fas fa-times"></i> ' + $('<div>').text(__('Remove', 'dotes-faq-generator')).html() +
                    '</button>' +
                '</div>' +
                '<div class="faq-question-fields">' +
                    '<label class="question-label">' + $('<div>').text(__('Question:', 'dotes-faq-generator')).html() + ' <span style="color: red;">*</span></label>' +
                    '<input type="text" name="global_faq_questions[' + index + '][question]" class="large-text faq-question-input" required>' +
                    '<label class="answer-label">' + $('<div>').text(__('Answer:', 'dotes-faq-generator')).html() + ' <span style="color: red;">*</span></label>' +
                    '<div class="answer-editor-container">' +
                        '<textarea name="global_faq_questions[' + index + '][answer]" id="' + editorId + '" class="faq-answer-textarea" rows="6" required></textarea>' +
                    '</div>' +
                '</div>' +
            '</div>';
            
            $('#global-faq-questions-container').append(newQuestion);
            
            // Show remove buttons when there's more than one question
            if ($('#global-faq-questions-container .faq-question-item').length > 1) {
                $('.remove-question').show();
            }
            
            // Initialize TinyMCE for the new textarea
            if (typeof tinymce !== 'undefined') {
                setTimeout(function() {
                    tinymce.init({
                        selector: '#' + editorId,
                        height: 200,
                        menubar: false,
                        plugins: 'lists link paste',
                        toolbar: 'undo redo | formatselect | bold italic | alignleft aligncenter alignright | bullist numlist | link | removeformat',
                        branding: false,
                        setup: function(editor) {
                            editor.on('change', function() {
                                editor.save();
                                // Clear any existing error notices when user starts typing
                                $('#global-faq-modal .modal-notice-error').fadeOut(300, function() {
                                    $(this).remove();
                                });
                            });
                        }
                    });
                }, 100);
            }
        });
        
        // Remove question handler (namespaced: this function runs each time the modal opens)
        $(document).off('click.dotesFaqGlobal').on('click.dotesFaqGlobal', '#global-faq-modal .remove-question', function() {
            var $item = $(this).closest('.faq-question-item');
            var editorId = $item.find('textarea').attr('id');
            
            // Remove TinyMCE instance
            if (typeof tinymce !== 'undefined' && tinymce.get(editorId)) {
                tinymce.get(editorId).remove();
            }
            
            $item.remove();
            
            // Renumber questions
            $('#global-faq-questions-container .faq-question-item').each(function(index) {
                $(this).find('h4').text(sprintf(__('Question %d', 'dotes-faq-generator'), index + 1));
            });
            
            // Hide remove buttons if only one question remains
            if ($('#global-faq-questions-container .faq-question-item').length === 1) {
                $('.remove-question').hide();
            }
        });
    }
    
    // Title of the modal and multiple questions
    function setupContext() {
        var context = dotesFaqAdmin.context || {};
        
        $('.faq-question-simple').hide();
        $('.faq-questions-multiple').show();
        initializeMultipleQuestions();
        
        if (context.is_editing_post) {
            var postTitle = context.current_post_title || (context.current_post_type === 'page' ? __('this page', 'dotes-faq-generator') : __('this post', 'dotes-faq-generator'));
            $('#global-faq-modal .dotes-modal-header h3').text(sprintf(__('Create FAQ for: %s', 'dotes-faq-generator'), postTitle));
            $('#global-faq-modal .faq-insert-position-row').show();
        } else {
            $('#global-faq-modal .dotes-modal-header h3').text(__('Create new FAQ', 'dotes-faq-generator'));
            $('#global-faq-modal .faq-insert-position-row').hide();
        }
    }
    
    // Load categories for global modal
    function loadGlobalCategories() {
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'dotes_faq_get_categories',
                nonce: dotesFaqAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    var select = $('#global_faq_category');
                    select.empty().append($('<option value="">').text(__('Select a category', 'dotes-faq-generator')));
                    
                    $.each(response.data, function(index, category) {
                        select.append($('<option>').val(category.id).text(category.name));
                    });
                }
            },
            error: function() {

            }
        });
    }
    
    // Fechar modal
    $(document).on("click", ".global-modal-close", function() {
        $("#global-faq-modal").hide();
        $("#global-faq-form")[0].reset();
        
        /**
         * jQuery event "dotesFaq:modalClose": the editor modal was closed and reset.
         */
        $(document).trigger('dotesFaq:modalClose', [$("#global-faq-modal")]);
        
        // Clean up TinyMCE instances
        if (typeof tinymce !== 'undefined') {
            // First question editor
            if (tinymce.get('global_faq_answer_0')) {
                tinymce.get('global_faq_answer_0').remove();
            }
            
            // Multiple questions editors
            $('#global-faq-questions-container .faq-question-item').each(function() {
                var editorId = $(this).find('textarea').attr('id');
                if (tinymce.get(editorId)) {
                    tinymce.get(editorId).remove();
                }
            });
        }
        
        // Reset multiple questions to initial state
        var $container = $('#global-faq-questions-container');
        $container.find('.faq-question-item:not(:first)').remove();
        $container.find('input.faq-question-id').remove();
        $container.find('.faq-question-item:first input').val('');
        $container.find('.faq-question-item:first textarea').val('');
        $container.find('.faq-question-item:first h4').text(sprintf(__('Question %d', 'dotes-faq-generator'), 1));
        $('.remove-question').hide();
        
        // Clear title field
        $('#global_faq_title').val('');
        
        // Back to the first tab
        $('.global-modal-tabs .nav-tab:first').trigger('click');
        
        // Reinitialize TinyMCE for the first textarea when modal is reopened
        setTimeout(function() {
            if (typeof tinymce !== 'undefined' && !tinymce.get('global_faq_answer_0')) {
                initializeTinyMCE();
            }
        }, 500);
    });
    
    // Salvar FAQ
    $(document).on("click", ".global-save-faq", function() {
        // Sync TinyMCE content before serializing
        if (typeof tinymce !== 'undefined') {
            tinymce.triggerSave();
        }
        
        // Validate form data before sending
        var categoryId = $('#global_faq_category').val();
        var $modal = $("#global-faq-modal");
        var hasErrors = false;
        
        // Validate category
        if (!categoryId) {
            showGlobalModalNotice(__('Choose a category for the FAQ.', 'dotes-faq-generator'), 'error', $modal);
            $('#global_faq_category').focus();
            return;
        }
        
        // Validate questions and answers (always using multiple format now)
        $('#global-faq-questions-container .faq-question-item').each(function(index) {
            var $item = $(this);
            var question = $item.find('input[name*="[question]"]').val();
            var textarea = $item.find('textarea[name*="[answer]"]');
            var answer = textarea.val();
            
            // Try to get TinyMCE content if available
            var editorId = textarea.attr('id');
            if (typeof tinymce !== 'undefined' && tinymce.get(editorId)) {
                answer = tinymce.get(editorId).getContent();
            }
            
            // Validate question
            if (!question || question.trim() === '') {
                showGlobalModalNotice(sprintf(__('Fill in question %d.', 'dotes-faq-generator'), index + 1), 'error', $modal);
                $item.find('input[name*="[question]"]').focus();
                hasErrors = true;
                return false;
            }
            
            if (question.trim().length < 5) {
                showGlobalModalNotice(sprintf(__('Question %d must be at least 5 characters long.', 'dotes-faq-generator'), index + 1), 'error', $modal);
                $item.find('input[name*="[question]"]').focus();
                hasErrors = true;
                return false;
            }
            
            // Validate answer
            if (!answer || answer.trim() === '') {
                showGlobalModalNotice(sprintf(__('Fill in answer %d.', 'dotes-faq-generator'), index + 1), 'error', $modal);
                $item.find('textarea[name*="[answer]"]').focus();
                hasErrors = true;
                return false;
            }
            
            if (answer.trim().length < 10) {
                showGlobalModalNotice(sprintf(__('Answer %d must be at least 10 characters long.', 'dotes-faq-generator'), index + 1), 'error', $modal);
                $item.find('textarea[name*="[answer]"]').focus();
                hasErrors = true;
                return false;
            }
        });
        
        // Check for validation errors
        if (hasErrors) {
            return;
        }
        
        var formData = $("#global-faq-form").serialize();
        formData += '&action=dotes_faq_save_item&nonce=' + dotesFaqAdmin.nonce;
        
        var context = dotesFaqAdmin.context || {};
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: formData,
            success: function(response) {
                if (response.success) {
                    showGlobalModalNotice(__('FAQ saved.', 'dotes-faq-generator'), 'success', $modal);
                    
                    // Se estamos no contexto do editor, inserir FAQ no post
                    if (context.is_editing_post) {
                        insertFaqIntoPost(response.data.faq_id);
                    }
                    
                    /**
                     * jQuery event "dotesFaq:created" (faqId): a FAQ was created in the editor modal.
                     */
                    $(document).trigger('dotesFaq:created', [response.data.faq_id]);
                    
                    // Close modal after a short delay to show success message
                    setTimeout(function() {
                        $('.global-modal-close').first().trigger('click');
                    }, 1500);
                } else {
                    showGlobalModalNotice(sprintf(__('Error saving the FAQ: %s', 'dotes-faq-generator'), response.data), 'error', $modal);
                }
            },
            error: function() {
                showGlobalModalNotice(__('Connection error. Please try again.', 'dotes-faq-generator'), 'error', $modal);
            }
        });
    });
    
    // Insert FAQ into post content
    function insertFaqIntoPost(faqId) {
        var position = $('input[name="faq_position"]:checked').val() || 'before';
        var shortcode = '[dotes_faq id="' + faqId + '"]';
        
        // Check if we're in Gutenberg or Classic Editor
        if (typeof wp !== 'undefined' && wp.data && wp.data.select('core/block-editor')) {
            // Block editor: the plugin block (a new block for each position; the shortcode block as fallback).
            var editor = wp.data.dispatch('core/block-editor');
            var makeBlock = function() {
                return (wp.blocks.getBlockType && wp.blocks.getBlockType('dotes-faq/faq'))
                    ? wp.blocks.createBlock('dotes-faq/faq', { id: parseInt(faqId, 10) })
                    : wp.blocks.createBlock('core/shortcode', { text: shortcode });
            };
            
            if (position === 'before' || position === 'both') {
                editor.insertBlocks([makeBlock()], 0);
            }
            if (position === 'after' || position === 'both') {
                editor.insertBlocks([makeBlock()]);
            }
            
        } else if (typeof tinymce !== 'undefined' && tinymce.activeEditor) {
            // Classic Editor
            var content = tinymce.activeEditor.getContent();
            var newContent = '';
            
            if (position === 'before') {
                newContent = shortcode + '\n\n' + content;
            } else if (position === 'after') {
                newContent = content + '\n\n' + shortcode;
            } else if (position === 'both') {
                newContent = shortcode + '\n\n' + content + '\n\n' + shortcode;
            } else {
                newContent = content; // shortcode only - user will add manually
            }
            
            if (position !== 'shortcode') {
                tinymce.activeEditor.setContent(newContent);
            }
            
        } else {
            // Fallback for textarea
            var textarea = document.getElementById('content');
            if (textarea && position !== 'shortcode') {
                var content = textarea.value;
                var newContent = '';
                
                if (position === 'before') {
                    newContent = shortcode + '\n\n' + content;
                } else if (position === 'after') {
                    newContent = content + '\n\n' + shortcode;
                } else if (position === 'both') {
                    newContent = shortcode + '\n\n' + content + '\n\n' + shortcode;
                }
                
                textarea.value = newContent;
            }
        }
        
        // Show message about shortcode insertion
        if (position === 'shortcode') {
            // Create a temporary notification for shortcode info
            var shortcodeInfo = sprintf(__('FAQ created. Use the shortcode %s to show it wherever you want.', 'dotes-faq-generator'), '[dotes_faq id="' + faqId + '"]');

            
            // Show via WordPress admin notice if possible
            if (typeof wp !== 'undefined' && wp.data && wp.data.dispatch('core/notices')) {
                wp.data.dispatch('core/notices').createNotice('success', shortcodeInfo, { 
                    id: 'faq-shortcode-created',
                    isDismissible: true 
                });
            }
        }
    }
    
    /**
     * Show modal notice (same elegant style as main plugin)
     */
    function showGlobalModalNotice(message, type, $modal) {
        // Clear existing modal notices
        $modal.find('.modal-notice').remove();
        
        // Map types to icons and colors
        var typeConfig = {
            'success': { icon: 'fas fa-check-circle', class: 'modal-notice-success' },
            'error': { icon: 'fas fa-exclamation-circle', class: 'modal-notice-error' },
            'warning': { icon: 'fas fa-exclamation-triangle', class: 'modal-notice-warning' },
            'info': { icon: 'fas fa-info-circle', class: 'modal-notice-info' }
        };
        
        var config = typeConfig[type] || typeConfig['info'];
        
        // Create modal notice HTML
        var noticeHtml = '<div class="modal-notice ' + config.class + '">' +
            '<div class="modal-notice-content">' +
                '<i class="' + config.icon + '"></i>' +
                '<span class="modal-notice-message">' + escapeHtml(message) + '</span>' +
                '<button type="button" class="modal-notice-close">&times;</button>' +
            '</div>' +
        '</div>';
        
        // Insert the notice at the top of modal body
        $modal.find('.dotes-modal-body').prepend(noticeHtml);
        
        // Auto-hide success messages
        if (type === 'success') {
            setTimeout(function() {
                $modal.find('.modal-notice-success').fadeOut(300, function() {
                    $(this).remove();
                });
            }, 3000);
        }
        
        // Handle close button click
        $modal.find('.modal-notice-close').off('click').on('click', function() {
            $(this).closest('.modal-notice').fadeOut(300, function() {
                $(this).remove();
            });
        });
    }
    
    /**
     * Escape HTML to prevent XSS
     */
    function escapeHtml(text) {
        var map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, function(m) { return map[m]; });
    }
});
