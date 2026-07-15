/**
 * Livret de suivi MEM — application JavaScript (jQuery).
 *
 * Repeatable rows (S4 — company activities): add/remove <tr> clones,
 * substituting __INDEX__ in the template's name="" attributes with an
 * incrementing counter so every submitted row index is unique regardless of
 * adds/removes in between (see views/livret/sections/s4.php).
 *
 * Header user menu: click-toggle dropdown (name/role/logout), closes on
 * outside click or Escape.
 */
(function ($) {
    'use strict';

    $(function () {
        $(document).on('click', '.js-add-activity', function () {
            var $form = $(this).closest('.js-activity-form');
            var index = parseInt($form.attr('data-next-index'), 10) || 0;
            var html  = $form.find('.js-activity-template').html().split('__INDEX__').join(index);

            $form.find('.js-activity-rows').append(html);
            $form.attr('data-next-index', index + 1);
        });

        $(document).on('click', '.js-remove-activity', function () {
            $(this).closest('tr').remove();
        });

        $(document).on('click', '.user-menu-trigger', function (e) {
            e.stopImmediatePropagation();
            var $panel = $(this).siblings('.user-menu-panel');
            var open = $panel.is(':hidden');
            $('.user-menu-panel').addClass('hidden');
            $('.user-menu-trigger').attr('aria-expanded', 'false');
            if (open) {
                $panel.removeClass('hidden');
                $(this).attr('aria-expanded', 'true');
            }
        });

        $(document).on('click', function () {
            $('.user-menu-panel').addClass('hidden');
            $('.user-menu-trigger').attr('aria-expanded', 'false');
        });

        $(document).on('keydown', function (e) {
            if (e.key === 'Escape') {
                $('.user-menu-panel').addClass('hidden');
                $('.user-menu-trigger').attr('aria-expanded', 'false');
            }
        });
    });
})(window.jQuery);
