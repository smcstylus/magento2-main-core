<?php
/**
 * SMCstylus_MainCore – OpenAI Responses driver (API key or ChatGPT subscription token).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Ai\Driver;

use SMCstylus\MainCore\Model\Ai\AiException;

class OpenAiResponses extends OpenAiCompatible
{
    public function generate(
        string $provider,
        string $baseUrl,
        array $auth,
        string $model,
        string $prompt,
        array $options
    ): array {
        // Images: Responses format, {"type":"input_image","image_url":...}, an https URL or a data URI.
        $images = (array)($options['images'] ?? []);
        $input = $prompt;
        if ($images) {
            $parts = [['type' => 'input_text', 'text' => $prompt]];
            foreach ($images as $image) {
                $parts[] = ['type' => 'input_image', 'image_url' => $image];
            }
            $input = [['role' => 'user', 'content' => $parts]];
        }
        $payload = ['model' => $model, 'input' => $input, 'store' => false];
        if (($options['system'] ?? '') !== '') {
            $payload['instructions'] = $options['system'];
        }
        if (isset($options['temperature'])) {
            $payload['temperature'] = $options['temperature'];
        }
        if (isset($options['max_tokens'])) {
            $payload['max_output_tokens'] = $options['max_tokens'];
        }
        $resp = $this->call(
            'POST',
            $baseUrl . '/responses',
            $this->encode($payload),
            $this->headers($provider, $auth),
            self::GENERATE_TIMEOUT
        );
        $isSse = str_contains(strtolower($resp['headers']['Content-Type'] ?? ''), 'text/event-stream');
        [$text, $in, $out] = $isSse ? $this->fromStream($resp['body']) : $this->fromJson($this->decode($resp['body']));
        if ($text === null) {
            throw new AiException('bad_response', __('The AI provider answered without a text.'));
        }
        return ['text' => $text, 'tokens_in' => $in, 'tokens_out' => $out, 'vision' => $images !== []];
    }

    /** @return array{?string,?int,?int} */
    private function fromJson(array $data): array
    {
        $text = null;
        foreach ((array)($data['output'] ?? []) as $item) {
            foreach ((array)($item['content'] ?? []) as $part) {
                if (($part['type'] ?? '') === 'output_text' && is_string($part['text'] ?? null)) {
                    $text = ($text ?? '') . $part['text'];
                }
            }
        }
        return [$text, $this->intOrNull($data['usage']['input_tokens'] ?? null), $this->intOrNull($data['usage']['output_tokens'] ?? null)];
    }

    /** @return array{?string,?int,?int} */
    private function fromStream(string $body): array
    {
        $text = null;
        $usage = [];
        foreach (preg_split('/\R/', $body) ?: [] as $line) {
            if (!str_starts_with($line, 'data:')) {
                continue;
            }
            $ev = json_decode(trim(substr($line, 5)), true);
            if (!is_array($ev)) {
                continue;
            }
            if (($ev['type'] ?? '') === 'response.output_text.delta' && is_string($ev['delta'] ?? null)) {
                $text = ($text ?? '') . $ev['delta'];
            } elseif (($ev['type'] ?? '') === 'response.completed') {
                $usage = (array)($ev['response']['usage'] ?? []);
            }
        }
        return [$text, $this->intOrNull($usage['input_tokens'] ?? null), $this->intOrNull($usage['output_tokens'] ?? null)];
    }
}
