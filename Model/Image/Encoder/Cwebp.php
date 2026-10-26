<?php
/**
 * SMCstylus_MainCore – encodes a JPEG or PNG to WebP with the cwebp binary.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Image\Encoder;

use SMCstylus\MainCore\Model\Process\Runner;

class Cwebp
{
    private const TIMEOUT = 60;

    /** @var Runner */
    private Runner $runner;

    /**
     * @param Runner $runner
     */
    public function __construct(Runner $runner)
    {
        $this->runner = $runner;
    }

    /**
     * @param string $binary Absolute path of cwebp
     * @param string $src
     * @param string $tmp
     * @param int $quality
     * @return string|null null when the file was written, otherwise the reason
     */
    public function encode(string $binary, string $src, string $tmp, int $quality): ?string
    {
        $run = $this->runner->run(
            [$binary, '-quiet', '-metadata', 'none', '-m', '6', '-sharp_yuv', '-q', (string)$quality, $src, '-o', $tmp],
            self::TIMEOUT
        );
        if ($run['timedOut']) {
            return 'cwebp timed out after ' . self::TIMEOUT . ' s';
        }
        return $run['exit'] === 0 ? null : 'cwebp exit ' . $run['exit'] . ': ' . substr(trim($run['stderr']), 0, 200);
    }
}
