/**
 * Post editor: tabs of the FAQ modal (extensions add tabs with the dotes_faq_modal_tabs action).
 */
jQuery(document).ready(function($) {
    $(document).on('click', '.global-modal-tabs .nav-tab', function(e) {
        e.preventDefault();
        var target = $(this).attr('href');

        // Update tab styles
        $('.global-modal-tabs .nav-tab').removeClass('nav-tab-active');
        $(this).addClass('nav-tab-active');

        // Show/hide content
        $('.global-tab-content').hide();
        $(target).show();

        /**
         * jQuery event "dotesFaq:modalTab" (target): a tab of the editor modal was opened.
         */
        $(document).trigger('dotesFaq:modalTab', [target]);
    });
});
