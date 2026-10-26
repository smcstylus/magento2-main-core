<?php
/**
 * SMCstylus_MainCore – Admin Form Widgets Block.
 *
 * Feeds js/form-widgets.js the data it needs: icon font libraries
 * for the icon browser, plus the labels for every widget it
 * builds (inserter bar, icon picker, icon browser, collapsible
 * fieldsets).
 *
 * The "Insert attribute" bar is generic here — it inserts
 * whatever items and directive a subclass supplies. A host module
 * overrides getInserterItems() and getInserterDirective() to wire
 * its own attribute list and directive syntax; left at their
 * defaults, no items exist and the JS simply does not build the
 * bar.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Block\Adminhtml;

use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Framework\Serialize\Serializer\Json;
use SMCstylus\MainCore\Model\IconFontProvider;

class FormWidgets extends Template
{
    /**
     * @var Json
     */
    private Json $json;

    /**
     * @var IconFontProvider
     */
    private IconFontProvider $iconProvider;

    /**
     * === SECTION: Constructor
     */
    public function __construct(
        Context $context,
        Json $json,
        IconFontProvider $iconProvider,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->json = $json;
        $this->iconProvider = $iconProvider;
    }

    /**
     * Items offered by the "Insert attribute" dropdown. Empty by default,
     * which tells the JS not to build the inserter bar at all.
     *
     * @return array<int,array{value:string,label:string}>
     */
    protected function getInserterItems(): array
    {
        return [];
    }

    /**
     * Directive template inserted into the editor; the host module's
     * placeholder (e.g. %code%) is replaced client-side.
     */
    protected function getInserterDirective(): string
    {
        return '';
    }

    /**
     * === SECTION: JS config
     *
     * @return string JSON consumed by x-magento-init
     */
    public function getJsConfigJson(): string
    {
        return $this->json->serialize([
            'attributes' => $this->getInserterItems(),
            'directive' => $this->getInserterDirective(),
            'barLabel' => (string)__('Insert attribute:'),
            'selectLabel' => (string)__('-- choose product attribute --'),
            'insertLabel' => (string)__('Insert'),
            'iconNoneLabel' => (string)__('No icon'),
            'iconPickerLabel' => (string)__('Icon:'),
            'fontLibraries' => $this->iconProvider->getFontLibraries(),
            'browseLabel' => (string)__('Browse all icons…'),
            'searchPlaceholder' => (string)__('Search icons…'),
            'modalTitle' => (string)__('Choose an icon'),
            'closeLabel' => (string)__('Close'),
            'allLibrariesLabel' => (string)__('All libraries'),
            'noResultsLabel' => (string)__('No icon matches that search.'),
            'showMoreLabel' => (string)__('Show more'),
        ]);
    }
}
