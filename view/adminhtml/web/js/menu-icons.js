/**
 * SMCstylus_MainCore – Icons in the "SMCstylus Tools" menu and before the SMCstylus module titles in Magento's menus.
 *
 * config.icons maps a menu item's data-ui-id to a sanitized inline svg built on the server
 * (Block\Adminhtml\MenuIcons); the svg goes before the item's label. Runs once per page and
 * leaves an item that already has an icon alone.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

define([], function () {
    'use strict';

    return function (config) {
        // SMCstylus Tools and the module titles in Magento's own menus (Plugin\Backend\NativeMenus)
        var root = document.querySelector('.admin__menu');

        if (!root) {
            return;
        }

        Object.keys(config.icons || {}).forEach(function (id) {
            var li = root.querySelector('[data-ui-id="' + id + '"]'),
                link = li && li.querySelector(':scope > a'),
                holder;

            if (!link || link.querySelector('.smc-menu-ico')) {
                return;
            }
            holder = document.createElement('span');
            holder.className = 'smc-menu-ico';
            holder.setAttribute('aria-hidden', 'true');
            holder.innerHTML = config.icons[id]; // markup generated and sanitized by RemixSvg
            link.insertBefore(holder, link.firstChild);
            link.classList.add('smc-has-ico');
        });
    };
});
