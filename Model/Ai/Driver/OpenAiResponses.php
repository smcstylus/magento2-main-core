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
    /** Reasoning efforts from lightest to heaviest, to find the nearest one a model offers. */
    private const EFFORTS = ['none', 'minimal', 'low', 'medium', 'high', 'xhigh', 'max', 'ultra'];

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
            $efforts = array_values(array_intersect(self::EFFORTS, array_map(
                static fn($l): string => is_array($l) && is_string($l['effort'] ?? null) ? $l['effort'] : '',
                (array)($m['supported_reasoning_levels'] ?? [])
            )));
            // input_modalities absent = text and image (Codex default_input_modalities, protocol/src/openai_models.rs),
            // so vision is stored only when the entry lists its inputs.
            $vision = is_array($m['input_modalities'] ?? null) ? ['vision' => in_array('image', $m['input_modalities'], true)] : [];
            $out[] = ['id' => $m['slug'], 'label' => $label, 'free' => false] + $vision + ($efforts ? ['efforts' => $efforts] : []);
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
        // Images: Responses format, {"type":"input_image","image_url":...,"detail"?}, an https URL or a data URI. The
        // ChatGPT path takes data URIs (as Codex sends user images, protocol/src/models.rs local_image_content_items)
        // and public https URLs (the backend fetches them: probed 14.11, same tokens as the data URI).
        $images = (array)($options['images'] ?? []);
        if (!empty($auth['chatgpt'])) {
            $images = array_values(array_filter($images, static fn($i): bool => is_string($i) && self::chatGptImage($i)));
            $payload = $this->chatGptPayload($model, $prompt, $images, $options);
        } else {
            $payload = $this->apiKeyPayload($model, $prompt, $images, $options);
        }
        $headers = $this->headers($provider, $auth);
        if (!empty($auth['chatgpt'])) {
            $headers['Accept'] = 'text/event-stream';
        }
        $resp = $this->call('POST', $baseUrl . '/responses', $this->encode($payload), $headers, self::GENERATE_TIMEOUT);
        // The ChatGPT path asks for a stream, and its answer comes without a Content-Type header (measured 13.11).
        $isSse = !empty($auth['chatgpt']) || str_contains(strtolower($resp['headers']['Content-Type'] ?? ''), 'text/event-stream');
        // $cause: null for a finished answer, else why it has no (whole) text: refusal, the incomplete reason, the
        // error code, or '' (a stream cut before response.completed). A cut answer is never passed on as a success.
        [$text, $in, $out, $cause] = $isSse ? $this->fromStream($resp['body']) : $this->fromJson($this->decode($resp['body']));
        if ($cause !== null || $text === null || trim($text) === '') {
            $e = $this->noText((string)$cause);
            [$e->tokensIn, $e->tokensOut] = [$in, $out]; // the tokens were spent all the same
            throw $e;
        }
        // vision: every image given was sent (one left out = the answer did not see the whole set).
        $vision = $images !== [] && count($images) === count((array)($options['images'] ?? []));
        return ['text' => $text, 'tokens_in' => $in, 'tokens_out' => $out, 'vision' => $vision];
    }

    /**
     * An image the ChatGPT path sends: a data:image/ URI, or an https URL whose host is a name (not localhost or
     * *.localhost) or a public IP. Private, loopback, link-local and reserved IP literals, and numeric hosts that are
     * not plain IPs (127.1, 2130706433, 0x7f.0.0.1), are refused, so the backend is never pointed at an internal
     * address. ponytail: no DNS lookup; a public name that resolves to a private address still passes (the fetch
     * happens on the provider's network, not ours).
     */
    public static function chatGptImage(string $image): bool
    {
        if (str_starts_with($image, 'data:image/')) {
            return true;
        }
        $p = parse_url($image);
        $host = strtolower(rtrim(trim((string)($p['host'] ?? ''), '[]'), '.'));
        if (strtolower((string)($p['scheme'] ?? '')) !== 'https' || $host === '' || $host === 'localhost'
            || str_ends_with($host, '.localhost')) {
            return false;
        }
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            // An IPv4-mapped IPv6 (::ffff:127.0.0.1, ::ffff:7f00:1) is checked as the IPv4 it carries.
            $bin = (string)inet_pton($host);
            if (strlen($bin) === 16 && str_starts_with($bin, str_repeat("\0", 10) . "\xff\xff")) {
                $host = (string)inet_ntop(substr($bin, 12));
            }
            return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
        }
        return !preg_match('/^(0x[0-9a-f]*|\d+)(\.(0x[0-9a-f]*|\d*))*$/i', $host);
    }

    /** API key: the request as before (input a string unless images are sent). */
    private function apiKeyPayload(string $model, string $prompt, array $images, array $options): array
    {
        $input = $prompt;
        if ($images) {
            $input = [['role' => 'user', 'content' => $this->userParts($prompt, $images, $options)]];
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
     * true, reasoning effort. No temperature (Codex sends none). max_output_tokens is accepted (probed 13.11: the
     * answer ends with response.incomplete, reason max_output_tokens), so the caller's max_tokens is sent.
     * Reasoning, against the levels the model's catalogue entry lists (options['efforts']):
     *  - off: this backend cannot switch reasoning off, so the model's LOWEST listed level is sent ("none" only when
     *    the model lists it);
     *  - low: "low", or the nearest listed level when the model has no "low";
     *  - default: nothing sent (the model's own default).
     * Without listed levels (old stored list), off/low send "low".
     */
    private function chatGptPayload(string $model, string $prompt, array $images, array $options): array
    {
        $input = [];
        if (($options['system'] ?? '') !== '') {
            $input[] = ['type' => 'message', 'role' => 'developer', 'content' => [['type' => 'input_text', 'text' => $options['system']]]];
        }
        $input[] = ['type' => 'message', 'role' => 'user', 'content' => $this->userParts($prompt, $images, $options)];
        $payload = ['model' => $model, 'input' => $input, 'store' => false, 'stream' => true];
        if (isset($options['max_tokens'])) {
            $payload['max_output_tokens'] = $options['max_tokens'];
        }
        $mode = $options['reasoning'] ?? null;
        if ($mode === 'off' || $mode === 'low') {
            $levels = array_values(array_intersect(self::EFFORTS, (array)($options['efforts'] ?? [])));
            $payload['reasoning'] = ['effort' => $levels ? ($mode === 'off' ? $levels[0] : $this->nearest('low', $levels)) : 'low'];
        }
        return $payload;
    }

    /**
     * input_text, then one input_image per image. options['image_detail'] low|high|auto is sent as "detail" (Codex
     * ImageDetail; without it the backend picks); anything else is left out.
     */
    private function userParts(string $prompt, array $images, array $options): array
    {
        $detail = in_array($options['image_detail'] ?? null, ['low', 'high', 'auto'], true) ? ['detail' => $options['image_detail']] : [];
        $parts = [['type' => 'input_text', 'text' => $prompt]];
        foreach ($images as $image) {
            $parts[] = ['type' => 'input_image', 'image_url' => $image] + $detail;
        }
        return $parts;
    }

    /** The listed level closest to $want on the EFFORTS scale; on a tie the lighter one. */
    private function nearest(string $want, array $levels): string
    {
        $rank = array_flip(self::EFFORTS);
        usort($levels, static fn(string $a, string $b): int
            => [abs($rank[$a] - $rank[$want]), $rank[$a]] <=> [abs($rank[$b] - $rank[$want]), $rank[$b]]);
        return $levels[0];
    }

    /**
     * Why a Responses object has no whole answer: null when it is not cut (status completed or none given), else
     * incomplete_details.reason, error.code or ''. Non-string values count as ''.
     */
    private function cause(array $response): ?string
    {
        $status = $response['status'] ?? null;
        $reason = $response['incomplete_details']['reason'] ?? null;
        $error = $response['error']['code'] ?? null;
        if (!in_array($status, ['incomplete', 'failed'], true) && $reason === null) {
            return null;
        }
        return is_string($reason) ? $reason : (is_string($error) ? $error : '');
    }

    /** @return array{?string,?int,?int,?string} */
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
        return [$text, $this->intOrNull($data['usage']['input_tokens'] ?? null), $this->intOrNull($data['usage']['output_tokens'] ?? null), $refused ? 'refusal' : $this->cause($data)];
    }

    /**
     * Text deltas until response.completed. response.incomplete (incomplete_details.reason), response.failed
     * (response.error.code), an error event (code, kept even if response.completed follows) or no terminal event at all
     * give a cause instead; a refusal wins. Usage is kept from any terminal event.
     *
     * @return array{?string,?int,?int,?string}
     */
    private function fromStream(string $body): array
    {
        $text = null;
        $refused = false;
        $cause = '';
        $error = null;
        $usage = [];
        foreach (preg_split('/\R/', $body) ?: [] as $line) {
            if (!str_starts_with($line, 'data:')) {
                continue;
            }
            $ev = json_decode(trim(substr($line, 5)), true, 512, JSON_INVALID_UTF8_SUBSTITUTE);
            if (!is_array($ev)) {
                continue;
            }
            $type = (string)($ev['type'] ?? '');
            if ($type === 'response.output_text.delta' && is_string($ev['delta'] ?? null)) {
                $text = ($text ?? '') . $ev['delta'];
            } elseif (in_array($type, ['response.completed', 'response.incomplete', 'response.failed'], true)) {
                $response = is_array($ev['response'] ?? null) ? $ev['response'] : [];
                $usage = (array)($response['usage'] ?? []);
                $cause = $type === 'response.completed' ? null : ($this->cause($response + ['status' => 'failed']) ?? '');
            } elseif ($type === 'error') {
                $code = $ev['code'] ?? $ev['error']['code'] ?? null;
                $error = is_string($code) ? $code : '';
            } elseif (str_starts_with($type, 'response.refusal.')) {
                $refused = true;
            }
        }
        return [$text, $this->intOrNull($usage['input_tokens'] ?? null), $this->intOrNull($usage['output_tokens'] ?? null), $refused ? 'refusal' : ($error ?? $cause)];
    }
}
