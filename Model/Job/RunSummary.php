<?php
/**
 * SMCstylus_MainCore – outcome of one BoundedRun::execute() call.
 *
 * stoppedBy is one of: lock (another run holds the lock), budget (time is up), preflight (the preflight
 * callable said no), empty (nothing left to claim).
 *
 * @author    Mihai-Călin SIMION <smcstylus@gmail.com> | https://www.smcstylus.com
 * @copyright Copyright (c) 2026 Mihai-Călin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Job;

class RunSummary
{
    public function __construct(
        public readonly int $claimed,
        public readonly int $processed,
        public readonly int $failed,
        public readonly string $stoppedBy,
        public readonly float $seconds
    ) {
    }
}
