<?php
/**
 * SMCstylus_MainCore – Adminhtml: image form element with a media subfolder.
 *
 * Magento's image element previews files straight from the media root. Our
 * forms keep uploads in per-entity subfolders, so the element is given a
 * `path` (for example "smcstylus/blog/post") and the preview URL is built
 * underneath it.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Block\Adminhtml\Renderer;

use Magento\Framework\Data\Form\Element\Image as ImageElement;

class Image extends ImageElement
{
    /**
     * Preview URL, prefixed with the element's media subfolder when it has one.
     *
     * @return string
     */
    protected function _getUrl()
    {
        $url    = ltrim((string) parent::_getUrl(), '/');
        $folder = rtrim((string) $this->getPath(), '/');

        if ($folder === '' || $url === '' || preg_match('#^[a-z][a-z0-9+.-]*://#i', $url)) {
            return $url;
        }

        $folderPath = trim((string) parse_url($folder, PHP_URL_PATH), '/');
        $parts = explode('/', $folderPath);

        for ($index = 0, $count = count($parts); $index < $count; $index++) {
            $prefix = implode('/', array_slice($parts, $index));
            if ($prefix !== '' && str_starts_with($url, $prefix . '/')) {
                return substr($folder, 0, -strlen($prefix)) . $url;
            }
        }

        return $folder . '/' . $url;
    }
}
