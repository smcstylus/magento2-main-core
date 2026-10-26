<?php
/**
 * SMCstylus_MainCore – outcome of ManagedBinary::install().
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Process;

class InstallResult
{
    /**
     * @param bool $ok True when one candidate was installed and passed its self-test.
     * @param string|null $path Installed binary, null on failure.
     * @param string|null $version Installed candidate version, null on failure.
     * @param array<string,string> $attempts version => 'ok' or the reason that candidate failed
     */
    public function __construct(
        public readonly bool $ok,
        public readonly ?string $path,
        public readonly ?string $version,
        public readonly array $attempts
    ) {
    }
}
