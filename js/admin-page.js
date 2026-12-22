/**
 * Dotes FAQ Generator - settings page: tab navigation (with the matching submenu item),
 * links between tabs and colour pickers.
 *
 * The only tab controller of the page. Switching fades the current tab out and the new one
 * in, and triggers the jQuery event "dotesFaq:tabShown" (target selector) so the tabs load
 * their data when first shown (FAQ list, categories, analytics...).
 */
jQuery(function ($) {
    'use strict';

    var $nav = $('.dotes-tabs-nav');
    if (!$nav.length) {
        return;
    }

    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var leaveTimer = null;

    function highlightSubmenu(target) {
        $('#adminmenu .wp-submenu li').removeClass('current');
        $('#adminmenu .wp-submenu a[href$="dotes-faq-generator' + target + '"]').parent().addClass('current');
    }

    function show(target) {
        var $target = $(target);
        $target.removeClass('is-leaving').addClass('active').show();
        $(document).trigger('dotesFaq:tabShown', [target]);
    }

    function activate(target, push) {
        var $link = $nav.find('a[href="' + target + '"]');
        if (!$link.length) {
            return;
        }
        var $current = $('.tab-content.active').not(target);

        $nav.find('a').removeClass('active');
        $link.addClass('active');
        highlightSubmenu(target);

        if (push && history.pushState) {
            history.pushState(null, '', target);
        }

        window.clearTimeout(leaveTimer);
        $('.tab-content').not($current).not(target).removeClass('active is-leaving').hide();

        if (!$current.length || reduceMotion) {
            $current.removeClass('active is-leaving').hide();
            show(target);
            return;
        }
        $current.addClass('is-leaving');
        leaveTimer = window.setTimeout(function () {
            $current.removeClass('active is-leaving').hide();
            show(target);
        }, 120);
    }

    $nav.on('click', 'a', function (e) {
        e.preventDefault();
        var target = $(this).attr('href');
        if (!$(this).hasClass('active') || !$(target).hasClass('active')) {
            activate(target, true);
        }
    });

    // Submenu items "dotes-faq-generator#tab-x" while already on the page.
    $(document).on('click', '#adminmenu .wp-submenu a[href*="dotes-faq-generator#tab-"]', function (e) {
        var target = '#' + $(this).attr('href').split('#')[1];
        if ($(target).length) {
            e.preventDefault();
            activate(target, true);
        }
    });

    // Links inside the tabs that open another tab, optionally scrolling to a section.
    $(document).on('click', 'a.dotes-tab-link', function (e) {
        var target = $(this).attr('href');
        if (!$(target).length) {
            return;
        }
        e.preventDefault();
        activate(target, true);
        var $section = $($(this).data('scroll-to') || []);
        if ($section.length) {
            window.setTimeout(function () {
                $('html, body').animate({ scrollTop: $section.offset().top - 50 }, 300);
            }, reduceMotion ? 0 : 140);
        }
    });

    $(window).on('popstate hashchange', function () {
        var hash = window.location.hash;
        if (hash && $(hash).length && $nav.find('a[href="' + hash + '"]').length) {
            activate(hash, false);
        }
    });

    // After saving, options.php sends the user back to the referer: keep the tab of the form.
    $(document).on('submit', '.tab-content form', function () {
        var $referer = $(this).find('input[name="_wp_http_referer"]');
        var tab = $(this).closest('.tab-content').attr('id');
        if ($referer.length && tab) {
            $referer.val($referer.val().split('#')[0] + '#' + tab);
        }
    });

    var initial = window.location.hash;
    if (!initial || !$nav.find('a[href="' + initial + '"]').length) {
        initial = $nav.find('a').first().attr('href');
    }
    $('.tab-content').removeClass('active').hide();
    activate(initial, false);

    if ($.fn.wpColorPicker) {
        $('.color-picker').wpColorPicker();
    }
});
