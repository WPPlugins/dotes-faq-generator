/**
 * Dotes FAQ Generator - "FAQ Generator" panel in the post editor sidebar.
 * The button opens the FAQ modal printed in the admin footer (editor-modal.php).
 */
(function (wp) {
    'use strict';

    if (!wp || !wp.plugins || !wp.element || !wp.components) {
        return;
    }

    var el = wp.element.createElement;
    var __ = wp.i18n.__;
    var Panel = (wp.editor && wp.editor.PluginDocumentSettingPanel) || (wp.editPost && wp.editPost.PluginDocumentSettingPanel);

    if (!Panel) {
        return;
    }

    function FaqPanel() {
        return el(Panel, { name: 'dotes-faq-panel', title: __('FAQ Generator', 'dotes-faq-generator'), className: 'dotes-faq-panel' },
            el('p', null, __('Create a FAQ or insert an existing one into this content.', 'dotes-faq-generator')),
            el(wp.components.Button, {
                variant: 'primary',
                icon: 'editor-help',
                onClick: function () {
                    if (typeof window.dotesFaqOpenModal === 'function') {
                        window.dotesFaqOpenModal();
                    }
                }
            }, __('Insert FAQ', 'dotes-faq-generator'))
        );
    }

    wp.plugins.registerPlugin('dotes-faq-inserter', { render: FaqPanel });
})(window.wp);
