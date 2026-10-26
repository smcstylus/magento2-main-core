<?php
/**
 * SMCstylus_MainCore – Adminhtml: System Config Documentation Banner.
 *
 * Renders the "User Guide / FAQs / Changelog / Check Latest Version"
 * links block shown above a module's system-config section. Link
 * targets are resolved per module, falling back to the public
 * SMCstylus documentation domains when no override is configured.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Block\Adminhtml\System\Config;

use Magento\Backend\Block\Template\Context;
use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\Module\PackageInfoFactory;
use SMCstylus\MainCore\Helper\Validate;

class Docs extends Field
{
    /** @var Validate */
    private Validate $validateHelper;

    /** @var PackageInfoFactory */
    private PackageInfoFactory $packageInfoFactory;

    /**
     * @param Context $context
     * @param Validate $helper
     * @param PackageInfoFactory $packageInfoFactory
     * @param array $data
     */
    public function __construct(
        Context $context,
        Validate $helper,
        PackageInfoFactory $packageInfoFactory,
        array $data = []
    ) {
        $this->validateHelper = $helper;
        $this->packageInfoFactory = $packageInfoFactory;

        parent::__construct($context, $data);
    }

    /**
     * Render the documentation banner row.
     *
     * @param AbstractElement $element
     * @return string
     */
    public function render(AbstractElement $element)
    {
        $items = '';
        foreach ($this->getDocumentationLinks($element) as $link) {
            $items .= '<li><a href="' . $this->escapeUrl($link['url']) . '" target="_blank" rel="noopener">'
                . $this->escapeHtml((string)$link['label'])
                . '</a></li>';
        }

        $html = '<td colspan="3" id="smcstylus-module-docs">'
            . '<div class="smcstylus-module-messages messages">'
            . '<div class="message message-info">'
            . '<div data-ui-id="messages-message-info">'
            . '<ul class="smcstylus-module-docs-links">' . $items . '</ul>'
            . '</div>'
            . '</div>'
            . '</div>'
            . '</td>';

        return $this->_decorateRowHtml($element, $html);
    }

    /**
     * The four links shown in the banner; two are resolved per module,
     * two point at fixed SMCstylus pages.
     *
     * @param AbstractElement $element
     * @return array<int, array{label: \Magento\Framework\Phrase, url: string}>
     */
    private function getDocumentationLinks(AbstractElement $element): array
    {
        return [
            ['label' => __('User Guide'), 'url' => $this->getUrlByType($element, 'user_guide')],
            ['label' => __('FAQs'), 'url' => 'https://github.com/smcstylus'],
            ['label' => __('Changelog'), 'url' => $this->getUrlByType($element, 'change_log')],
            ['label' => __('Check Latest Version'), 'url' => 'https://github.com/smcstylus'],
        ];
    }

    /**
     * Resolve the documentation URL for a given link type. A per-module
     * override can be configured through Validate::getModuleData(); when
     * none is set, the composer package name is used to guess a slug
     * under github.com/smcstylus.
     *
     * @param AbstractElement $element
     * @param string $type
     * @return string
     */
    private function getUrlByType(AbstractElement $element, string $type = 'user_guide'): string
    {
        $moduleName = $element->getOriginalData()['module_name'];

        $path = $this->validateHelper->getModuleData($moduleName, $type) ?: $this->guessSlugFromPackageName($moduleName);

        if (strpos($path, 'http') === false) {
            $path = $this->getDomainForType($type) . $path . '/';
        }

        return $path;
    }

    /**
     * Derive a documentation slug from the module's composer package
     * name, e.g. "smcstylus/module-blog" -> "blog".
     *
     * @param string $moduleName
     * @return string
     */
    private function guessSlugFromPackageName(string $moduleName): string
    {
        $packageName = $this->packageInfoFactory->create()->getPackageName($moduleName);

        $slug = str_replace(
            ['smcstylus/magento-2-', '-extension', 'smcstylus/module-'],
            '',
            $packageName
        );

        return str_replace('-m2', '', $slug);
    }

    /**
     * @param string $type
     * @return string
     */
    private function getDomainForType(string $type): string
    {
        switch ($type) {
            case 'user_guide':
                return 'https://github.com/smcstylus/';
            case 'change_log':
                return 'https://github.com/smcstylus/';
            default:
                return 'https://github.com/smcstylus/';
        }
    }
}
