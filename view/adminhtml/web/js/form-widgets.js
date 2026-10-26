/**
 * SMCstylus_MainCore – Admin Form Widgets.
 *
 * Generic admin-form building blocks shared by any SMCstylus
 * module's edit form:
 *
 *  0. Collapsible fieldsets. Magento renders per-scope fieldsets
 *     with Bootstrap's `collapse` class and `data-bs-toggle`, but
 *     the admin theme ships no Bootstrap, so the markup does
 *     nothing and every scope stays expanded. This wires real
 *     toggling.
 *
 *  1. An "Insert attribute" bar above a content editor, which
 *     drops a directive at the cursor so per-record values can be
 *     written without knowing codes. Works both with TinyMCE
 *     active and on the plain textarea. Only built when the host
 *     module supplies at least one item to insert.
 *
 *  2. The icon picker controls above an `#icon_class` field: open
 *     the icon browser, clear the icon, and preview whatever class
 *     is currently set.
 *
 *  3. The searchable icon browser modal listing every class from
 *     every configured icon font library, filtered by library and
 *     drawn a page at a time ("Show more"). Any other field can use
 *     it: `widgets.iconBrowser(config, onPick)` returns the open()
 *     function (null without libraries); onPick gets the class.
 *     A library is {label, css, classes: [{name, full}]} or, compact,
 *     {label, css, scope, glyphs: [name]} (full = scope + ' ' + name).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

define(['jquery'], function ($) {
    'use strict';

    /**
     * Insert text into a textarea at the caret, or into its TinyMCE
     * instance when the editor is active for that element.
     */
    function insertIntoEditor(textareaId, text) {
        var editor = (typeof window.tinymce !== 'undefined') ? window.tinymce.get(textareaId) : null;

        if (editor && !editor.isHidden()) {
            editor.execCommand('mceInsertContent', false, text);
            return;
        }

        var el = document.getElementById(textareaId);
        if (!el) {
            return;
        }
        var start = el.selectionStart || 0,
            end = el.selectionEnd || 0;
        el.value = el.value.substring(0, start) + text + el.value.substring(end);
        el.selectionStart = el.selectionEnd = start + text.length;
        el.focus();
    }

    /**
     * Build the "Insert attribute" bar for one content field.
     */
    function buildInserter(textareaId, config) {
        var $bar = $('<div class="smc-inserter"/>'),
            $select = $('<select class="admin__control-select"/>'),
            $button = $('<button type="button" class="action-default smc-insert-btn"/>').text(config.insertLabel);

        $select.append($('<option/>').val('').text(config.selectLabel));
        config.attributes.forEach(function (attr) {
            $select.append($('<option/>').val(attr.value).text(attr.label));
        });

        $button.on('click', function () {
            var code = $select.val();
            if (!code) {
                return;
            }
            insertIntoEditor(textareaId, config.directive.replace('%code%', code));
        });

        $bar.append($('<span class="smc-inserter-label"/>').text(config.barLabel))
            .append($select)
            .append($button);

        return $bar;
    }

    /**
     * Make one fieldset wrapper collapsible for real.
     */
    function wireCollapse($wrapper, startOpen) {
        var $title = $wrapper.find('.fieldset-wrapper-title').first(),
            $content = $wrapper.find('.fieldset-wrapper-content').first();

        if (!$title.length || !$content.length) {
            return;
        }

        $wrapper.addClass('smc-collapsible');
        $title.css('cursor', 'pointer').attr('title', $title.attr('title') || '');

        function setState(open) {
            $content.toggle(open);
            $wrapper.toggleClass('smc-open', open);
        }

        setState(startOpen);

        $title.on('click', function (event) {
            // Let buttons/links inside the title behave normally.
            if ($(event.target).closest('a, button, input').length) {
                return;
            }
            setState(!$wrapper.hasClass('smc-open'));
        });
    }

    /**
     * Controls above the icon class field: open the icon browser, clear the
     * icon, and preview whatever class is currently set.
     */
    function buildIconPicker(config) {
        var $input = $('#icon_class');

        if (!$input.length) {
            return;
        }

        var $bar = $('<div class="smc-icon-picker"/>'),
            $preview = $('<span class="smc-icon-preview"/>');

        function select(value) {
            $input.val(value);
            $preview.empty().toggle(value !== '');
            if (value) {
                $preview.append($('<i/>').addClass(value));
            }
        }

        $bar.append($('<span class="smc-icon-picker-label"/>').text(config.iconPickerLabel));

        var openBrowser = buildIconBrowser(config, select);
        if (openBrowser) {
            $bar.append(
                $('<button type="button" class="action-default smc-icon-browse"/>')
                    .text(config.browseLabel)
                    .on('click', openBrowser)
            );
        }

        $bar.append(
            $('<button type="button" class="action-default smc-icon-none"/>')
                .text(config.iconNoneLabel)
                .on('click', function () {
                    select('');
                })
        );
        $bar.append($preview);

        $input.closest('.admin__field').find('.admin__field-control').first().prepend($bar);
        select($.trim($input.val()));

        // A class typed by hand previews just the same.
        $input.on('input', function () {
            select($.trim($(this).val()));
        });
    }

    /**
     * Browser for every icon-font class configured for this form.
     *
     * Icon fonts often live in the frontend theme, so their stylesheets are
     * pulled into the admin page on first open — that way each icon is
     * previewed as it will actually look, instead of listing bare class
     * names the administrator would have to imagine.
     */
    function buildIconBrowser(config, onPick) {
        var libraries = (config.fontLibraries || []).map(function (lib) {
            // compact form (MainCore's bundled libraries): scope + glyph names, the value is "scope glyph"
            return lib.classes ? lib : $.extend({}, lib, {classes: (lib.glyphs || []).map(function (name) {
                return {name: name, full: lib.scope ? lib.scope + ' ' + name : name};
            })});
        });

        if (!libraries.length) {
            return null;
        }

        var PAGE = 200,
            cssLoaded = false,
            $overlay = null;

        function loadFontCss() {
            if (cssLoaded) {
                return;
            }
            libraries.forEach(function (lib) {
                // The bundled font is already linked by the layout.
                if ($('link[href="' + lib.css + '"]').length) {
                    return;
                }
                $('<link rel="stylesheet" type="text/css"/>').attr('href', lib.css).appendTo('head');
            });
            cssLoaded = true;
        }

        /**
         * Matching icons, drawn PAGE at a time: a library has thousands of glyphs, so the grid never starts
         * with all of them; "Show more" appends the next page.
         */
        function render($grid, term, library) {
            var needle = $.trim(term).toLowerCase(),
                matches = [];

            $grid.empty();

            libraries.forEach(function (lib) {
                if (library && library !== lib.label) {
                    return;
                }
                lib.classes.forEach(function (icon) {
                    if (!needle || icon.name.toLowerCase().indexOf(needle) !== -1) {
                        matches.push({lib: lib, icon: icon});
                    }
                });
            });

            if (!matches.length) {
                $grid.append($('<p class="smc-ib-empty"/>').text(config.noResultsLabel));
                return;
            }

            function showFrom(start) {
                var left = matches.length - start - PAGE;

                $grid.find('.smc-ib-more').remove();
                matches.slice(start, start + PAGE).forEach(function (m) {
                    $('<button type="button" class="smc-ib-item"/>')
                        .attr('title', m.icon.full + '  (' + m.lib.label + ')')
                        .append($('<i/>').addClass(m.icon.full))
                        .append($('<span/>').text(m.icon.name))
                        .on('click', function () {
                            onPick(m.icon.full);
                            $overlay.hide();
                        })
                        .appendTo($grid);
                });
                if (left > 0) {
                    $('<button type="button" class="action-default smc-ib-more"/>')
                        .text((config.showMoreLabel || 'Show more') + ' (' + left + ')')
                        .on('click', function () {
                            showFrom(start + PAGE);
                        })
                        .appendTo($grid);
                }
            }

            showFrom(0);
        }

        function build() {
            $overlay = $('<div class="smc-ib-overlay"/>');

            var $panel = $('<div class="smc-ib-panel"/>'),
                $head = $('<div class="smc-ib-head"/>'),
                $search = $('<input type="text" class="admin__control-text smc-ib-search"/>')
                    .attr('placeholder', config.searchPlaceholder),
                $filter = $('<select class="admin__control-select smc-ib-filter"/>'),
                $grid = $('<div class="smc-ib-grid"/>'),
                $close = $('<button type="button" class="action-default smc-ib-close"/>').text(config.closeLabel);

            $filter.append($('<option/>').val('').text(config.allLibrariesLabel));
            libraries.forEach(function (lib) {
                $filter.append($('<option/>').val(lib.label).text(lib.label + ' (' + lib.classes.length + ')'));
            });

            function refresh() {
                render($grid, $search.val(), $filter.val());
            }

            $search.on('input', refresh);
            $filter.on('change', refresh);
            $close.on('click', function () {
                $overlay.hide();
            });
            $overlay.on('click', function (event) {
                if (event.target === $overlay[0]) {
                    $overlay.hide();
                }
            });

            $head.append($('<strong/>').text(config.modalTitle)).append($search).append($filter).append($close);
            $panel.append($head).append($grid);
            $overlay.append($panel).appendTo('body');

            refresh();
        }

        return function open() {
            loadFontCss();
            if (!$overlay) {
                build();
            }
            $overlay.show().find('.smc-ib-search').val('').trigger('input').focus();
        };
    }

    function widgets(config) {
        $(function () {
            // === SECTION: Collapsible scope fieldsets
            $('.fieldset-wrapper').each(function () {
                var $wrapper = $(this);
                // Only fieldsets carrying a content field of ours collapse.
                var $content = $wrapper.find('textarea[id^="store_content_"]').first();
                if (!$content.length) {
                    return;
                }
                var isDefaultScope = $content.attr('id') === 'store_content_0';
                wireCollapse($wrapper, isDefaultScope);
            });

            // === SECTION: Attribute inserter per content field
            if (config.attributes && config.attributes.length) {
                $('textarea[id^="store_content_"]').each(function () {
                    var id = this.id;
                    $(this).closest('.admin__field').before(buildInserter(id, config));
                });
            }

            // === SECTION: Visual icon picker
            buildIconPicker(config);
        });
    }

    // Reusable outside the #icon_class form, e.g. by an editor's own icon field.
    widgets.iconBrowser = buildIconBrowser;

    return widgets;
});
