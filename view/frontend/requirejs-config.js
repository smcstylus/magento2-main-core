/**
 * SMCstylus_MainCore
 *
 * @author    Mihai-Călin SIMION <smcstylus@gmail.com> | https://www.smcstylus.com
 * @copyright Copyright (c) 2026 Mihai-Călin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

var config = {
    paths: {
        devbridgeAutocomplete: 'SMCstylus_MainCore/js/devbridgeAutocomplete',
        owlCarousel: 'SMCstylus_MainCore/js/owl.carousel.min'
    },
    shim: {
        owlCarousel: { deps: ['jquery'] },
        devbridgeAutocomplete: { deps: ['jquery'] }
    }
};
