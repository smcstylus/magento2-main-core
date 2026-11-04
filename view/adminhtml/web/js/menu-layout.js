/**
 * SMCstylus_MainCore – Tabs or accordion for the grouped "SMCstylus Tools" menu.
 *
 * Plugin\Backend\MenuGroups puts the modules under one group per domain, so
 * Magento renders: root > level-1 group > level-2 module > level-3 pages.
 *  • submenu: a module's pages stay closed until its name is clicked
 *    (one module open at a time, the one holding the current page first).
 *  • tabs:    one tab per level-1 item; the chosen tab shows its modules
 *    side by side, every page visible. The last tab is remembered.
 * Without this script the grouped menu still works, fully expanded.
 * The module rows Plugin\Backend\NativeMenus adds to Magento's own menus
 * always behave like the submenu layout, whatever the layout setting.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

define([], function () {
    'use strict';

    var ROOT_ID = 'menu-smcstylus-maincore-root',
        NATIVE = 'li.level-2.parent[data-ui-id^="menu-smcstylus-maincore-native-"]',
        TAB_KEY = 'smcstylus.maincore.menuTab';

    function children(el, selector) {
        return Array.prototype.filter.call(el.children, function (child) {
            return child.matches(selector);
        });
    }

    function store(value) {
        try {
            if (value === undefined) {
                return window.localStorage.getItem(TAB_KEY);
            }
            window.localStorage.setItem(TAB_KEY, value);
        } catch (e) {
            // private window or blocked storage: no remembered tab
        }

        return null;
    }

    function initSubmenu(root, selector) {
        // Magento renders a level-2 item without action as <a href="#" onclick="return false;">
        var modules = Array.prototype.slice.call(root.querySelectorAll(selector || 'li.level-2.parent'));

        function open(li) {
            modules.forEach(function (other) {
                var on = other === li && !other.classList.contains('smc-open');

                other.classList.toggle('smc-open', on);
                children(other, 'a').forEach(function (toggle) {
                    toggle.setAttribute('aria-expanded', on ? 'true' : 'false');
                });
            });
        }

        modules.forEach(function (li) {
            children(li, 'a').forEach(function (toggle) {
                toggle.setAttribute('role', 'button');
                toggle.setAttribute('aria-expanded', 'false');
                toggle.addEventListener('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    open(li);
                });
            });
        });

        modules.some(function (li) {
            if (li.querySelector('._current, ._active')) {
                open(li);
                return true;
            }

            return false;
        });
    }

    function initTabs(root) {
        var panel = root.querySelector(':scope > .submenu'),
            list = panel && children(panel, 'ul')[0],
            items = list ? Array.prototype.slice.call(list.querySelectorAll('li.level-1')) : [],
            bar = document.createElement('div'),
            buttons = [];

        if (!items.length) {
            return;
        }

        function select(index) {
            items.forEach(function (li, i) {
                li.classList.toggle('smc-tab-hidden', i !== index);
                buttons[i].setAttribute('aria-selected', i === index ? 'true' : 'false');
                buttons[i].tabIndex = i === index ? 0 : -1;
            });
            // Magento splits the panel into columns; drop the ones left empty.
            children(list, 'li.column').forEach(function (column) {
                column.classList.toggle('smc-tab-hidden', !column.querySelector('li.level-1:not(.smc-tab-hidden)'));
            });
            store(items[index].className.match(/item-[\w-]+/)[0]);
        }

        bar.className = 'smc-menu-tabs';
        bar.setAttribute('role', 'tablist');
        items.forEach(function (li, i) {
            var title = children(li, '.submenu-group-title')[0],
                button = document.createElement('button');

            button.type = 'button';
            button.className = 'smc-menu-tab';
            button.setAttribute('role', 'tab');
            button.textContent = title ? title.textContent.trim() : '';
            button.addEventListener('click', function (e) {
                e.stopPropagation();
                select(i);
            });
            buttons.push(button);
            bar.appendChild(button);
        });
        bar.addEventListener('keydown', function (e) {
            var current = buttons.indexOf(document.activeElement),
                next = e.key === 'ArrowRight' ? current + 1 : e.key === 'ArrowLeft' ? current - 1 : null;

            if (current < 0 || next === null) {
                return;
            }
            next = (next + buttons.length) % buttons.length;
            select(next);
            buttons[next].focus();
            e.preventDefault();
        });
        panel.insertBefore(bar, list);

        var saved = store(),
            start = items.findIndex(function (li) { return li.querySelector('._current, ._active'); });

        if (start < 0) {
            start = items.findIndex(function (li) { return saved && li.classList.contains(saved); });
        }
        if (start < 0) {
            // the first group, not Main Core's own section
            start = items.findIndex(function (li) { return /item-group-/.test(li.className); });
        }
        select(Math.max(start, 0));
    }

    // One accordion per native top-level menu holding SMCstylus module rows.
    function initNative() {
        Array.prototype.forEach.call(document.querySelectorAll('.admin__menu li.level-0'), function (top) {
            if (top.id === ROOT_ID || top.classList.contains('smc-native-init') || !top.querySelector(NATIVE)) {
                return;
            }
            top.classList.add('smc-native-init');
            Array.prototype.forEach.call(top.querySelectorAll(NATIVE), function (li) {
                li.classList.add('smc-native-module');
            });
            initSubmenu(top, NATIVE);
        });
    }

    return function (config) {
        var root = document.getElementById(ROOT_ID);

        initNative();
        if (!root || !config.layout || root.classList.contains('smc-menu--' + config.layout)) {
            return;
        }
        root.classList.add('smc-menu--' + config.layout);
        if (config.layout === 'tabs') {
            initTabs(root);
        } else if (config.layout === 'submenu') {
            initSubmenu(root);
        }
    };
});
