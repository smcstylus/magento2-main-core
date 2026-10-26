<?php
/**
 * SMCstylus_MainCore – Cached image resizer for any module.
 *
 * Shrinks an image that lives under pub/media into a cache directory the calling module chooses
 * (`<cache dir>/<w>x<h>/<source path>`) with Magento's image adapter. The source must be a plain relative
 * media path (no `..`, no scheme, no symlink out of pub/media) and its declared size is checked before any
 * pixel is decoded. Every failure returns null, so the caller shows its placeholder instead of a broken image.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Image;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\WriteInterface;
use Magento\Framework\Image\AdapterFactory;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\MainCore\Logger\LoggerManager;

class CachedResizer
{
    /** Largest box side asked for. */
    public const MAX_TARGET_SIDE = 4000;

    private const CACHE_DIR = '/^(?!\/)(?!.*\.\.)[A-Za-z0-9\/_-]+$/D';

    /** @var WriteInterface */
    private WriteInterface $media;

    /**
     * @param Filesystem $filesystem
     * @param AdapterFactory $imageFactory
     * @param StoreManagerInterface $storeManager
     * @param LoggerManager $loggerManager
     * @param MediaPathGuard $guard
     */
    public function __construct(
        Filesystem $filesystem,
        private readonly AdapterFactory $imageFactory,
        private readonly StoreManagerInterface $storeManager,
        private readonly LoggerManager $loggerManager,
        private readonly MediaPathGuard $guard
    ) {
        $this->media = $filesystem->getDirectoryWrite(DirectoryList::MEDIA);
    }

    /**
     * Resized copy of a media image that fits in a box, keeping the aspect ratio and never enlarging it.
     *
     * @param string $mediaPath Source path relative to pub/media
     * @param int $width Box width in pixels
     * @param int $height Box height in pixels
     * @param string $cacheDir Media-relative directory the caller owns, e.g. `smcstylus/megamenu/cache`
     * @return array|null `url`, `width`, `height` of the cached copy; null when anything is not acceptable
     */
    public function resize(string $mediaPath, int $width, int $height, string $cacheDir): ?array
    {
        $cacheDir = rtrim($cacheDir, '/');
        if (!$this->guard->isValidRelative($mediaPath) || !preg_match(self::CACHE_DIR, $cacheDir)
            || $width < 1 || $height < 1 || $width > self::MAX_TARGET_SIDE || $height > self::MAX_TARGET_SIDE
        ) {
            return $this->refuse($mediaPath, 'invalid path, cache dir or size');
        }
        try {
            $source = $this->guard->confine($mediaPath);
            if ($source === null) {
                // a missing file is the normal "no image" case, anything else is worth a log line
                return $this->refuse($mediaPath, 'source is not a public media file', !is_file($this->media->getAbsolutePath($mediaPath)));
            }
            if ($this->guard->inspect($source) === null) {
                return $this->refuse($mediaPath, 'not a decodable image within the pixel cap');
            }
            $rel = $cacheDir . '/' . $width . 'x' . $height . '/' . $mediaPath;
            $cached = $this->media->getAbsolutePath($rel);
            if (!is_file($cached) || filemtime($cached) < filemtime($source)) {
                $this->media->create(dirname($rel));
                $image = $this->imageFactory->create();
                $image->open($source);
                $image->constrainOnly(true);
                $image->keepAspectRatio(true);
                $image->keepFrame(false);
                $image->keepTransparency(true);
                $image->resize($width, $height);
                // written beside, then renamed: a reader never sees a half-written file
                $tmp = $cached . '.tmp.' . getmypid() . '.' . bin2hex(random_bytes(4));
                try {
                    $image->save($tmp);
                    if (!rename($tmp, $cached)) {
                        throw new \RuntimeException('rename failed');
                    }
                } finally {
                    is_file($tmp) && @unlink($tmp);
                }
            }
            $size = @getimagesize($cached);
            if ($size === false || $size[0] < 1 || $size[1] < 1) {
                return $this->refuse($mediaPath, 'cached copy is not readable');
            }
            return [
                'url' => $this->storeManager->getStore()->getBaseUrl(UrlInterface::URL_TYPE_MEDIA) . $rel,
                'width' => (int)$size[0],
                'height' => (int)$size[1],
            ];
        } catch (\Throwable $e) {
            return $this->refuse($mediaPath, 'resize failed: ' . $e->getMessage());
        }
    }

    /**
     * Null for the caller, with one warning per path and request unless the file is simply missing.
     *
     * @param string $path
     * @param string $reason
     * @param bool $quiet
     * @return null
     */
    private function refuse(string $path, string $reason, bool $quiet = false)
    {
        if (!$quiet) {
            $this->loggerManager->once('maincore', 'warning', $path, '[CachedResizer] ' . $reason, ['path' => substr($path, 0, 200)]);
        }
        return null;
    }
}
