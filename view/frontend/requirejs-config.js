/**
 * SMCstylus_MainCore
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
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
