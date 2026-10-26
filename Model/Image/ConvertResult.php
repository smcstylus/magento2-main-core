<?php
/**
 * SMCstylus_MainCore – outcome of one WebP conversion (immutable).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Image;

class ConvertResult
{
    /**
     * @param string $status done|not_smaller|refused|failed
     * @param int $bytesIn Source size in bytes (0 when the source could not be inspected)
     * @param int $bytesOut Encoded size in bytes (0 when nothing was encoded)
     * @param string $encoder cwebp|gd|none
     * @param string $error Reason for refused/failed, empty otherwise
     */
    public function __construct(
        public readonly string $status,
        public readonly int $bytesIn = 0,
        public readonly int $bytesOut = 0,
        public readonly string $encoder = 'none',
        public readonly string $error = ''
    ) {
    }
}
