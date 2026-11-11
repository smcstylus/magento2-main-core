/**
 * SMCstylus_MainCore – totals line above the AI calls grid; follows the grid's filters (the data provider
 * sends the totals of the whole filtered set along with every page).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */
define(['uiElement'], function (Element) {
    'use strict';

    return Element.extend({
        defaults: {
            template: 'SMCstylus_MainCore/ai-totals',
            totals: {calls: 0, tokens_in: 0, tokens_out: 0},
            imports: {gridData: '${ $.provider }:data'},
            listens: {gridData: 'onData'}
        },

        initObservable: function () {
            return this._super().observe(['totals']);
        },

        onData: function (data) {
            if (data && data.totals) {
                this.totals(data.totals);
            }
        },

        fmt: function (n) {
            return Number(n || 0).toLocaleString();
        }
    });
});
