<?php
/**
 * SMCstylus_MainCore – turns a JPEG or PNG into a WebP twin, safely.
 *
 * The source is checked with MediaPathGuard (header only), encoded to a temp file beside the target and
 * moved over it with rename() only when it is a real WebP and below 95 % of the source size, so a half-written
 * or larger file is never published and an existing target is never removed first. Meant for cron and CLI.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Image;

use SMCstylus\MainCore\Model\Image\Encoder\Cwebp;
use SMCstylus\MainCore\Model\Image\Encoder\Gd;

class WebpConverter
{
    /** libwebp cannot encode a side above this. */
    private const MAX_WEBP_SIDE = 16383;
    private const MIN_QUALITY = 40;
    private const MAX_QUALITY = 95;
    /** The WebP must be smaller than this share of the source. */
    private const MAX_RATIO = 0.95;
    private const GD_BYTES_PER_PIXEL = 5;
    private const GD_BASE_BYTES = 16 * 1048576;

    /** @var MediaPathGuard */
    private MediaPathGuard $guard;
    /** @var Cwebp */
    private Cwebp $cwebp;
    /** @var Gd */
    private Gd $gd;

    /**
     * @param MediaPathGuard $guard
     * @param Cwebp $cwebp
     * @param Gd $gd
     */
    public function __construct(MediaPathGuard $guard, Cwebp $cwebp, Gd $gd)
    {
        $this->guard = $guard;
        $this->cwebp = $cwebp;
        $this->gd = $gd;
    }

    /**
     * @param string $sourceAbs Absolute path of a JPEG or PNG
     * @param string $targetAbs Absolute path of the WebP to create or replace
     * @param int $quality Clamped to 40-95
     * @param string|null $cwebpBinary Absolute path of cwebp; null encodes with GD
     * @return ConvertResult
     */
    public function convert(string $sourceAbs, string $targetAbs, int $quality, ?string $cwebpBinary = null): ConvertResult
    {
        $quality = max(self::MIN_QUALITY, min(self::MAX_QUALITY, $quality));
        $encoder = $cwebpBinary === null ? 'gd' : 'cwebp';
        $info = $this->guard->inspect($sourceAbs);
        if ($info === null || !in_array($info['type'], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)
            || $info['width'] > self::MAX_WEBP_SIDE || $info['height'] > self::MAX_WEBP_SIDE
        ) {
            return new ConvertResult('refused', 0, 0, 'none', 'Source is not a JPEG or PNG within the size caps');
        }
        $in = $info['bytes'];
        if ($cwebpBinary === null) {
            if (!function_exists('imagewebp')) {
                return new ConvertResult('failed', $in, 0, 'gd', 'GD has no WebP support');
            }
            $need = $info['width'] * $info['height'] * self::GD_BYTES_PER_PIXEL + self::GD_BASE_BYTES;
            $left = $this->memoryLeft();
            if ($left !== null && $need > $left) {
                return new ConvertResult('refused', $in, 0, 'none', "GD needs about {$need} bytes, {$left} left");
            }
        } elseif (!is_executable($cwebpBinary)) {
            return new ConvertResult('failed', $in, 0, 'cwebp', 'cwebp binary is not executable');
        }
        $dir = dirname($targetAbs);
        if (!is_dir($dir) || !is_writable($dir)) {
            return new ConvertResult('failed', $in, 0, $encoder, 'Target directory is not writable');
        }
        $tmp = $targetAbs . '.tmp.' . getmypid() . '.' . bin2hex(random_bytes(4));
        try {
            $error = $cwebpBinary === null
                ? $this->gd->encode($sourceAbs, $tmp, $quality, $info['type'])
                : $this->cwebp->encode($cwebpBinary, $sourceAbs, $tmp, $quality);
            if ($error !== null) {
                return new ConvertResult('failed', $in, 0, $encoder, $error);
            }
            clearstatcache(true, $tmp);
            $out = is_file($tmp) ? (int)filesize($tmp) : 0;
            if ($out <= 0 || !$this->isWebp($tmp)) {
                return new ConvertResult('failed', $in, $out, $encoder, 'Encoder produced no valid WebP file');
            }
            if ($out >= self::MAX_RATIO * $in) {
                return new ConvertResult('not_smaller', $in, $out, $encoder);
            }
            if (!@rename($tmp, $targetAbs)) {
                return new ConvertResult('failed', $in, $out, $encoder, 'Could not move the WebP into place');
            }
            return new ConvertResult('done', $in, $out, $encoder);
        } finally {
            if (is_file($tmp)) {
                @unlink($tmp);
            }
        }
    }

    /**
     * @param string $file
     * @return bool
     */
    private function isWebp(string $file): bool
    {
        $head = @file_get_contents($file, false, null, 0, 12);
        return $head !== false && strlen($head) === 12 && substr($head, 0, 4) === 'RIFF' && substr($head, 8, 4) === 'WEBP';
    }

    /**
     * Bytes still available under memory_limit; null when there is no limit.
     *
     * @return int|null
     */
    private function memoryLeft(): ?int
    {
        $raw = trim((string)ini_get('memory_limit'));
        if ($raw === '' || $raw === '-1') {
            return null;
        }
        $limit = (int)$raw;
        switch (strtolower(substr($raw, -1))) {
            case 'g':
                $limit *= 1024;
                // no break
            case 'm':
                $limit *= 1024;
                // no break
            case 'k':
                $limit *= 1024;
        }
        return $limit <= 0 ? null : max(0, $limit - memory_get_usage(true));
    }
}
