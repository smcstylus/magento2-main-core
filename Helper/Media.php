<?php
/**
 * SMCstylus_MainCore – Helper: shared "smcstylus" media directory/URL access.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Helper;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\Helper\Context;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\WriteInterface;
use Magento\Framework\Image\AdapterFactory;
use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Resolves the URL of the "smcstylus" sub-directory under pub/media and
 * exposes the media write directory / image adapter factory that module
 * specific media helpers (e.g. Blog\Helper\Image) build their own
 * upload/resize logic on top of.
 *
 * NOTE: getBaseMediaPath() intentionally carries no scalar type hints.
 * Blog\Helper\Image overrides it with an untyped signature; PHP requires
 * an overriding method's types to match the parent exactly (adding OR
 * removing a hint on either side is a fatal "must be compatible" error),
 * so this method must stay untyped for that subclass to keep working.
 */
class Media extends AbstractData
{
    /** Sub-directory under pub/media shared by SMCstylus modules. */
    const TEMPLATE_MEDIA_PATH = 'smcstylus';

    /**
     * @var WriteInterface
     */
    protected $mediaDirectory;

    /**
     * @var AdapterFactory
     */
    protected $imageFactory;

    /**
     * @param Context $context
     * @param ObjectManagerInterface $objectManager
     * @param StoreManagerInterface $storeManager
     * @param Filesystem $filesystem
     * @param AdapterFactory $imageFactory
     */
    public function __construct(
        Context $context,
        ObjectManagerInterface $objectManager,
        StoreManagerInterface $storeManager,
        Filesystem $filesystem,
        AdapterFactory $imageFactory
    ) {
        parent::__construct($context, $objectManager, $storeManager);

        $this->mediaDirectory = $filesystem->getDirectoryWrite(DirectoryList::MEDIA);
        $this->imageFactory = $imageFactory;
    }

    /**
     * Store media base URL, without trailing slash.
     *
     * @param int|null $storeId
     * @return string
     * @throws NoSuchEntityException
     */
    public function getBaseMediaPath($storeId = null)
    {
        return rtrim(
            $this->storeManager->getStore($storeId)->getBaseUrl(UrlInterface::URL_TYPE_MEDIA),
            '/'
        );
    }

    /**
     * Media URL for the shared "smcstylus" sub-directory.
     *
     * Overrides AbstractData::getBaseMediaUrl(), so the param stays untyped
     * and the return type must stay ": string" to match that parent exactly.
     *
     * @param int|null $storeId
     * @return string
     * @throws NoSuchEntityException
     */
    public function getBaseMediaUrl($storeId = null): string
    {
        return $this->getBaseMediaPath($storeId) . '/' . static::TEMPLATE_MEDIA_PATH;
    }

    /**
     * Full media URL for a path relative to the store's media base.
     *
     * The second argument stays untyped on purpose: subclasses may override
     * getBaseMediaPath() with a different meaning for it - SMCstylus_Blog's
     * Image helper passes a media type ("post", "author") rather than a store.
     *
     * @param string $path
     * @param mixed $scope store id here, media type in subclasses
     * @return string
     * @throws NoSuchEntityException
     */
    public function getMediaPath($path, $scope = null): string
    {
        return $this->getBaseMediaPath($scope) . '/' . ltrim((string)$path, '/');
    }
}
