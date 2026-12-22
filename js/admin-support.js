/**
 * Admin: support tab (moved from an inline script).
 */
jQuery(document).ready(function($) {
    var __ = wp.i18n.__;
    var sprintf = wp.i18n.sprintf;

    function esc(text) {
        return $('<div>').text(text == null ? '' : String(text)).html();
    }

    function notice(type, html) {
        return '<div class="notice notice-' + type + ' inline"><p>' + html + '</p></div>';
    }
    // Função para trocar sub-tabs (padrão Dotes)
    $('.dotes-subtabs-nav a').on('click', function(e) {
        e.preventDefault();

        var targetTab = $(this).attr('href');

        // Remove classe active de todas as sub-tabs e conteúdos
        $('.dotes-subtabs-nav a').removeClass('active');
        $('.subtab-content').removeClass('active');

        // Adiciona classe active na sub-tab clicada e seu conteúdo
        $(this).addClass('active');
        $(targetTab).addClass('active');

        // Salvar a sub-tab ativa no localStorage
        localStorage.setItem('faq_suporte_active_subtab', targetTab);
    });

    // Restaurar a sub-tab ativa do localStorage
    var activeTab = localStorage.getItem('faq_suporte_active_subtab');
    if (activeTab && $(activeTab).length) {
        $('.dotes-subtabs-nav a').removeClass('active');
        $('.subtab-content').removeClass('active');
        $('.dotes-subtabs-nav a[href="' + activeTab + '"]').addClass('active');
        $(activeTab).addClass('active');
    }

    // Buttons that open another sub-tab (Ajuda -> FAQ).
    $(document).on('click', '.dotes-faq-open-subtab', function(e) {
        e.preventDefault();
        $('.dotes-subtabs-nav a[href="' + $(this).attr('href') + '"]').trigger('click');
    });

    // FAQ accordion
    $('.faq-question').on('click', function() {
        $(this).closest('.faq-item').toggleClass('active');
    });

    // System information as text (copy and download).
    function systemInfoText() {
        var systemInfo = 'DOTES FAQ GENERATOR\n\n';
        $('#subtab-sistema .form-table tr').each(function() {
            var label = $(this).find('th').text();
            var value = $(this).find('td code').text();
            if (label && value) {
                systemInfo += label + ': ' + value + '\n';
            }
        });
        return systemInfo;
    }

    $('#download-relatorio').on('click', function() {
        var blob = new Blob([systemInfoText()], { type: 'text/plain;charset=utf-8' });
        var link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = 'dotes-faq-generator-sistema.txt';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        setTimeout(function() { URL.revokeObjectURL(link.href); }, 1000);
    });

    // Botão copiar informações do sistema
    $('#copiar-info-sistema').on('click', function() {
        var systemInfo = systemInfoText();

        navigator.clipboard.writeText(systemInfo).then(function() {
            alert(__('Informações copiadas.', 'dotes-faq-generator'));
        }).catch(function() {
            var textArea = document.createElement('textarea');
            textArea.value = systemInfo;
            document.body.appendChild(textArea);
            textArea.select();
            document.execCommand('copy');
            document.body.removeChild(textArea);
            alert(__('Informações copiadas.', 'dotes-faq-generator'));
        });
    });

    // Backup/Import functionality

    // Enable/disable import button based on file selection
    $('#import_file').on('change', function() {
        $('#import-data-btn').prop('disabled', !this.files.length);
    });

    // Export data functionality
    $('#export-data-btn').on('click', function() {
        var $btn = $(this);
        var $progress = $('#export-progress');

        $btn.prop('disabled', true);
        $progress.show();

        var data = {
            action: 'dotes_faq_export_data',
            nonce: dotesFaqAdmin.nonce,
            include_faqs: $('#export_faqs').prop('checked'),
            include_categories: $('#export_categories').prop('checked'),
            include_settings: $('#export_settings').prop('checked'),
            // Sections of extensions: <input type="checkbox" class="dotes-faq-export-option" value="section">.
            include_extra: $('.dotes-faq-export-option:checked').map(function() { return this.value; }).get()
        };

        $.post(ajaxurl, data)
            .done(function(response) {
                if (response.success) {
                    // Trigger download
                    var link = document.createElement('a');
                    link.href = response.data.download_url;
                    link.download = response.data.filename;
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);

                    // Show success message
                    $progress.html(notice('success', '<strong>' + esc(__('Backup criado.', 'dotes-faq-generator')) + '</strong><br>' +
                        esc(sprintf(__('Arquivo: %1$s (%2$s)', 'dotes-faq-generator'), response.data.filename, response.data.file_size)) + '<br>' +
                        esc(sprintf(__('Itens: %d', 'dotes-faq-generator'), response.data.total_items))));

                    setTimeout(function() {
                        $progress.hide();
                    }, 5000);
                } else {
                    $progress.html(notice('error', esc(sprintf(__('Erro: %s', 'dotes-faq-generator'), response.data))));
                }
            })
            .fail(function(xhr, status, error) {
                $progress.html(notice('error', esc(sprintf(__('Falha na comunicação com o servidor (%s).', 'dotes-faq-generator'), status))));
            })
            .always(function() {
                $btn.prop('disabled', false);
            });
    });

    // Import data functionality
    $('#import-data-btn').on('click', function() {
        var $btn = $(this);
        var $progress = $('#import-progress');
        var $status = $('#import-status');
        var file = $('#import_file')[0].files[0];
        var mode = $('input[name="import_mode"]:checked').val();

        if (!file) {
            alert(__('Selecione um arquivo para importar.', 'dotes-faq-generator'));
            return;
        }

        // Confirmation for replace mode
        if (mode === 'replace') {
            if (!confirm(__('O modo "Substituir" apaga as FAQs e categorias atuais e importa as do arquivo. Isso não pode ser desfeito. Continuar?', 'dotes-faq-generator'))) {
                return;
            }
        }

        $btn.prop('disabled', true);
        $progress.show();
        $status.html('');

        var formData = new FormData();
        formData.append('action', 'dotes_faq_import_data');
        formData.append('nonce', dotesFaqAdmin.nonce);
        formData.append('import_file', file);
        formData.append('import_mode', mode);

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    var imported = response.data.imported;
                    var summary = '<div class="notice notice-success inline">' +
                        '<p><strong>' + esc(__('Importação concluída.', 'dotes-faq-generator')) + '</strong></p>' +
                        '<ul>' +
                        '<li>' + esc(sprintf(__('Categorias: %d', 'dotes-faq-generator'), imported.categories)) + '</li>' +
                        '<li>' + esc(sprintf(__('FAQs: %d', 'dotes-faq-generator'), imported.groups)) + '</li>' +
                        '<li>' + esc(sprintf(__('Perguntas: %d', 'dotes-faq-generator'), imported.items)) + '</li>' +
                        '<li>' + esc(imported.settings ? __('Configurações: importadas', 'dotes-faq-generator') : __('Configurações: não incluídas', 'dotes-faq-generator')) + '</li>' +
                        '</ul>' +
                        '<p><em>' + esc(__('Recarregue a página para ver os dados importados.', 'dotes-faq-generator')) + '</em></p>' +
                        '</div>';
                    $status.html(summary);

                    // Reset form
                    $('#import_file').val('');
                    $btn.prop('disabled', true);
                } else {
                    $status.html(notice('error', esc(sprintf(__('Erro: %s', 'dotes-faq-generator'), response.data))));
                }
            },
            error: function() {
                $status.html(notice('error', esc(__('Falha na comunicação com o servidor.', 'dotes-faq-generator'))));
            },
            complete: function() {
                $btn.prop('disabled', false);
                $progress.hide();
            }
        });
    });
});
