/**
 * SMCstylus_MainCore – Help page table of contents.
 *
 * Marks the entry for whichever section is currently under the top of
 * the viewport. Purely decorative: without it the links still work.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

define([], function () {
    'use strict';

    return function () {
        var links = document.querySelectorAll('.smc-toc a'),
            headings = document.querySelectorAll('.smc-docbody h2'),
            byId = {};

        if (!links.length || !headings.length || !window.IntersectionObserver) {
            return;
        }

        Array.prototype.forEach.call(links, function (link) {
            byId[(link.getAttribute('href') || '').slice(1)] = link;
        });

        function activate(link) {
            Array.prototype.forEach.call(links, function (other) {
                other.classList.toggle('smc-on', other === link);
            });
        }

        // Only headings inside a narrow band below the admin header count as
        // "current", so the highlight tracks reading position rather than
        // every heading that happens to be on screen.
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting && byId[entry.target.id]) {
                    activate(byId[entry.target.id]);
                }
            });
        }, {rootMargin: '-8px 0px -80% 0px'});

        Array.prototype.forEach.call(headings, function (heading) {
            observer.observe(heading);
        });

        Array.prototype.forEach.call(links, function (link) {
            link.addEventListener('click', function () {
                activate(link);
            });
        });
    };
});
