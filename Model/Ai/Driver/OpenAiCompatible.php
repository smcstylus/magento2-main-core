<?php
/**
 * SMCstylus_MainCore – OpenAI-compatible chat driver (also the base of the gateways).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Ai\Driver;

use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\MainCore\Helper\Http;
use SMCstylus\MainCore\Model\Ai\AiException;

class OpenAiCompatible extends AbstractDriver
{
    /** Gateways that take OpenRouter's `reasoning` request object; every other provider never gets it. */
    private const REASONING_PROVIDERS = ['openrouter', 'kilocode'];

    public function __construct(Http $http, protected readonly StoreManagerInterface $storeManager)
    {
        parent::__construct($http);
    }

    public function listModels(string $provider, string $baseUrl, array $auth): array
    {
        $resp = $this->call('GET', $baseUrl . '/models', null, $this->headers($provider, $auth), self::LIST_TIMEOUT);
        return $this->parseModels($this->decode($resp['body']));
    }

    public function generate(
        string $provider,
        string $baseUrl,
        array $auth,
        string $model,
        string $prompt,
        array $options
    ): array {
        $messages = [];
        if (($options['system'] ?? '') !== '') {
            $messages[] = ['role' => 'system', 'content' => $options['system']];
        }
        // Images: OpenAI chat format, {"type":"image_url","image_url":{"url":...}}, an https URL or a data URI.
        $images = (array)($options['images'] ?? []);
        $content = $prompt;
        if ($images) {
            $content = [['type' => 'text', 'text' => $prompt]];
            foreach ($images as $image) {
                $content[] = ['type' => 'image_url', 'image_url' => ['url' => $image]];
            }
        }
        $messages[] = ['role' => 'user', 'content' => $content];
        $payload = ['model' => $model, 'messages' => $messages];
        if (isset($options['temperature'])) {
            $payload['temperature'] = $options['temperature'];
        }
        if (isset($options['max_tokens'])) {
            $payload['max_tokens'] = $options['max_tokens'];
        }
        // options['reasoning']: off | low | default (nothing sent).
        if (in_array($provider, self::REASONING_PROVIDERS, true)) {
            $reasoning = ['off' => ['enabled' => false], 'low' => ['effort' => 'low']][is_string($options['reasoning'] ?? null) ? $options['reasoning'] : ''] ?? null;
            if ($reasoning !== null) {
                $payload['reasoning'] = $reasoning;
            }
        }
        $resp = $this->call(
            'POST',
            $baseUrl . '/chat/completions',
            $this->encode($payload),
            $this->headers($provider, $auth),
            self::GENERATE_TIMEOUT
        );
        $data = $this->decode($resp['body']);
        $choice = (array)($data['choices'][0] ?? []);
        $text = $choice['message']['content'] ?? null;
        // Some gateways send the answer as content parts: [{"type":"text","text":...}, {"type":"thinking",...}].
        if (is_array($text)) {
            $text = implode('', array_map(
                static fn($part): string => is_array($part) && ($part['type'] ?? '') === 'text' && is_string($part['text'] ?? null) ? $part['text'] : '',
                $text
            ));
        }
        // No answer text (only `reasoning`, or cut by max_tokens): name the finish reason in the call log, never the text.
        if (!is_string($text) || trim($text) === '') {
            // A refusal is named by a fixed word; its text never reaches the log.
            $refused = is_string($choice['message']['refusal'] ?? null) && trim($choice['message']['refusal']) !== '';
            throw $this->noText($refused ? 'refusal' : (string)($choice['finish_reason'] ?? ''));
        }
        return [
            'text' => $text,
            'tokens_in' => $this->intOrNull($data['usage']['prompt_tokens'] ?? null),
            'tokens_out' => $this->intOrNull($data['usage']['completion_tokens'] ?? null),
            'vision' => $images !== [],
        ];
    }

    /** bad_response naming a well-formed finish reason (any case, shown lowercased); anything else is not echoed. */
    protected function noText(string $finish): AiException
    {
        return new AiException('bad_response', preg_match('/^[a-z_]{1,32}$/i', $finish)
            ? __('The AI provider answered without a text (finish reason: %1).', strtolower($finish))
            : __('The AI provider answered without a text.'));
    }

    /** @return array<string,string> */
    protected function headers(string $provider, array $auth): array
    {
        $h = $this->bearer($auth);
        if ($provider === 'openrouter') {
            $h['HTTP-Referer'] = (string)$this->storeManager->getStore()->getBaseUrl();
            $h['X-Title'] = 'SMCstylus';
        }
        return $h;
    }

    /** @return list<array{id:string,label:string,free:bool,vision?:bool}> */
    protected function parseModels(array $data): array
    {
        $out = [];
        foreach ((array)($data['data'] ?? []) as $m) {
            if (!is_array($m) || !is_string($m['id'] ?? null) || $m['id'] === '') {
                continue;
            }
            $row = ['id' => $m['id'], 'label' => (string)($m['name'] ?? $m['id']), 'free' => $this->isFree($m)];
            // OpenRouter-style lists name the input types; a list without them leaves vision unknown.
            $inputs = $m['architecture']['input_modalities'] ?? null;
            if (is_array($inputs)) {
                $row['vision'] = in_array('image', $inputs, true);
            }
            $out[] = $row;
        }
        return $out;
    }

    private function isFree(array $m): bool
    {
        // The provider's own flag wins when it has one (Kilo Code: boolean `isFree` on every /models entry).
        if (is_bool($m['isFree'] ?? null)) {
            return $m['isFree'];
        }
        if (str_ends_with((string)$m['id'], ':free')) {
            return true;
        }
        $p = $m['pricing'] ?? null;
        return is_array($p) && isset($p['prompt'], $p['completion'])
            && is_numeric($p['prompt']) && is_numeric($p['completion'])
            && (float)$p['prompt'] === 0.0 && (float)$p['completion'] === 0.0;
    }
}
