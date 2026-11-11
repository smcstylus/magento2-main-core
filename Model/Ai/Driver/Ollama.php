<?php
/**
 * SMCstylus_MainCore – Ollama driver (native model list, OpenAI-compatible chat).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Ai\Driver;

class Ollama extends OpenAiCompatible
{
    public function listModels(string $provider, string $baseUrl, array $auth): array
    {
        $resp = $this->call('GET', $baseUrl . '/api/tags', null, $this->headers($provider, $auth), self::LIST_TIMEOUT);
        $out = [];
        foreach ((array)($this->decode($resp['body'])['models'] ?? []) as $m) {
            if (is_array($m) && is_string($m['name'] ?? null) && $m['name'] !== '') {
                $out[] = ['id' => $m['name'], 'label' => $m['name'], 'free' => false];
            }
        }
        return $out;
    }

    public function generate(
        string $provider,
        string $baseUrl,
        array $auth,
        string $model,
        string $prompt,
        array $options
    ): array {
        return parent::generate($provider, $baseUrl . '/v1', $auth, $model, $prompt, $options);
    }
}
