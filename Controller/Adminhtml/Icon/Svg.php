<?php
/**
 * SMCstylus_MainCore – Admin endpoint: standalone SVG of a Remix icon.
 *
 * GET smcmaincore/icon/svg?name=file-pdf-2-fill answers {"svg": "<svg…>"} or {"svg": null} for an unknown
 * name. The icon field uses it to draw a PNG of a freshly picked icon.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Controller\Adminhtml\Icon;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use SMCstylus\MainCore\Model\Icon\RemixSvg;

class Svg extends Action implements HttpGetActionInterface
{
    /** Any signed-in admin; the answer is public icon artwork. */
    public const ADMIN_RESOURCE = 'Magento_Backend::admin';

    /** @var JsonFactory */
    private JsonFactory $jsonFactory;

    /** @var RemixSvg */
    private RemixSvg $remixSvg;

    public function __construct(Context $context, JsonFactory $jsonFactory, RemixSvg $remixSvg)
    {
        parent::__construct($context);
        $this->jsonFactory = $jsonFactory;
        $this->remixSvg = $remixSvg;
    }

    /**
     * @return Json
     */
    public function execute()
    {
        $name = self::normalize((string)$this->getRequest()->getParam('name'));

        return $this->jsonFactory->create()->setData(['svg' => $this->remixSvg->get($name)]);
    }

    /** "RI-File-Pdf-Fill " becomes "file-pdf-fill". */
    public static function normalize(string $name): string
    {
        return (string)preg_replace('/^ri-/', '', strtolower(trim($name)));
    }
}
