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

class OpenAiResponses extends OpenAiCompatible
{
    /**
     * The ChatGPT subscription token lists the Codex catalogue on the same /models URL: {"models":[{slug,display_name,
     * visibility,supported_in_api,…}]} (openai/codex codex-rs/codex-api/src/endpoint/models.rs). Only listed models.
     */
    public function listModels(string $provider, string $baseUrl, array $auth): array
    {
        if (empty($auth['chatgpt'])) {
            return parent::listModels($provider, $baseUrl, $auth);
        }
        $resp = $this->call('GET', $baseUrl . '/models', null, $this->headers($provider, $auth), self::LIST_TIMEOUT);
        $out = [];
        foreach ((array)($this->decode($resp['body'])['models'] ?? []) as $m) {
            if (!is_array($m) || !is_string($m['slug'] ?? null) || $m['slug'] === ''
                || ($m['visibility'] ?? '') !== 'list' || ($m['supported_in_api'] ?? true) === false) {
                continue;
            }
            $label = is_string($m['display_name'] ?? null) && $m['display_name'] !== '' ? $m['display_name'] : $m['slug'];
            $out[] = ['id' => $m['slug'], 'label' => $label, 'free' => false];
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
        // Images: Responses format, {"type":"input_image","image_url":...}, an https URL or a data URI.
        $images = (array)($options['images'] ?? []);
        if (!empty($auth['chatgpt'])) {
            $payload = $this->chatGptPayload($model, $prompt, $images, $options);
        } else {
            $payload = $this->apiKeyPayload($model, $prompt, $images, $options);
        }
        $resp = $this->call(
            'POST',
            $baseUrl . '/responses',
            $this->encode($payload),
            $this->headers($provider, $auth),
            self::GENERATE_TIMEOUT
        );
        // The ChatGPT path asks for a stream, and its answer comes without a Content-Type header (measured 13.11).
        $isSse = !empty($auth['chatgpt']) || str_contains(strtolower($resp['headers']['Content-Type'] ?? ''), 'text/event-stream');
        [$text, $in, $out, $refused] = $isSse ? $this->fromStream($resp['body']) : $this->fromJson($this->decode($resp['body']));
        if ($text === null || trim($text) === '') {
            throw $this->noText($refused ? 'refusal' : '');
        }
        return ['text' => $text, 'tokens_in' => $in, 'tokens_out' => $out, 'vision' => $images !== []];
    }

    /** API key: the request as before (input a string unless images are sent). */
    private function apiKeyPayload(string $model, string $prompt, array $images, array $options): array
    {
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
        return $payload;
    }

    /**
     * ChatGPT subscription: the Codex request shape (openai/codex codex-rs/core/src/client.rs build_responses_request,
     * commit 69231e1): input is a list of message items, the system text a developer message, store false, stream
     * true, reasoning effort. Codex sends no temperature or max_output_tokens. Reasoning: off/low -> low (the lowest
     * level the catalogue offers), default -> none sent (the model's default).
     */
    private function chatGptPayload(string $model, string $prompt, array $images, array $options): array
    {
        $input = [];
        if (($options['system'] ?? '') !== '') {
            $input[] = ['type' => 'message', 'role' => 'developer', 'content' => [['type' => 'input_text', 'text' => $options['system']]]];
        }
        $parts = [['type' => 'input_text', 'text' => $prompt]];
        foreach ($images as $image) {
            $parts[] = ['type' => 'input_image', 'image_url' => $image];
        }
        $input[] = ['type' => 'message', 'role' => 'user', 'content' => $parts];
        $payload = ['model' => $model, 'input' => $input, 'store' => false, 'stream' => true];
        if (in_array($options['reasoning'] ?? null, ['off', 'low'], true)) {
            $payload['reasoning'] = ['effort' => 'low'];
        }
        return $payload;
    }

    /** @return array{?string,?int,?int,bool} */
    private function fromJson(array $data): array
    {
        $text = null;
        $refused = false;
        foreach ((array)($data['output'] ?? []) as $item) {
            foreach ((array)($item['content'] ?? []) as $part) {
                if (($part['type'] ?? '') === 'output_text' && is_string($part['text'] ?? null)) {
                    $text = ($text ?? '') . $part['text'];
                }
                $refused = $refused || ($part['type'] ?? '') === 'refusal';
            }
        }
        return [$text, $this->intOrNull($data['usage']['input_tokens'] ?? null), $this->intOrNull($data['usage']['output_tokens'] ?? null), $refused];
    }

    /** @return array{?string,?int,?int,bool} */
    private function fromStream(string $body): array
    {
        $text = null;
        $refused = false;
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
            } elseif (str_starts_with((string)($ev['type'] ?? ''), 'response.refusal.')) {
                $refused = true;
            }
        }
        return [$text, $this->intOrNull($usage['input_tokens'] ?? null), $this->intOrNull($usage['output_tokens'] ?? null), $refused];
    }
}
