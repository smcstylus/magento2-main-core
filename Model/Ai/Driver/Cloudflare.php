<?php
/**
 * SMCstylus_MainCore – Cloudflare Workers AI driver (OpenAI-compatible chat, own model search).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Ai\Driver;

use SMCstylus\MainCore\Model\Ai\AiException;

class Cloudflare extends OpenAiCompatible
{
    public function listModels(string $provider, string $baseUrl, array $auth): array
    {
        $this->requireAccount($baseUrl);
        // base is .../accounts/{id}/ai/v1; the model search lives one level up, under .../ai
        $url = preg_replace('#/v1$#', '', $baseUrl) . '/models/search?task=Text%20Generation&per_page=200';
        $resp = $this->call('GET', $url, null, $this->headers($provider, $auth), self::LIST_TIMEOUT);
        $out = [];
        foreach ((array)($this->decode($resp['body'])['result'] ?? []) as $m) {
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
        $this->requireAccount($baseUrl);
        return parent::generate($provider, $baseUrl, $auth, $model, $prompt, $options);
    }

    private function requireAccount(string $baseUrl): void
    {
        if (!preg_match('#/accounts/[^/]+/#', $baseUrl)) {
            throw new AiException('not_configured', __('Cloudflare needs the Account ID.'));
        }
    }
}
