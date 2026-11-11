<?php
/**
 * SMCstylus_MainCore – SizeRotatingHandler.
 *
 * Stream handler that rotates by size: base.log -> base-1.log, base-1.log -> base-2.log, and so on
 * (Monolog's own RotatingFileHandler rotates by date only). Works with Monolog 2 and 3.
 * Rotation is best effort: any failure is swallowed and the record is still appended.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Logger;

use Monolog\Handler\StreamHandler;

class SizeRotatingHandler extends StreamHandler
{
    private string $path;
    private int $maxBytes;

    public function __construct(string $path, int $maxBytes, $level)
    {
        parent::__construct($path, $level, true);
        $this->path = $path;
        $this->maxBytes = $maxBytes;
    }

    /**
     * Untyped parameter: Monolog 2 passes an array, Monolog 3 a LogRecord.
     *
     * @param array|\Monolog\LogRecord $record
     */
    protected function write($record): void
    {
        $this->rotateIfNeeded();
        parent::write($record);
    }

    private function rotateIfNeeded(): void
    {
        try {
            if (!$this->isFull()) {
                return;
            }
            $lock = @fopen($this->path . '.lock', 'c');
            if ($lock === false) {
                return;
            }
            try {
                if (!flock($lock, LOCK_EX)) {
                    return;
                }
                // Another process may have rotated while this one waited for the lock.
                if ($this->isFull()) {
                    $this->close();
                    $this->shift();
                }
            } finally {
                fclose($lock);
            }
        } catch (\Throwable) {
            // never break logging
        }
    }

    private function isFull(): bool
    {
        clearstatcache(true, $this->path);
        return is_file($this->path) && (int)filesize($this->path) >= $this->maxBytes;
    }

    /** Highest number first, so nothing is overwritten. */
    private function shift(): void
    {
        $stem = substr($this->path, 0, -4); // ".log"
        $top = 1;
        while (is_file($stem . '-' . $top . '.log')) {
            $top++;
        }
        for ($n = $top - 1; $n >= 1; $n--) {
            @rename($stem . '-' . $n . '.log', $stem . '-' . ($n + 1) . '.log');
        }
        @rename($this->path, $stem . '-1.log');
    }
}
