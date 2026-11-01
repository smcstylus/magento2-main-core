/**
 * SMCstylus_MainCore – Admin Autocomplete.
 *
 * Attaches a remote-search dropdown to a text input:
 *
 *   autocomplete(input, {
 *       url:      'search endpoint, called with GET {q, isAjax: true, ...params}',
 *       minChars: 2,     // below this the list closes and nothing is sent
 *       delay:    250,   // debounce, ms
 *       params:   {},    // extra query parameters
 *       render:   function (row) { return 'text shown for the row'; },
 *       onPick:   function (row) { ... }
 *   }) -> {close(), destroy()}
 *
 * The endpoint answers a JSON array of rows (at most 15 are shown).
 * Row text is always set as text, never as HTML. Responses that
 * arrive after a newer request was sent are ignored. Keys: Up/Down
 * move, Enter picks, Esc closes; a click picks. The input gets the
 * ARIA combobox attributes. Pass the plain DOM element, so it works
 * from a Knockout binding as well.
 *
 * Styles: the consuming layout must add
 *   <css src="SMCstylus_MainCore::css/autocomplete.css"/>
 * and the input's parent should be positioned (the list is
 * absolutely placed under the input).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */
define(['jquery', 'mage/translate'], function ($, $t) {
    'use strict';

    var MAX_ROWS = 15,
        seq = 0;

    return function (input, options) {
        var o = $.extend({minChars: 2, delay: 250, params: {}}, options),
            $input = $(input),
            id = 'smc-ac-' + (++seq),
            $list = $('<ul class="smc-ac" role="listbox" hidden>').attr('id', id).insertAfter($input),
            rows = [],
            active = -1,
            timer = null,
            request = 0;

        $input.attr({
            role: 'combobox',
            autocomplete: 'off',
            'aria-autocomplete': 'list',
            'aria-expanded': 'false',
            'aria-controls': id
        });

        function close() {
            clearTimeout(timer);
            request++; // a response still in flight is now stale
            $list.prop('hidden', true).empty();
            rows = [];
            active = -1;
            $input.attr('aria-expanded', 'false').removeAttr('aria-activedescendant');
        }

        function highlight(i) {
            var $items = $list.children('.smc-ac__option');

            if (!$items.length) {
                return;
            }
            active = (i + $items.length) % $items.length;
            $items.removeClass('is-active').attr('aria-selected', 'false');
            $items.eq(active).addClass('is-active').attr('aria-selected', 'true');
            $input.attr('aria-activedescendant', $items.eq(active).attr('id'));
        }

        function pick(i) {
            var row = rows[i];

            close();
            if (row !== undefined) {
                o.onPick(row);
            }
        }

        function show(list) {
            $list.empty();
            rows = (Array.isArray(list) ? list : []).slice(0, MAX_ROWS);
            active = -1;
            $input.removeAttr('aria-activedescendant');
            if (!rows.length) {
                $('<li class="smc-ac__none" role="presentation">').text($t('No matches')).appendTo($list);
            }
            rows.forEach(function (row, i) {
                $('<li class="smc-ac__option" role="option" aria-selected="false">')
                    .attr('id', id + '-' + i)
                    .text(String(o.render(row)))
                    .on('mousedown', function (e) {
                        e.preventDefault(); // keep focus, so blur does not close before the pick
                        pick(i);
                    })
                    .appendTo($list);
            });
            $list.prop('hidden', false);
            $input.attr('aria-expanded', 'true');
        }

        // a mousedown on the list itself (scrollbar) must not blur the input
        $list.on('mousedown', function (e) {
            e.preventDefault();
        });

        function search() {
            var q = $input.val().trim(),
                mine;

            clearTimeout(timer);
            mine = ++request; // every keystroke makes earlier responses stale
            if (q.length < o.minChars) {
                close();

                return;
            }
            timer = setTimeout(function () {
                $.getJSON(o.url, $.extend({q: q, isAjax: true}, o.params)).done(function (list) {
                    if (mine === request) {
                        show(list);
                    }
                }).fail(function () {
                    if (mine === request) {
                        close();
                    }
                });
            }, o.delay);
        }

        $input.on('input.smcAc', search)
            .on('blur.smcAc', close)
            .on('keydown.smcAc', function (e) {
                var open = !$list.prop('hidden');

                if (e.key === 'ArrowDown' && open) {
                    e.preventDefault();
                    highlight(active + 1);
                } else if (e.key === 'ArrowUp' && open) {
                    e.preventDefault();
                    highlight(active < 0 ? -1 : active - 1);
                } else if (e.key === 'Enter' && !(e.originalEvent && e.originalEvent.isComposing)) {
                    e.preventDefault(); // never submit the surrounding form from the search box
                    if (open && active >= 0) {
                        pick(active);
                    }
                } else if (e.key === 'Escape' && open) {
                    e.preventDefault();
                    close();
                }
            });

        return {
            close: close,
            destroy: function () {
                clearTimeout(timer);
                request++;
                $input.off('.smcAc').removeAttr('role aria-autocomplete aria-expanded aria-controls aria-activedescendant');
                $list.remove();
            }
        };
    };
});
