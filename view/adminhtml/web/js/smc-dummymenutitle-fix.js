/**
 * SMCstylus_MainCore – Admin UI.
 *
 *  Resolve fake module group title (non-clickable section headers)
 *
 *  This script finds any menu items that point to the dummy route
 *  smcdummymenutitle/index and converts them into visual section
 *  headers: non-clickable, without tooltip, and styled via CSS.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

define('SMCstylus_MainCore/js/smc-dummymenutitle-fix', ['jquery'], function ($) {
    'use strict';

    // Apply the non-clickable style/behavior to our dummy section links
    function applySMCSectionHeader($ctx) {
        $ctx.find('a[href*="/smcdummymenutitle/index"], a[href*="/smcmenutitle/index"]').each(function () {
            const $link = $(this);
            if (!$link.hasClass('smc-menu-section-title')) {
                $link
                    .addClass('smc-menu-section-title')
                    .attr('href', 'javascript:void(0)')
                    .attr('title', '')
                    .on('click', function (e) {
                        e.preventDefault();
                        e.stopPropagation();
                        return false;
                    });
            }
        });
    }

    // Initialize once and observe menu mutations to re-apply if needed
    function initSMCMenuFix() {
        const $menu = $('#menu-smcstylus-root');
        if ($menu.length) {
            applySMCSectionHeader($menu);
            window.__SMC_MENU_FIX_APPLIED__ = true; // flag: applied at least once
        }

        const target = document.querySelector('nav.admin__menu');
        if (!target) return;

        // prevent duplicate observers
        if (!window.__SMC_MENU_FIX_OBSERVER__) {
            const observer = new MutationObserver(() => {
                const $newMenu = $('#menu-smcstylus-root');
                if ($newMenu.length) {
                    applySMCSectionHeader($newMenu);
                    window.__SMC_MENU_FIX_APPLIED__ = true;
                }
            });
            observer.observe(target, { childList: true, subtree: true });
            window.__SMC_MENU_FIX_OBSERVER__ = observer;
        }
    }

    $(document).ready(function () {
        // ensure we don't double-apply (in case of multiple loads)
        if (!window.__SMC_MENU_FIX_APPLIED__) {
            setTimeout(initSMCMenuFix, 500);
        }
    });

    // Re-apply on user interaction with the SMC root (edge cases)
    $(document).on('click', '#menu-smcstylus-root', function () {
        if (!window.__SMC_MENU_FIX_APPLIED__) {
            initSMCMenuFix();
        }
    });
});
