<?php
/**
 * SMCstylus_MainCore – Google Gemini driver.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Ai\Driver;

use SMCstylus\MainCore\Model\Ai\AiException;

class Google extends AbstractDriver
{
    public function listModels(string $provider, string $baseUrl, array $auth): array
    {
        $resp = $this->call('GET', $baseUrl . '/models?pageSize=1000', null, $this->headers($auth), self::LIST_TIMEOUT);
        $out = [];
        foreach ((array)($this->decode($resp['body'])['models'] ?? []) as $m) {
            if (!is_array($m) || !is_string($m['name'] ?? null)
                || !in_array('generateContent', (array)($m['supportedGenerationMethods'] ?? []), true)) {
                continue;
            }
            $id = $this->bareId($m['name']);
            $out[] = ['id' => $id, 'label' => (string)($m['displayName'] ?? $id), 'free' => false];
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
        // Images: generateContent takes inline bytes only ({"inline_data":{"mime_type":...,"data":...}}); a public
        // URL is not accepted there, so URL images are left out.
        $parts = [];
        foreach ((array)($options['images'] ?? []) as $image) {
            if (preg_match('#^data:(image/[a-z]+);base64,(.+)$#s', $image, $m)) {
                $parts[] = ['inline_data' => ['mime_type' => $m[1], 'data' => $m[2]]];
            }
        }
        $vision = $parts !== [];
        $parts[] = ['text' => $prompt];
        $payload = ['contents' => [['role' => 'user', 'parts' => $parts]]];
        if (($options['system'] ?? '') !== '') {
            $payload['systemInstruction'] = ['parts' => [['text' => $options['system']]]];
        }
        $config = [];
        if (isset($options['temperature'])) {
            $config['temperature'] = $options['temperature'];
        }
        if (isset($options['max_tokens'])) {
            $config['maxOutputTokens'] = $options['max_tokens'];
        }
        if ($config) {
            $payload['generationConfig'] = $config;
        }
        $resp = $this->call(
            'POST',
            $baseUrl . '/models/' . rawurlencode($this->bareId($model)) . ':generateContent',
            $this->encode($payload),
            $this->headers($auth),
            self::GENERATE_TIMEOUT
        );
        $data = $this->decode($resp['body']);
        $text = null;
        foreach ((array)($data['candidates'][0]['content']['parts'] ?? []) as $part) {
            if (is_array($part) && is_string($part['text'] ?? null)) {
                $text = ($text ?? '') . $part['text'];
            }
        }
        if ($text === null) {
            throw new AiException('bad_response', __('The AI provider answered without a text.'));
        }
        return [
            'text' => $text,
            'tokens_in' => $this->intOrNull($data['usageMetadata']['promptTokenCount'] ?? null),
            'tokens_out' => $this->intOrNull($data['usageMetadata']['candidatesTokenCount'] ?? null),
            'vision' => $vision,
        ];
    }

    private function bareId(string $id): string
    {
        return str_starts_with($id, 'models/') ? substr($id, 7) : $id;
    }

    /** @return array<string,string> */
    private function headers(array $auth): array
    {
        return ['X-Goog-Api-Key' => (string)($auth['api_key'] ?? '')];
    }
}
