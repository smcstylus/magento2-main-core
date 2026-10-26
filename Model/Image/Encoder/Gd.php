<?php
/**
 * SMCstylus_MainCore – encodes a JPEG or PNG to WebP with the GD extension.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Image\Encoder;

class Gd
{
    /**
     * @param string $src
     * @param string $tmp
     * @param int $quality
     * @param int $type IMAGETYPE_JPEG or IMAGETYPE_PNG
     * @return string|null null when the file was written, otherwise the reason
     */
    public function encode(string $src, string $tmp, int $quality, int $type): ?string
    {
        if (!function_exists('imagewebp')) {
            return 'GD has no WebP support';
        }
        $im = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($src),
            IMAGETYPE_PNG => @imagecreatefrompng($src),
            default => false,
        };
        if ($im === false) {
            return 'GD could not decode the source';
        }
        imagepalettetotruecolor($im);
        imagealphablending($im, false);
        imagesavealpha($im, true);
        $done = @imagewebp($im, $tmp, $quality);
        unset($im);
        return $done ? null : 'GD could not write the WebP file';
    }
}
