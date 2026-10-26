/**
 * SMCstylus_MainCore – Stores > Configuration navigation for the SMCstylus tab.
 *
 * Sorts the sections of the SMCstylus tab alphabetically (in the admin locale) and folds the pages of a module
 * that has more than one section into a collapsible group. A module opts into a group by labelling its sections
 * "Module — Page" (em or en dash); the group shows "Module" and its entries show "Page". Purely cosmetic: without
 * it every section link still works as Magento renders it.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

define(['jquery'], function ($) {
    'use strict';

    var SPLIT = /^(.+?)\s+[—–]\s+(.+)$/;

    function label($li) {
        return $.trim($li.find('> a span').first().text());
    }

    return function () {
        var $list = $('.config-nav-block.smc-config-tab .admin__page-nav-items').first(),
            entries = [],
            groups = {};

        if (!$list.length) {
            return;
        }

        $list.children('li.admin__page-nav-item').each(function () {
            var $li = $(this),
                text = label($li),
                parts = text.match(SPLIT);

            if (parts) {
                (groups[parts[1]] = groups[parts[1]] || []).push({li: $li, page: parts[2]});
            } else {
                entries.push({name: text, li: $li});
            }
        });

        $.each(groups, function (name, pages) {
            var open, $group, $toggle, $items;

            if (pages.length < 2) {
                // a lone "Module — Page" stays a plain entry under its full label
                entries.push({name: label(pages[0].li), li: pages[0].li});

                return;
            }
            pages.sort(function (a, b) {
                return a.page.localeCompare(b.page, undefined, {sensitivity: 'base'});
            });
            open = pages.some(function (p) {
                return p.li.hasClass('_active');
            });
            $items = $('<ul class="smc-nav-group__items"></ul>');
            $toggle = $('<button type="button" class="admin__page-nav-link smc-nav-group__toggle"></button>')
                .attr('aria-expanded', open ? 'true' : 'false')
                .append($('<span></span>').text(name));
            $group = $('<li class="admin__page-nav-item item smc-nav-group"></li>')
                .toggleClass('_open', open)
                .append($toggle, $items);
            $.each(pages, function (i, p) {
                p.li.find('> a span').first().text(p.page);
                $items.append(p.li);
            });
            $toggle.on('click', function () {
                var expanded = $toggle.attr('aria-expanded') !== 'true';

                $toggle.attr('aria-expanded', expanded ? 'true' : 'false');
                $group.toggleClass('_open', expanded);
            });
            entries.push({name: name, li: $group});
        });

        entries.sort(function (a, b) {
            return a.name.localeCompare(b.name, undefined, {sensitivity: 'base'});
        });
        $.each(entries, function (i, e) {
            $list.append(e.li);
        });
        $list.children('li').removeClass('_last').last().addClass('_last');
    };
});
