<?php
/**
 * SMCstylus_MainCore – shared icon image files.
 *
 * Validated (png, jpg, webp only; no SVG), re-encoded through GD (metadata and trailing payload dropped) and stored
 * content-addressed, publicly, as <dir>/<sha1>.<ext> under pub/media (dir must be smcstylus/...). Same bytes = same
 * file. A file is removed only when the caller says nothing uses it any more.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Icon;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;

class IconImageStore
{
    public const MAX_BYTES = 524288;
    public const MAX_SIDE = 512;
    private const TYPES = [IMAGETYPE_PNG => ['png', 'image/png'], IMAGETYPE_JPEG => ['jpg', 'image/jpeg'], IMAGETYPE_WEBP => ['webp', 'image/webp']];

    public function __construct(
        private readonly DirectoryList $directoryList,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    /** @return string the real extension (png, jpg, webp); throws with the reason */
    public function check(string $path): string
    {
        $size = is_file($path) ? (int)filesize($path) : 0;
        if ($size <= 0) {
            throw new LocalizedException(__('The file is missing or empty.'));
        }
        if ($size > self::MAX_BYTES) {
            throw new LocalizedException(__('The icon is larger than %1 KB.', self::MAX_BYTES / 1024));
        }
        $info = @getimagesize($path);
        $type = $info ? (self::TYPES[$info[2]] ?? null) : null;
        // magic bytes (finfo) and the image parser must agree; svg, gif, php renamed to png and the rest fail here
        if (!$type || strtolower((string)(new \finfo(FILEINFO_MIME_TYPE))->file($path)) !== $type[1]) {
            throw new LocalizedException(__('The icon must be a PNG, JPG or WebP image.'));
        }
        if ($info[0] < 1 || $info[1] < 1 || $info[0] > self::MAX_SIDE || $info[1] > self::MAX_SIDE) {
            throw new LocalizedException(__('The icon must be at most %1 x %1 pixels.', self::MAX_SIDE));
        }

        return $type[0];
    }

    /** Validates and re-encodes the image, writes it atomically into $dir (under pub/media) and returns "$dir/<sha1>.<ext>". */
    public function store(string $dir, string $sourcePath): string
    {
        self::assertDir($dir);
        $type = $this->check($sourcePath);
        $bytes = $this->reencode($sourcePath, $type);
        $abs = $this->mediaRoot() . '/' . $dir;
        if (!is_dir($abs) && !@mkdir($abs, 0775, true) && !is_dir($abs)) {
            throw new LocalizedException(__('The icon folder is not writable.'));
        }
        $rel = $dir . '/' . sha1($bytes) . '.' . $type;
        $target = $this->mediaRoot() . '/' . $rel;
        $tmp = $target . '.' . bin2hex(random_bytes(4)) . '.tmp';
        // temp name in the same folder + rename = readers never see a half-written file
        if (@file_put_contents($tmp, $bytes) !== strlen($bytes) || !@chmod($tmp, 0664) || !@rename($tmp, $target)) {
            @unlink($tmp);
            throw new LocalizedException(__('The icon could not be stored.'));
        }

        return $rel;
    }

    /** Removes the file only when nothing uses it ($stillUsed = 0) and it lies directly inside $dir. */
    public function drop(string $dir, string $rel, int $stillUsed): void
    {
        if ($stillUsed === 0 && self::safe($dir, $rel)) {
            @unlink($this->mediaRoot() . '/' . $rel);
        }
    }

    public function url(string $rel): string
    {
        return rtrim($this->storeManager->getStore()->getBaseUrl(UrlInterface::URL_TYPE_MEDIA), '/') . '/' . ltrim($rel, '/');
    }

    private static function assertDir(string $dir): void
    {
        if (!preg_match('#^smcstylus/[a-z0-9/_-]+$#D', $dir) || str_contains($dir, '//') || str_ends_with($dir, '/')) {
            throw new LocalizedException(__('The icon folder is not valid.'));
        }
    }

    /** Only files directly inside the icons folder are ever removed. */
    private static function safe(string $dir, string $rel): bool
    {
        return preg_match('#^smcstylus/[a-z0-9/_-]+$#D', $dir) === 1
            && str_starts_with($rel, $dir . '/')
            && !str_contains($rel, '..')
            && !str_contains(substr($rel, strlen($dir) + 1), '/');
    }

    /** Decodes and encodes through GD, dropping metadata and any trailing payload; the validated original if GD lacks the function. */
    private function reencode(string $path, string $type): string
    {
        $fn = ['png' => 'png', 'jpg' => 'jpeg', 'webp' => 'webp'][$type];
        if (!function_exists('imagecreatefrom' . $fn) || !function_exists('image' . $fn)) {
            return (string)file_get_contents($path);
        }
        $im = @('imagecreatefrom' . $fn)($path);
        if (!$im) {
            throw new LocalizedException(__('The icon must be a PNG, JPG or WebP image.'));
        }
        if ($fn !== 'jpeg') {
            imagepalettetotruecolor($im);
            imagealphablending($im, false);
            imagesavealpha($im, true);
        }
        ob_start();
        $ok = $fn === 'png' ? imagepng($im, null, 9) : ('image' . $fn)($im, null, 90);
        $bytes = (string)ob_get_clean();
        imagedestroy($im);
        if (!$ok || $bytes === '') {
            throw new LocalizedException(__('The icon could not be stored.'));
        }

        return $bytes;
    }

    private function mediaRoot(): string
    {
        return $this->directoryList->getPath(DirectoryList::MEDIA);
    }
}
