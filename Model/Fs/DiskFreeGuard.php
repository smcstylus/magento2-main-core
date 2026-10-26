<?php
/**
 * SMCstylus_MainCore – answers "is there at least N MB free on this path?" so batch jobs can stop before
 * filling the disk. Unknown or unreadable paths count as not enough space.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Fs;

class DiskFreeGuard
{
    public function hasAtLeastMb(string $path, int $mb): bool
    {
        $free = @disk_free_space($path);
        return $free !== false && $free >= $mb * 1048576;
    }
}
