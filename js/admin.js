/**
 * DOTES FAQ GENERATOR - ADMIN JAVASCRIPT
 * COMPLETELY REWRITTEN AND UNIFIED
 */
(function($) {
    'use strict';
    
    var __ = wp.i18n.__;
    var sprintf = wp.i18n.sprintf;
    
    // Global variables
    var dotesFaqAdminInit = false;
    var dataTableInitialized = false;
    
    // DOM Ready
    $(document).ready(function() {
        if (typeof dotesFaqAdmin === 'undefined') {

            return;
        }
        
        // Initialize everything (tabs: admin-page.js, which triggers "dotesFaq:tabShown")
        initializeModal();
        initializeFAQHandlers();
        initializeCategoryHandlers();
        
        // Tabs load their data the first time they are shown.
        $(document).on('dotesFaq:tabShown', function(e, target) {
            if (target === '#tab-faq' && !dataTableInitialized) {
                initializeDataTable();
            } else if (target === '#tab-categorias') {
                loadCategories();
            }
        });
        
        dotesFaqAdminInit = true;
    });
    
    /**
     * Initialize modal functionality
     */
    function initializeModal() {

        
        // Open modal buttons
        $(document).on('click', '#add-faq-btn, #add-first-faq', function(e) {
            e.preventDefault();

            openFAQModal();
        });
        
        // Close buttons of the FAQ editor modal (the post editor modal has its own handler).
        $(document).on('click', '#faq-editor-modal .dotes-modal-close', function() {

            closeFAQModal();
        });
        
        // Close when clicking outside
        $(document).on('click', '#faq-editor-modal', function(e) {
            if (e.target === this) {

                closeFAQModal();
            }
        });
        
        // Close modal with ESC key
        $(document).on('keydown', function(e) {
            if (e.keyCode === 27 && $('#faq-editor-modal').is(':visible')) { // ESC key

                closeFAQModal();
            }
        });
        

    }
    
    /**
     * Initialize FAQ handlers
     */
    function initializeFAQHandlers() {

        
        // THE SAVE BUTTON HANDLER - THIS IS THE MAIN ONE!
        $(document).off('click', '.save-faq'); // Remove any existing
        $(document).on('click', '.save-faq', function(e) {
            e.preventDefault();
            e.stopPropagation();
            



            
            saveFAQ();
            return false;
        });
        
        // ADD QUESTION BUTTON HANDLER
        $(document).off('click', '#add-question'); // Remove any existing
        $(document).on('click', '#add-question', function(e) {
            e.preventDefault();
            e.stopPropagation();
            

            addNewQuestion();
            return false;
        });
        
        // REMOVE QUESTION BUTTON HANDLER (for dynamically added questions)
        $(document).on('click', '#faq-editor-modal .remove-question', function(e) {
            e.preventDefault();
            e.stopPropagation();
            

            removeQuestion($(this));
            return false;
        });
        

    }
    
    /**
     * Initialize Category handlers
     */
    function initializeCategoryHandlers() {

        

        // Add category button
        $(document).on('click', '#add-category-btn', function(e) {
            e.preventDefault();

            
            // Test modal opening
            var $modal = $('#category-editor-modal');

            
            if ($modal.length > 0) {

                openCategoryModal();

            } else {

            }
        });
        
        // Edit category button
        $(document).on('click', '.edit-category', function(e) {
            e.preventDefault();
            var categoryId = $(this).data('id');
            editCategory(categoryId);
        });
        
        // Delete category button
        $(document).on('click', '.delete-category', function(e) {
            e.preventDefault();
            var categoryId = $(this).data('id');
            deleteCategory(categoryId);
        });
        
        // Save category (one handler: the button has both the id and the class).
        $(document).on('click', '#save-category, .save-category', function(e) {
            e.preventDefault();
            saveCategory();
        });
        
        // Form submit handler
        $(document).on('submit', '#category-form', function(e) {
            e.preventDefault();
            e.stopPropagation();

            saveCategory();
        });
        
        // Close category modal
        $(document).on('click', '#category-editor-modal .dotes-modal-close', function() {
            closeCategoryModal();
        });
        
        // Close category modal when clicking outside
        $(document).on('click', '#category-editor-modal', function(e) {
            if (e.target === this) {
                closeCategoryModal();
            }
        });
        
        // ESC key for category modal
        $(document).on('keydown', function(e) {
            if (e.keyCode === 27 && $('#category-editor-modal').is(':visible')) {
                closeCategoryModal();
            }
        });
        

    }
    
    /**
     * Load categories
     */
    function loadCategories() {

        
        $.ajax({
            url: dotesFaqAdmin.ajax_url,
            type: 'POST',
            data: {
                action: 'dotes_faq_get_categories',
                nonce: dotesFaqAdmin.nonce
            },
            beforeSend: function() {

                $('#categories-list').html('<div class="loading-categories">' + escapeHtml(__('Loading categories…', 'dotes-faq-generator')) + '</div>');
            },
            success: function(response) {

                
                if (response.success) {

                    displayCategories(response.data);
                } else {

                    $('#categories-list').html('<div class="error-categories">' + escapeHtml(sprintf(__('Error loading categories: %s', 'dotes-faq-generator'), response.data)) + '</div>');
                }
            },
            error: function(xhr, status, error) {

                $('#categories-list').html('<div class="error-categories">' + escapeHtml(__('Connection error while loading categories.', 'dotes-faq-generator')) + '</div>');
            }
        });
    }
    
    /**
     * Display categories in the list
     */
    function displayCategories(categories) {

        
        var $container = $('#categories-list');
        if (!$container.length) {

            return;
        }
        
        $container.empty();
        
        if (!categories || categories.length === 0) {

            $container.append('<p class="no-categories">' + escapeHtml(__('No categories found.', 'dotes-faq-generator')) + ' <a href="#" id="add-first-category">' + escapeHtml(__('Add the first category', 'dotes-faq-generator')) + '</a></p>');
            return;
        }
        

        
        var html = '<div class="categories-grid">';
        
        categories.forEach(function(category) {

            
            var iconHtml = '<i class="' + escapeHtml(category.icon || 'fas fa-folder') + '"></i>';
            var colorStyle = /^#[0-9a-f]{3,8}$/i.test(category.color || '') ? 'style="color: ' + category.color + '"' : '';
            
            html += '<div class="category-item" data-id="' + category.id + '">';
            html += '    <div class="category-icon" ' + colorStyle + '>' + iconHtml + '</div>';
            html += '    <div class="category-info">';
            html += '        <h3>' + escapeHtml(category.name) + '</h3>';
            html += '        <p class="category-slug">' + escapeHtml(category.slug) + '</p>';
            if (category.description) {
                html += '        <p class="category-description">' + escapeHtml(category.description) + '</p>';
            }
            html += '    </div>';
            html += '    <div class="category-actions">';
            html += '        <button class="edit-category button button-small" data-id="' + category.id + '">' + escapeHtml(__('Edit', 'dotes-faq-generator')) + '</button>';
            html += '        <button class="delete-category button button-small" data-id="' + category.id + '">' + escapeHtml(__('Delete', 'dotes-faq-generator')) + '</button>';
            html += '    </div>';
            html += '</div>';
        });
        
        html += '</div>';
        

        $container.html(html);
        

        
        // Handle add first category link
        $(document).off('click', '#add-first-category').on('click', '#add-first-category', function(e) {
            e.preventDefault();
            openCategoryModal();
        });
    }
    
    /**
     * Open category modal
     */
    function openCategoryModal(categoryData = null) {

        
        var $modal = $('#category-editor-modal');
        
        // Clear any existing notices
        $modal.find('.modal-notice').remove();
        
        // Reset form
        $('#category-form')[0].reset();
        $('#category_id').val('');
        
        // Set modal title and populate form if editing
        if (categoryData) {
            $('#category-modal-title').text(__('Edit category', 'dotes-faq-generator'));
            $('#category_id').val(categoryData.id);
            $('#category_name').val(categoryData.name);
            $('#category_slug').val(categoryData.slug);
            $('#category_description').val(categoryData.description || '');
            $('#category_icon').val(categoryData.icon || '');
            $('#category_color').val(categoryData.color || '#0073aa');
        } else {
            $('#category-modal-title').text(__('New category', 'dotes-faq-generator'));
            $('#category_color').val('#0073aa');
        }
        
        // Show modal
        $modal.show();
        
        // Focus on name field
        setTimeout(function() {
            $('#category_name').focus();
        }, 100);
        
        // Clear error notices when user starts typing
        $modal.find('input, textarea').on('input change', function() {
            $modal.find('.modal-notice-error').fadeOut(300, function() {
                $(this).remove();
            });
        });
        
        // Test save button visibility

        var $saveButton = $('#save-category');


        if ($saveButton.length > 0) {

        }
        

    }
    
    /**
     * Close category modal
     */
    function closeCategoryModal() {

        
        var $modal = $('#category-editor-modal');
        
        // Clear any existing notices
        $modal.find('.modal-notice').remove();
        
        // Reset form
        $('#category-form')[0].reset();
        $('#category_id').val('');
        
        $modal.hide();
        

    }
    
    /**
     * Edit category
     */
    function editCategory(categoryId) {

        
        $.ajax({
            url: dotesFaqAdmin.ajax_url,
            type: 'POST',
            data: {
                action: 'dotes_faq_get_categories',
                nonce: dotesFaqAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    var category = response.data.find(function(cat) {
                        return cat.id == categoryId;
                    });
                    
                    if (category) {
                        openCategoryModal(category);
                    } else {

                    }
                } else {

                }
            },
            error: function(xhr, status, error) {

            }
        });
    }
    
    /**
     * Delete category
     */
    function deleteCategory(categoryId) {

        
        if (!confirm(__('Delete this category? Its FAQs will be left without a category.', 'dotes-faq-generator'))) {
            return;
        }
        
        $.ajax({
            url: dotesFaqAdmin.ajax_url,
            type: 'POST',
            data: {
                action: 'dotes_faq_delete_category',
                nonce: dotesFaqAdmin.nonce,
                category_id: categoryId
            },
            success: function(response) {
                if (response.success) {
                    loadCategories(); // Reload categories list

                } else {
                    alert(sprintf(__('Error deleting the category: %s', 'dotes-faq-generator'), response.data));
                }
            },
            error: function(xhr, status, error) {

                alert(__('Connection error while deleting the category.', 'dotes-faq-generator'));
            }
        });
    }
    
    /**
     * Save category
     */
    function saveCategory() {
        // A save already running (double click): ignore.
        if ($('#category-editor-modal').data('saving')) {
            return;
        }

        
        // Test if dotesFaqAdmin is available
        if (typeof dotesFaqAdmin === 'undefined') {


            return;
        }
        

        
        var $modal = $('#category-editor-modal');
        if (!$modal.length) {

            return;
        }
        

        
        var categoryId = $('#category_id').val();
        var name = $('#category_name').val();
        var slug = $('#category_slug').val();
        var description = $('#category_description').val();
        var icon = $('#category_icon').val();
        var color = $('#category_color').val();
        
        
        // Clear existing notices
        $modal.find('.modal-notice').remove();
        
        // Validation
        if (!name || name.trim() === '') {

            showModalNotice(__('Enter the category name.', 'dotes-faq-generator'), 'error', $modal);
            $('#category_name').focus();
            return;
        }
        
        name = name.trim();
        
        if (name.length < 3) {

            showModalNotice(__('The category name must be at least 3 characters long.', 'dotes-faq-generator'), 'error', $modal);
            $('#category_name').focus();
            return;
        }
        
        // Auto-generate slug if empty
        if (!slug || slug.trim() === '') {

            slug = name.toLowerCase()
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '') // Remove accents
                .replace(/[^a-z0-9\s-]/g, '')
                .replace(/\s+/g, '-')
                .replace(/-+/g, '-')
                .replace(/^-|-$/g, '');
            $('#category_slug').val(slug);

        } else {
            slug = slug.trim();
        }
        
        if (!slug) {

            showModalNotice(__('Enter the category slug.', 'dotes-faq-generator'), 'error', $modal);
            $('#category_slug').focus();
            return;
        }
        
        // Clean other values
        description = description ? description.trim() : '';
        icon = icon ? icon.trim() : '';
        color = color || '#0073aa';
        
        var data = {
            action: 'dotes_faq_save_category',
            nonce: dotesFaqAdmin.nonce,
            name: name,
            slug: slug,
            description: description,
            icon: icon,
            color: color
        };
        
        if (categoryId) {
            data.category_id = categoryId;
        }
        



        
        $.ajax({
            url: dotesFaqAdmin.ajax_url,
            type: 'POST',
            data: data,
            beforeSend: function() {
                $modal.data('saving', true);
                $('#save-category').prop('disabled', true).text(__('Saving…', 'dotes-faq-generator'));
                $('.save-category').prop('disabled', true);
            },
            success: function(response) {

                
                if (response && response.success) {

                    showModalNotice(__('Category saved.', 'dotes-faq-generator'), 'success', $modal);
                    
                    // Close modal and reload categories after short delay
                    setTimeout(function() {

                        closeCategoryModal();
                        
                        // Force reload categories
                        setTimeout(function() {

                            loadCategories();
                        }, 300);
                    }, 1500);
                } else {
                    var errorMessage = response && response.data ? response.data : __('unknown error', 'dotes-faq-generator');

                    showModalNotice(sprintf(__('Error saving the category: %s', 'dotes-faq-generator'), errorMessage), 'error', $modal);
                }
            },
            error: function(xhr, status, error) {



                showModalNotice(sprintf(__('Connection error while saving the category: %s', 'dotes-faq-generator'), error), 'error', $modal);
            },
            complete: function() {
                $modal.data('saving', false);
                $('#save-category').prop('disabled', false).text(__('Save category', 'dotes-faq-generator'));
                $('.save-category').prop('disabled', false);
            }
        });
    }
    
    /**
     * Initialize DataTable
     */
    function initializeDataTable() {

        
        // Check if already initialized with our flag
        if (dataTableInitialized) {

            return;
        }
        
        // Check if DataTable is already initialized
        if ($.fn.DataTable.isDataTable('#faq-datatable')) {

            $('#faq-datatable').DataTable().destroy();
            $('#faq-datatable').empty();
        }
        
        // Columns come from PHP (Dotes_FAQ_Ajax_Groups::get_table_columns, filterable).
        var tableColumns = dotesFaqAdmin.table_columns || [];
        var $head = $('<tr>');
        tableColumns.forEach(function(column) {
            var $th = $('<th>').text(column.label);
            if (column.width) {
                $th.attr('width', parseInt(column.width, 10));
            }
            $head.append($th);
        });
        $('#faq-datatable').empty().append($('<thead>').append($head), $('<tbody>'));
        
        var faqTable = $('#faq-datatable').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: dotesFaqAdmin.ajax_url,
                type: 'POST',
                data: function(d) {
                    d.action = 'dotes_faq_get_faqs_datatable';
                    d.nonce = dotesFaqAdmin.nonce;
                }
            },
            columns: tableColumns.map(function(column, index) {
                return { data: index, width: column.width || null, orderable: !!column.orderable };
            }),
            order: [[0, 'desc']], // Ordenar por data de criação
            pageLength: 10,
            lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
            language: {
                processing: __('Processing…', 'dotes-faq-generator'),
                search: __('Search:', 'dotes-faq-generator'),
                lengthMenu: __('Show _MENU_ per page', 'dotes-faq-generator'),
                info: __('_START_ to _END_ of _TOTAL_', 'dotes-faq-generator'),
                infoEmpty: __('No FAQs', 'dotes-faq-generator'),
                infoFiltered: __('(filtered from _MAX_)', 'dotes-faq-generator'),
                infoPostFix: "",
                loadingRecords: __('Loading…', 'dotes-faq-generator'),
                zeroRecords: __('No FAQs found', 'dotes-faq-generator'),
                emptyTable: __('No FAQs added yet', 'dotes-faq-generator'),
                paginate: {
                    first: __('First', 'dotes-faq-generator'),
                    previous: __('Previous', 'dotes-faq-generator'),
                    next: __('Next', 'dotes-faq-generator'),
                    last: __('Last', 'dotes-faq-generator')
                },
                aria: {
                    sortAscending: __(': sort ascending', 'dotes-faq-generator'),
                    sortDescending: __(': sort descending', 'dotes-faq-generator')
                }
            },
            dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>' +
                 '<"row"<"col-sm-12"tr>>' +
                 '<"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>',
            responsive: true,
            autoWidth: false
        });
        
        // Event handlers for DataTable actions - now for FAQ groups
        $('#faq-datatable tbody').on('click', '.edit-faq-group', function() {
            var faqGroupId = $(this).data('id');
            editFAQGroup(faqGroupId);
        });
        
        $('#faq-datatable tbody').on('click', '.toggle-faq-group', function() {
            var faqGroupId = $(this).data('id');
            toggleFAQGroupStatus(faqGroupId);
        });
        
        $('#faq-datatable tbody').on('click', '.delete-faq-group', function() {
            var faqGroupId = $(this).data('id');
            deleteFAQGroup(faqGroupId);
        });
        
        // Add error handling
        faqTable.on('error.dt', function(e, settings, techNote, message) {


        });
        
        // Store DataTable instance globally
        window.faqDataTable = faqTable;
        
        // Mark as initialized
        dataTableInitialized = true;
        

    }
    
    
    
    
    
    
    
    
    
    
    /**
     * Delete FAQ Group
     */
    function deleteFAQGroup(faqGroupId) {
        
        if (!confirm(__('Delete this FAQ and all of its questions? This cannot be undone.', 'dotes-faq-generator'))) {
            return;
        }
        
        $.ajax({
            url: dotesFaqAdmin.ajax_url,
            type: 'POST',
            data: {
                action: 'dotes_faq_delete_group',
                nonce: dotesFaqAdmin.nonce,
                group_id: faqGroupId
            },
            success: function(response) {
                if (response.success) {
                    // Reload DataTable
                    window.faqDataTable.ajax.reload(null, false);
                    showModalNotice(__('FAQ deleted.', 'dotes-faq-generator'), 'success', $('#faq-editor-modal'));
                } else {
                    showModalNotice(sprintf(__('Error deleting the FAQ: %s', 'dotes-faq-generator'), response.data), 'error', $('#faq-editor-modal'));
                }
            },
            error: function() {
                showModalNotice(__('Connection error.', 'dotes-faq-generator'), 'error', $('#faq-editor-modal'));
            }
        });
    }
    
    /**
     * Edit FAQ Group
     */
    function editFAQGroup(faqGroupId) {
        // Load FAQ group data and open the modal in edit mode
        $.ajax({
            url: dotesFaqAdmin.ajax_url,
            type: 'POST',
            data: {
                action: 'dotes_faq_get_group',
                nonce: dotesFaqAdmin.nonce,
                group_id: faqGroupId
            },
            success: function(response) {
                if (response.success && response.data) {
                    openFAQModal(response.data);
                } else {
                    showModalNotice(sprintf(__('Error loading the FAQ: %s', 'dotes-faq-generator'), response.data), 'error', $('#faq-editor-modal'));
                }
            },
            error: function() {
                showModalNotice(__('Connection error.', 'dotes-faq-generator'), 'error', $('#faq-editor-modal'));
            }
        });
    }
    
    /**
     * Toggle FAQ Group Status
     */
    function toggleFAQGroupStatus(faqGroupId) {
        
        // Find the button element
        var $button = $('.toggle-faq-group[data-id="' + faqGroupId + '"]');
        var originalHtml = $button.html();
        
        // Show loading state
        $button.html('<i class="fas fa-spinner fa-spin"></i>').prop('disabled', true);
        
        $.ajax({
            url: dotesFaqAdmin.ajax_url,
            type: 'POST',
            data: {
                action: 'dotes_faq_toggle_group_status',
                nonce: dotesFaqAdmin.nonce,
                group_id: faqGroupId
            },
            success: function(response) {
                if (response.success) {
                    // Reload DataTable to show updated status
                    window.faqDataTable.ajax.reload(null, false);
                } else {
                    // Restore button state
                    $button.html(originalHtml).prop('disabled', false);
                    showModalNotice(sprintf(__('Error changing the status: %s', 'dotes-faq-generator'), response.data), 'error', $('#faq-editor-modal'));
                }
            },
            error: function() {
                // Restore button state
                $button.html(originalHtml).prop('disabled', false);
                showModalNotice(__('Connection error.', 'dotes-faq-generator'), 'error', $('#faq-editor-modal'));
            }
        });
    }
    
    /**
     * Load FAQ Group data into modal
     */
    function loadFAQGroupIntoModal(groupData) {
        // Group ID: the modal saves in edit mode while it is set
        $('#faq_id').val(groupData.group_id);
        $('#faq_title').val(groupData.title || '');
        $('#faq_featured').prop('checked', groupData.featured == '1');
        
        // Load all questions from this group
        loadGroupQuestions(groupData.questions);
        
        var meta = {};
        try {
            meta = JSON.parse(groupData.meta_data || '{}') || {};
        } catch (e) {}
        populateEditorFields(meta, groupData);
    }
    
    /**
     * Fill the per-FAQ fields (display mode) and let extensions fill theirs.
     *
     * @param {Object}      meta      Stored meta_data of the FAQ ({} for a new FAQ).
     * @param {Object|null} groupData Response of dotes_faq_get_group (null for a new FAQ).
     */
    function populateEditorFields(meta, groupData) {
        var $modal = $('#faq-editor-modal');
        $modal.find('select[name="style_display_mode"]').val(meta.display_mode || meta.style_display_mode || 'inherit');
        
        /**
         * jQuery event "dotesFaq:editorLoad" (meta, groupData|null, $modal): the FAQ modal
         * was opened for a new FAQ (groupData null) or loaded with an existing group.
         */
        $(document).trigger('dotesFaq:editorLoad', [meta, groupData || null, $modal]);
    }
    
    /**
     * Load questions into the modal form
     */
    function loadGroupQuestions(questions) {
        var $questionsContainer = $('#faq-questions-container');
        $questionsContainer.empty();
        
        if (questions && questions.length > 0) {
            questions.forEach(function(question, index) {
                addQuestionField(question.question, question.answer, index, question.id);
            });
        } else {
            // Add one empty question field if no questions exist
            addQuestionField('', '', 0);
        }
    }
    
    /**
     * Add question field to the form
     */
    function addQuestionField(questionText, answerText, index, faqId) {
        var $modal = $('#faq-editor-modal');
        var $container = $modal.find('#faq-questions-container');
        var editorId = 'faq_answer_' + index;
        
        // Only show remove button if it's not the first question
        var removeButtonHtml = index > 0 ? 
            '<button type="button" class="remove-question button button-secondary" data-index="' + index + '">' +
                '<i class="fas fa-trash"></i> ' + escapeHtml(__('Remove', 'dotes-faq-generator')) +
            '</button>' : '';
        
        var questionHtml = '<div class="faq-question-item" data-index="' + index + '"' + (faqId ? ' data-faq-id="' + parseInt(faqId, 10) + '"' : '') + '>' +
            '<div class="faq-question-header">' +
                '<h4>' + escapeHtml(sprintf(__('Question %d', 'dotes-faq-generator'), index + 1)) + '</h4>' +
                removeButtonHtml +
            '</div>' +
            '<div class="faq-question-fields">' +
                '<label for="faq_question_' + index + '" class="question-label">' + escapeHtml(__('Question:', 'dotes-faq-generator')) + '</label>' +
                '<input type="text" name="faq_questions[' + index + '][question]" id="faq_question_' + index + '" ' +
                    'class="faq-question-input" value="' + escapeHtml(questionText || '') + '" placeholder="' + escapeHtml(__('Type the question...', 'dotes-faq-generator')) + '" required>' +
                '<label for="' + editorId + '" class="answer-label">' + escapeHtml(__('Answer:', 'dotes-faq-generator')) + '</label>' +
                '<textarea name="faq_questions[' + index + '][answer]" id="' + editorId + '" ' +
                    'class="faq-answer-textarea" rows="5" placeholder="' + escapeHtml(__('Type the answer...', 'dotes-faq-generator')) + '" required>' + escapeHtml(answerText || '') + '</textarea>' +
            '</div>' +
        '</div>';
        
        // Add the question to the container
        $container.append(questionHtml);
        
        // Initialize TinyMCE for the answer field
        setTimeout(function() {
            if (typeof wp !== 'undefined' && wp.editor) {
                wp.editor.initialize(editorId, {
                    tinymce: {
                        wpautop: true,
                        plugins: 'charmap colorpicker compat3x directionality fullscreen hr image lists media paste tabfocus textcolor wordpress wpautoresize wpdialogs wpeditimage wpemoji wpgallery wplink wptextpattern wpview',
                        toolbar1: 'bold italic underline strikethrough | bullist numlist | blockquote hr wp_more | alignleft aligncenter alignright | link unlink | fullscreen | wp_adv',
                        toolbar2: 'formatselect | pastetext removeformat | charmap | outdent indent | undo redo | wp_help'
                    },
                    quicktags: {
                        buttons: 'strong,em,link,block,del,ins,img,ul,ol,li,code,more,close'
                    },
                    mediaButtons: false
                });
            }
        }, 500);
    }
    
    /**
     * Open FAQ Modal: empty for a new FAQ, or filled with a group (edit mode).
     *
     * @param {Object} [groupData] Response of dotes_faq_get_group.
     */
    function openFAQModal(groupData) {
        var $modal = $('#faq-editor-modal');
        
        // Start from a clean form (also removes extra questions and editors)
        closeFAQModal();
        
        if (groupData) {
            $('#faq-modal-title').text(sprintf(__('Edit FAQ #%d', 'dotes-faq-generator'), parseInt(groupData.group_id, 10)));
            loadFAQGroupIntoModal(groupData);
        } else {
            populateEditorFields({}, null);
        }
        
        // Show modal
        $modal.show();
        
        // Load categories (the select is rebuilt, so the group category is set afterwards)
        loadCategoriesForSelect(function() {
            if (groupData) {
                $('#faq_category').val(groupData.category_id);
            }
        });
        
        if (groupData) {
            // addQuestionField() starts the editors of the loaded questions.
            return;
        }
        
        // Initialize TinyMCE for the answer field
        setTimeout(function() {
            if (typeof wp !== 'undefined' && wp.editor) {
                wp.editor.initialize('faq_answer_0', {
                    tinymce: {
                        wpautop: true,
                        plugins: 'lists,media,paste,tabfocus,wordpress,wpautoresize,wpeditimage,wpgallery,wplink,wpdialogs,wpview',
                        toolbar1: 'bold,italic,underline,strikethrough,|,bullist,numlist,blockquote,|,alignleft,aligncenter,alignright,|,link,unlink,|,wp_adv',
                        toolbar2: 'formatselect,underline,alignjustify,forecolor,|,pastetext,removeformat,charmap,|,outdent,indent,|,undo,redo,wp_help',
                        setup: function(editor) {
                            editor.on('change', function() {
                                editor.save();
                                // Clear any existing error notices when user starts typing
                                $modal.find('.modal-notice-error').fadeOut(300, function() {
                                    $(this).remove();
                                });
                            });
                        }
                    },
                    quicktags: {
                        buttons: 'strong,em,link,block,del,ins,img,ul,ol,li,code,more,close'
                    },
                    mediaButtons: false
                });
            }
        }, 500);
        
        // Clear error notices when user starts typing in form fields
        $modal.find('input, select, textarea').on('input change', function() {
            $modal.find('.modal-notice-error').fadeOut(300, function() {
                $(this).remove();
            });
        });
        

    }
    
    /**
     * Close FAQ Modal and cleanup
     */
    function closeFAQModal() {

        
        var $modal = $('#faq-editor-modal');
        
        // Clear any existing notices
        $modal.find('.modal-notice').remove();
        
        // Remove all TinyMCE editors before closing
        if (typeof wp !== 'undefined' && wp.editor) {
            $modal.find('.faq-question-item').each(function(index) {
                var editorId = 'faq_answer_' + index;
                if (wp.editor.getContent && wp.editor.getContent(editorId) !== undefined) {
                    wp.editor.remove(editorId);

                }
            });
        }
        
        // Reset form and clear all questions except the first one
        if ($('#faq-form').length) {
            $('#faq-form')[0].reset();
        }
        $('#faq_id').val('');
        $('#faq_title').val('');
        $('#faq-modal-title').text(__('New FAQ', 'dotes-faq-generator'));
        
        // Remove all extra questions, keep only the first one
        var $container = $modal.find('#faq-questions-container');
        $container.find('.faq-question-item:not(:first)').remove();
        
        // Reset the first question
        var $firstQuestion = $container.find('.faq-question-item:first');
        if ($firstQuestion.length > 0) {
            $firstQuestion.removeAttr('data-faq-id').removeData('faq-id');
            $firstQuestion.find('input').val('').attr('value', '');
            $firstQuestion.find('textarea').val('').text('');
            $firstQuestion.find('.faq-question-header h4').text(sprintf(__('Question %d', 'dotes-faq-generator'), 1));
            $firstQuestion.find('.remove-question').hide(); // Hide remove button for first question
        }
        
        $modal.hide();
        

    }
    
    /**
     * Save FAQ - MAIN FUNCTION
     */
    function saveFAQ() {
        var $modal = $('#faq-editor-modal');
        
        // A save already running (double click): ignore.
        if ($modal.data('saving')) {
            return;
        }
        var categoryId = $('#faq_category').val();
        var featured = $('#faq_featured').is(':checked') ? 1 : 0;
        
        // Collect all questions and answers
        var questions = [];
        var hasErrors = false;
        
        $modal.find('.faq-question-item').each(function(index) {
            var $item = $(this);
            var question = $item.find('input[name*="[question]"]').val();
            var editorId = 'faq_answer_' + index;
            
            // Get answer from TinyMCE if available, otherwise from textarea
            var answer = '';
            if (typeof wp !== 'undefined' && wp.editor && wp.editor.getContent) {
                var editorContent = wp.editor.getContent(editorId);
                if (editorContent) {
                    answer = editorContent;
                }
            }
            
            // Fallback to textarea value if TinyMCE content is empty
            if (!answer) {
                answer = $item.find('textarea[name*="[answer]"]').val();
            }
            
            
            // Validate individual question
            if (!question || question.trim() === '') {
                showModalNotice(sprintf(__('Fill in question %d.', 'dotes-faq-generator'), index + 1), 'error', $modal);
                $item.find('input[name*="[question]"]').focus();
                hasErrors = true;
                return false;
            }
            
            if (question.trim().length < 5) {
                showModalNotice(sprintf(__('Question %d must be at least 5 characters long.', 'dotes-faq-generator'), index + 1), 'error', $modal);
                $item.find('input[name*="[question]"]').focus();
                hasErrors = true;
                return false;
            }
            
            if (!answer || answer.trim() === '') {
                showModalNotice(sprintf(__('Fill in answer %d.', 'dotes-faq-generator'), index + 1), 'error', $modal);
                var $answerField = $item.find('textarea[name*="[answer]"]');
                if ($answerField.length && $answerField.is(':visible')) {
                    try {
                        $answerField.focus();
                    } catch (e) {

                    }
                }
                hasErrors = true;
                return false;
            }
            
            if (answer.trim().length < 10) {
                showModalNotice(sprintf(__('Answer %d must be at least 10 characters long.', 'dotes-faq-generator'), index + 1), 'error', $modal);
                var $answerField = $item.find('textarea[name*="[answer]"]');
                if ($answerField.length && $answerField.is(':visible')) {
                    try {
                        $answerField.focus();
                    } catch (e) {

                    }
                }
                hasErrors = true;
                return false;
            }
            
            questions.push({
                question: question.trim(),
                answer: answer.trim()
            });
        });
        
        // Check for global validation errors
        if (hasErrors) {
            return;
        }
        
        if (!categoryId) {
            showModalNotice(__('Choose a category for the FAQ.', 'dotes-faq-generator'), 'error', $modal);
            $('#faq_category').focus();
            return;
        }
        
        if (questions.length === 0) {
            showModalNotice(__('Add at least one question.', 'dotes-faq-generator'), 'error', $modal);
            return;
        }
        





        
        // Edit mode (group ID set) updates the group; otherwise a new group is created.
        var groupId = parseInt($('#faq_id').val(), 10) || 0;
        var data = {
            nonce: dotesFaqAdmin.nonce,
            category_id: categoryId,
            featured: featured,
            faq_title: $('#faq_title').val() || ''
        };
        
        if (groupId) {
            data.action = 'dotes_faq_save_multiple_items';
            data.group_id = groupId;
            data.questions = questions;
            // Question IDs in the same order as the questions (0 = new question)
            data.existing_faq_ids = $modal.find('.faq-question-item').map(function() {
                return parseInt($(this).attr('data-faq-id'), 10) || 0;
            }).get();
        } else {
            data.action = 'dotes_faq_save_item';
            data.global_faq_questions = questions;
        }
        
        // Per-FAQ fields (display mode)
        $modal.find('.customization-input').each(function() {
            var $input = $(this);
            var name = $input.attr('name');
            
            if ($input.is(':radio, :checkbox') && !$input.is(':checked')) {
                return;
            }
            
            if (name && $input.val()) {
                data[name] = $input.val();
            }
        });
        
        /**
         * jQuery event "dotesFaq:collectData" (data, $modal): extensions add their
         * fields to the request object before the FAQ is saved.
         */
        $(document).trigger('dotesFaq:collectData', [data, $modal]);
        
        // Send AJAX
        $.ajax({
            url: dotesFaqAdmin.ajax_url,
            type: 'POST',
            data: data,
            beforeSend: function() {
                $modal.data('saving', true);
                $('.save-faq').prop('disabled', true).text(__('Saving…', 'dotes-faq-generator'));
            },
            success: function(response) {

                
                if (response && response.success) {
                    var message = response.data && response.data.message ? response.data.message : __('FAQ saved.', 'dotes-faq-generator');
                    showModalNotice(message, 'success', $modal);
                    
                    // Close modal after a short delay to show success message
                    setTimeout(function() {
                        // Remove all TinyMCE editors before closing
                        if (typeof wp !== 'undefined' && wp.editor) {
                            $modal.find('.faq-question-item').each(function(index) {
                                var editorId = 'faq_answer_' + index;
                                wp.editor.remove(editorId);
                            });
                        }
                        
                        $('#faq-editor-modal').hide();
                        
                        // Reload DataTable if it exists
                        if (window.faqDataTable) {
                            window.faqDataTable.ajax.reload(null, false);
                        }
                    }, 1500);
                } else {
                    showModalNotice(sprintf(__('Error: %s', 'dotes-faq-generator'), response.data || __('unknown error', 'dotes-faq-generator')), 'error', $modal);
                }
            },
            error: function(xhr, status, error) {


                showModalNotice(sprintf(__('Connection error: %s', 'dotes-faq-generator'), error), 'error', $modal);
            },
            complete: function() {
                $modal.data('saving', false);
                $('.save-faq').prop('disabled', false).text(__('Save FAQ', 'dotes-faq-generator'));
            }
        });
    }
    
    /**
     * Load categories for select
     */
    function loadCategoriesForSelect(callback) {
        if (typeof dotesFaqAdmin === 'undefined') return;
        
        $.ajax({
            url: dotesFaqAdmin.ajax_url,
            type: 'POST',
            data: {
                action: 'dotes_faq_get_categories',
                nonce: dotesFaqAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    var select = $('#faq_category');
                    select.empty().append($('<option value="">').text(__('Select a category', 'dotes-faq-generator')));
                    
                    response.data.forEach(function(category) {
                        select.append($('<option>').val(category.id).text(category.name));
                    });
                    
                    // Execute callback if provided
                    if (typeof callback === 'function') {
                        callback();
                    }
                }
            }
        });
    }
    
    
    /**
     * Show notice inside modal
     */
    function showModalNotice(message, type, $modal) {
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
        
        // Find modal body and prepend notice
        var $modalBody = $modal.find('.dotes-modal-body, .modal-body').first();
        if ($modalBody.length === 0) {
            $modalBody = $modal.find('.dotes-modal-content, .modal-content').first();
        }
        
        if ($modalBody.length > 0) {
            $modalBody.prepend(noticeHtml);
        }
        
        // Auto dismiss after 5 seconds
        setTimeout(function() {
            $modal.find('.modal-notice').fadeOut(300, function() {
                $(this).remove();
            });
        }, 5000);
        
        // Manual dismiss
        $modal.off('click.modalNotice').on('click.modalNotice', '.modal-notice-close', function() {
            $(this).closest('.modal-notice').fadeOut(300, function() {
                $(this).remove();
            });
        });
    }
    
    /**
     * Add new question
     */
    function addNewQuestion() {

        
        var $modal = $('#faq-editor-modal');
        var $container = $modal.find('#faq-questions-container');
        
        // Check maximum questions limit
        if ($container.find('.faq-question-item').length >= 10) {
            showModalNotice(__('Each FAQ allows up to 10 questions.', 'dotes-faq-generator'), 'error', $modal);
            return;
        }
        
        var index = $container.find('.faq-question-item').length;
        var editorId = 'faq_answer_' + index;
        


        
        // Only show remove button if it's not the first question
        var removeButtonHtml = index > 0 ? 
            '<button type="button" class="remove-question button button-secondary" data-index="' + index + '">' +
                '<i class="fas fa-trash"></i> ' + escapeHtml(__('Remove', 'dotes-faq-generator')) +
            '</button>' : '';
        
        var newQuestionHtml = '<div class="faq-question-item" data-index="' + index + '">' +
            '<div class="faq-question-header">' +
                '<h4>' + escapeHtml(sprintf(__('Question %d', 'dotes-faq-generator'), index + 1)) + '</h4>' +
                removeButtonHtml +
            '</div>' +
            '<div class="faq-question-fields">' +
                '<label for="faq_question_' + index + '" class="question-label">' + escapeHtml(__('Question:', 'dotes-faq-generator')) + '</label>' +
                '<input type="text" name="faq_questions[' + index + '][question]" id="faq_question_' + index + '" ' +
                    'class="faq-question-input" placeholder="' + escapeHtml(__('Type the question...', 'dotes-faq-generator')) + '" required>' +
                '<label for="' + editorId + '" class="answer-label">' + escapeHtml(__('Answer:', 'dotes-faq-generator')) + '</label>' +
                '<textarea name="faq_questions[' + index + '][answer]" id="' + editorId + '" ' +
                    'class="faq-answer-textarea" rows="5" placeholder="' + escapeHtml(__('Type the answer...', 'dotes-faq-generator')) + '" required></textarea>' +
            '</div>' +
        '</div>';
        
        // Add the new question to the container
        $container.append(newQuestionHtml);
        
        // Initialize TinyMCE for the new answer field
        setTimeout(function() {
            if (typeof wp !== 'undefined' && wp.editor) {
                wp.editor.initialize(editorId, {
                    tinymce: {
                        wpautop: true,
                        plugins: 'lists,media,paste,tabfocus,wordpress,wpautoresize,wpeditimage,wpgallery,wplink,wpdialogs,wpview',
                        toolbar1: 'bold,italic,underline,strikethrough,|,bullist,numlist,blockquote,|,alignleft,aligncenter,alignright,|,link,unlink,|,wp_adv',
                        toolbar2: 'formatselect,underline,alignjustify,forecolor,|,pastetext,removeformat,charmap,|,outdent,indent,|,undo,redo,wp_help',
                        setup: function(editor) {
                            editor.on('change', function() {
                                editor.save();
                            });
                        }
                    },
                    quicktags: {
                        buttons: 'strong,em,link,block,del,ins,img,ul,ol,li,code,more,close'
                    },
                    mediaButtons: false
                });
                

            }
        }, 500);
        
        // Clear any error notices when adding new question
        $modal.find('.modal-notice-error').fadeOut(300, function() {
            $(this).remove();
        });
        
        // Focus on the new question field
        setTimeout(function() {
            $('#faq_question_' + index).focus();
        }, 100);
        

    }
    
    /**
     * Remove question
     */
    function removeQuestion($button) {
        var index = $button.data('index');
        var editorId = 'faq_answer_' + index;
        


        
        // Remove TinyMCE editor instance if it exists
        if (typeof wp !== 'undefined' && wp.editor) {
            wp.editor.remove(editorId);

        }
        
        // Remove the question item
        $button.closest('.faq-question-item').fadeOut(300, function() {
            $(this).remove();
            
            // Reindex remaining questions
            reindexQuestions();
        });
        

    }
    
    /**
     * Reindex questions after removal
     */
    function reindexQuestions() {

        
        var $container = $('#faq-editor-modal #faq-questions-container');
        
        $container.find('.faq-question-item').each(function(newIndex) {
            var $item = $(this);
            var oldIndex = $item.data('index');
            var oldEditorId = 'faq_answer_' + oldIndex;
            var newEditorId = 'faq_answer_' + newIndex;
            

            
            // Update data-index
            $item.attr('data-index', newIndex).data('index', newIndex);
            
            // Update header text
            $item.find('.faq-question-header h4').text(sprintf(__('Question %d', 'dotes-faq-generator'), newIndex + 1));
            
            // Update remove button data-index and visibility
            var $removeButton = $item.find('.remove-question');
            if (newIndex === 0) {
                // First question should not have remove button
                $removeButton.hide();
            } else {
                // Other questions should have remove button
                $removeButton.show().attr('data-index', newIndex).data('index', newIndex);
            }
            
            // Update form field names and IDs
            $item.find('input[name*="faq_questions"]').attr('name', 'faq_questions[' + newIndex + '][question]');
            $item.find('input[name*="faq_questions"]').attr('id', 'faq_question_' + newIndex);
            $item.find('textarea[name*="faq_questions"]').attr('name', 'faq_questions[' + newIndex + '][answer]');
            $item.find('textarea[name*="faq_questions"]').attr('id', newEditorId);
            
            // Update labels
            $item.find('label').eq(0).attr('for', 'faq_question_' + newIndex);
            $item.find('label').eq(1).attr('for', newEditorId);
            
            // If editor ID changed, we need to reinitialize TinyMCE
            if (oldEditorId !== newEditorId && typeof wp !== 'undefined' && wp.editor) {
                // Get current content before removing
                var content = '';
                if (wp.editor.getContent && wp.editor.getContent(oldEditorId)) {
                    content = wp.editor.getContent(oldEditorId);
                } else {
                    content = $item.find('textarea').val();
                }
                
                // Remove old editor
                wp.editor.remove(oldEditorId);
                
                // Set content in textarea
                $item.find('textarea').val(content);
                
                // Initialize new editor
                setTimeout(function() {
                    wp.editor.initialize(newEditorId, {
                        tinymce: {
                            wpautop: true,
                            plugins: 'lists,media,paste,tabfocus,wordpress,wpautoresize,wpeditimage,wpgallery,wplink,wpdialogs,wpview',
                            toolbar1: 'bold,italic,underline,strikethrough,|,bullist,numlist,blockquote,|,alignleft,aligncenter,alignright,|,link,unlink,|,wp_adv',
                            toolbar2: 'formatselect,underline,alignjustify,forecolor,|,pastetext,removeformat,charmap,|,outdent,indent,|,undo,redo,wp_help',
                            setup: function(editor) {
                                editor.on('change', function() {
                                    editor.save();
                                });
                            }
                        },
                        quicktags: {
                            buttons: 'strong,em,link,block,del,ins,img,ul,ol,li,code,more,close'
                        },
                        mediaButtons: false
                    });
                    

                }, 300);
            }
        });
        

    }
    
    
    
    
    
    
    
    
    
    
    
    
    
    
    
    
    
    
    
    
    /**
     * Global functions for isolated preview - COMPLETELY outside any form context
     */
    
    
    
    
    
    /**
     * Escape HTML
     */
    function escapeHtml(text) {
        var map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
    }
    
    
    
    
    
    
    
    
    /**
     * Taxonomy FAQ Selection Counter
     */
    $(document).ready(function() {
        // Update FAQ selection counter dynamically (for taxonomies and posts)
        $(document).on('change', 'input[name="dotes_faq_selected[]"]', function() {
            var $container = $(this).closest('.dotes-faq-taxonomy-container, .dotes-faq-metabox');
            var inputId = $(this).attr('id');
            var $counter;
            
            // Determine if it's taxonomy or post metabox
            if (inputId.includes('post_faq_')) {
                // Post metabox - extract post ID
                var postId = inputId.split('_').pop();
                $counter = $('#selected-count-post-' + postId);
            } else {
                // Taxonomy - extract term ID
                var termId = inputId.split('_').pop();
                $counter = $('#selected-count-' + termId);
            }
            
            if ($counter.length) {
                var checkedCount = $container.find('input[name="dotes_faq_selected[]"]:checked').length;
                $counter.text(checkedCount);
                
                // Add visual feedback
                $counter.parent().removeClass('highlight-update');
                setTimeout(function() {
                    $counter.parent().addClass('highlight-update');
                }, 10);
                
                setTimeout(function() {
                    $counter.parent().removeClass('highlight-update');
                }, 1000);
            }
        });
    });

})(jQuery);