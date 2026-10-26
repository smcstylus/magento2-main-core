<?php
/**
 * SMCstylus_MainCore – the shared contract for image paths under pub/media.
 *
 * One place decides what a "public media image" is, so every module that reads or publishes a copy of one
 * (CachedResizer, the WebP converter) applies the same rules: a plain relative path, no `..`, no hidden
 * segment, not under a media root Magento keeps private, no symlink out of pub/media, and a declared size
 * within the decode caps read from the header only.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Image;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Exception\ValidatorException;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\ReadInterface;

class MediaPathGuard
{
    /** Media roots Magento keeps private (denied by the web server); their files are never published as a copy. */
    public const PRIVATE_ROOTS = ['customer', 'customer_address', 'downloadable', 'custom_options', 'import', 'tmp', 'captcha'];
    /** Largest source side in pixels, and largest source area (36 MP): decoding needs width x height x 4 bytes. */
    public const MAX_SOURCE_SIDE = 6000;
    public const MAX_SOURCE_PIXELS = 36000000;

    // GIF is refused: getimagesize() reports the logical screen, GD allocates from the first frame descriptor,
    // so the header check cannot bound a GIF decode.
    private const RELATIVE = '/^(?!\/)(?!.*\.\.)(?!.*(^|\/)\.)[A-Za-z0-9\/_.@-]+\.(?:png|jpe?g|webp)$/iD';
    private const TYPES = [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_WEBP];

    /** @var ReadInterface */
    private ReadInterface $media;

    /**
     * @param Filesystem $filesystem
     */
    public function __construct(Filesystem $filesystem)
    {
        $this->media = $filesystem->getDirectoryRead(DirectoryList::MEDIA);
    }

    /**
     * Whether a path relative to pub/media is a plain png/jpeg/webp path outside the private roots.
     * A pure string check (no file system access), safe for hot paths.
     *
     * @param string $mediaRelative
     * @return bool
     */
    public function isValidRelative(string $mediaRelative): bool
    {
        return preg_match(self::RELATIVE, $mediaRelative) === 1
            && !in_array(strtolower(explode('/', $mediaRelative, 2)[0]), self::PRIVATE_ROOTS, true);
    }

    /**
     * Absolute real path of an existing file whose real location is inside pub/media (a symlink out of it is
     * refused), or null. The path as written and where it really lives (a symlink into a private root) are both
     * checked against the private roots and hidden segments.
     *
     * @param string $mediaRelative
     * @return string|null
     */
    public function confine(string $mediaRelative): ?string
    {
        try {
            $real = realpath($this->media->getAbsolutePath($mediaRelative));
        } catch (ValidatorException) {
            // Magento refuses a path that escapes the directory
            return null;
        }
        $root = $this->mediaRoot();
        if ($real === false || $root === '' || !is_file($real) || !str_starts_with($real, $root . DIRECTORY_SEPARATOR)) {
            return null;
        }
        foreach ([$mediaRelative, substr($real, strlen($root) + 1)] as $rel) {
            $parts = explode('/', str_replace(DIRECTORY_SEPARATOR, '/', $rel));
            if (in_array(strtolower($parts[0]), self::PRIVATE_ROOTS, true)) {
                return null;
            }
            foreach ($parts as $part) {
                if ($part === '' || $part[0] === '.') {
                    return null;
                }
            }
        }
        return $real;
    }

    /**
     * Type and declared size of a png/jpeg/webp file, read from the header only; null when it is anything else
     * or larger than the caps.
     *
     * @param string $absolutePath
     * @return array|null `type` (IMAGETYPE_*), `width`, `height`, `bytes`
     */
    public function inspect(string $absolutePath): ?array
    {
        $info = @getimagesize($absolutePath);
        if ($info === false || !in_array($info[2], self::TYPES, true) || $info[0] < 1 || $info[1] < 1
            || $info[0] > self::MAX_SOURCE_SIDE || $info[1] > self::MAX_SOURCE_SIDE
            || $info[0] * $info[1] > self::MAX_SOURCE_PIXELS
        ) {
            return null;
        }
        $bytes = @filesize($absolutePath);
        return $bytes === false ? null : [
            'type' => (int)$info[2],
            'width' => (int)$info[0],
            'height' => (int)$info[1],
            'bytes' => $bytes,
        ];
    }

    /**
     * Real path of pub/media without a trailing slash ('' when it does not exist).
     *
     * @return string
     */
    public function mediaRoot(): string
    {
        $root = realpath($this->media->getAbsolutePath());
        return $root === false ? '' : rtrim($root, DIRECTORY_SEPARATOR);
    }
}
