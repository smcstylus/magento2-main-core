<?php
/**
 * SMCstylus_MainCore – Anthropic Messages driver.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Ai\Driver;

use SMCstylus\MainCore\Model\Ai\AiException;

class Anthropic extends AbstractDriver
{
    public function listModels(string $provider, string $baseUrl, array $auth): array
    {
        $resp = $this->call('GET', $baseUrl . '/models?limit=1000', null, $this->headers($auth), self::LIST_TIMEOUT);
        $out = [];
        foreach ((array)($this->decode($resp['body'])['data'] ?? []) as $m) {
            if (is_array($m) && is_string($m['id'] ?? null) && $m['id'] !== '') {
                $out[] = ['id' => $m['id'], 'label' => (string)($m['display_name'] ?? $m['id']), 'free' => false];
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
        $payload = [
            'model' => $model,
            'max_tokens' => (int)($options['max_tokens'] ?? 1024),
            'messages' => [['role' => 'user', 'content' => $prompt]],
        ];
        if (($options['system'] ?? '') !== '') {
            $payload['system'] = $options['system'];
        }
        if (isset($options['temperature'])) {
            $payload['temperature'] = $options['temperature'];
        }
        $resp = $this->call('POST', $baseUrl . '/messages', $this->encode($payload), $this->headers($auth), self::GENERATE_TIMEOUT);
        $data = $this->decode($resp['body']);
        $text = null;
        foreach ((array)($data['content'] ?? []) as $block) {
            if (is_array($block) && is_string($block['text'] ?? null)) {
                $text = ($text ?? '') . $block['text'];
            }
        }
        if ($text === null) {
            throw new AiException('bad_response', __('The AI provider answered without a text.'));
        }
        return [
            'text' => $text,
            'tokens_in' => $this->intOrNull($data['usage']['input_tokens'] ?? null),
            'tokens_out' => $this->intOrNull($data['usage']['output_tokens'] ?? null),
        ];
    }

    /** @return array<string,string> */
    private function headers(array $auth): array
    {
        return ['x-api-key' => (string)($auth['api_key'] ?? ''), 'anthropic-version' => '2023-06-01'];
    }
}
