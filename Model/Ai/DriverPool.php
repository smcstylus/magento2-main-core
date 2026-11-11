<?php
/**
 * SMCstylus_MainCore – Picks the driver a provider uses.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Ai;

use SMCstylus\MainCore\Model\Ai\Driver\Anthropic;
use SMCstylus\MainCore\Model\Ai\Driver\Cloudflare;
use SMCstylus\MainCore\Model\Ai\Driver\DriverInterface;
use SMCstylus\MainCore\Model\Ai\Driver\Google;
use SMCstylus\MainCore\Model\Ai\Driver\Ollama;
use SMCstylus\MainCore\Model\Ai\Driver\OpenAiCompatible;
use SMCstylus\MainCore\Model\Ai\Driver\OpenAiResponses;

class DriverPool
{
    /** @var array<string,DriverInterface> */
    private array $drivers;

    public function __construct(
        OpenAiCompatible $openaiCompatible,
        OpenAiResponses $openai,
        Anthropic $anthropic,
        Google $google,
        Ollama $ollama,
        Cloudflare $cloudflare
    ) {
        $this->drivers = [
            'openai_compatible' => $openaiCompatible, 'openai' => $openai, 'anthropic' => $anthropic,
            'google' => $google, 'ollama' => $ollama, 'cloudflare' => $cloudflare,
        ];
    }

    public function get(string $driver): DriverInterface
    {
        return $this->drivers[$driver]
            ?? throw new AiException('not_configured', __('Unknown AI driver "%1".', $driver));
    }
}
