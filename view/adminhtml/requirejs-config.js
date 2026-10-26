/**
 * SMCstylus_MainCore – RequireJS Configuration (Admin)
 *
 *  Registers shared Admin JS for all SMCstylus modules.
 *
 *  Includes:
 *   • smc-dummymenutitle-fix (disables clicks on dummy section headers)
 *
 *   • We also ship a non-RequireJS fallback (phtml) in default.xml.
 *     Both are idempotent: the JS sets window.__SMC_MENU_FIX_APPLIED__
 *     and __SMC_MENU_FIX_OBSERVER__ to avoid double application.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

var config = {
    /**
     * Path mapping for SMCstylus MainCore modules
     * (relative to: view/adminhtml/web/)
     */
    paths: {
        'SMCstylus_MainCore/js/smc-dummymenutitle-fix':
            'SMCstylus_MainCore/js/smc-dummymenutitle-fix'
    },

    /**
     * Ensure jQuery is available before the menu fix
     */
    shim: {
        'SMCstylus_MainCore/js/smc-dummymenutitle-fix': {
            deps: ['jquery']
        }
    },

    /**
     * Universal alias map — lets us reference the module without full path
     */
    map: {
        '*': {
            'SMCstylus_MainCore/js/smc-dummymenutitle-fix':
                'SMCstylus_MainCore/js/smc-dummymenutitle-fix'
        }
    },

    /**
     * Auto-load globally in Admin
     */
    deps: [
        'SMCstylus_MainCore/js/smc-dummymenutitle-fix'
    ]
};
