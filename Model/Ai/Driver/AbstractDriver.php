<?php
/**
 * SMCstylus_MainCore – Shared HTTP plumbing of the drivers.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Ai\Driver;

use SMCstylus\MainCore\Helper\Http;
use SMCstylus\MainCore\Model\Ai\AiException;

abstract class AbstractDriver implements DriverInterface
{
    protected const LIST_TIMEOUT = 10;
    protected const GENERATE_TIMEOUT = 60;
    /** Longest wait taken from a provider's rate-limit headers (24 h); a later reset is cut to this. */
    public const RETRY_AFTER_MAX = 86400;

    public function __construct(protected readonly Http $http)
    {
    }

    /**
     * One request; a transport failure or a non-2xx answer becomes an AiException.
     *
     * @param array<string,string> $headers
     * @return array{status:int,body:string,headers:array<string,string>}
     */
    protected function call(string $method, string $url, ?string $body, array $headers, int $timeout): array
    {
        $headers += ['Accept' => 'application/json'];
        if ($body !== null) {
            $headers += ['Content-Type' => 'application/json'];
        }
        $resp = $this->http->request($method, $url, $body, $headers, $timeout, 0);
        $status = (int)$resp['status'];
        if ($status === 0) {
            $isTimeout = (bool)preg_match('/time(d)?[ -]?out/i', (string)$resp['body']);
            throw new AiException($isTimeout ? 'timeout' : 'http_0', __('The AI provider could not be reached: %1', $this->excerpt((string)$resp['body'])));
        }
        if ($status < 200 || $status >= 300) {
            throw new AiException(
                'http_' . $status,
                __('The AI provider answered HTTP %1: %2', $status, $this->errorText((string)$resp['body'])),
                null,
                $status === 429 ? self::retryAfter((array)($resp['headers'] ?? [])) : null
            );
        }
        return ['status' => $status, 'body' => (string)$resp['body'], 'headers' => (array)($resp['headers'] ?? [])];
    }

    /**
     * Seconds until a rate limit resets, from `Retry-After` (seconds or IMF-fixdate HTTP date, RFC 9110 10.2.3 / 5.6.7) or else
     * `X-RateLimit-Reset` as a Unix time in milliseconds (OpenRouter, https://openrouter.ai/docs/api-reference/limits)
     * or seconds. Capped at RETRY_AFTER_MAX; a value that is missing, unreadable or in the past gives null.
     *
     * @param array<string,string> $headers
     */
    public static function retryAfter(array $headers, ?int $now = null): ?int
    {
        $now ??= time();
        $headers = array_change_key_case($headers, CASE_LOWER);
        $seconds = null;
        $ra = trim((string)($headers['retry-after'] ?? ''));
        if ($ra !== '') {
            if (ctype_digit($ra)) {
                $seconds = (int)min((float)$ra, self::RETRY_AFTER_MAX + 1);
            } elseif (preg_match('/^[A-Z][a-z]{2}, \d{2} [A-Z][a-z]{2} \d{4} \d{2}:\d{2}:\d{2} GMT$/', $ra) && ($t = strtotime($ra)) !== false) {
                $seconds = $t - $now;
            }
        }
        $reset = trim((string)($headers['x-ratelimit-reset'] ?? ''));
        if ($seconds === null && ctype_digit($reset)) {
            $v = (float)$reset;
            // 1e12 ms is 2001, 1e9 s is 2001: anything smaller is not a Unix time
            $seconds = $v >= 1e12 ? (int)ceil($v / 1000) - $now : ($v >= 1e9 ? (int)$v - $now : null);
        }
        return $seconds === null || $seconds < 0 ? null : min($seconds, self::RETRY_AFTER_MAX);
    }

    /** Request body; invalid UTF-8 in a prompt becomes U+FFFD instead of making json_encode() fail. */
    protected function encode(array $payload): string
    {
        return (string)json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    /** @return array<mixed> */
    protected function decode(string $body): array
    {
        $data = json_decode($body, true);
        if (!is_array($data)) {
            throw new AiException('bad_response', __('The AI provider answered with something that is not JSON.'));
        }
        return $data;
    }

    /** @return array<string,string> */
    protected function bearer(array $auth): array
    {
        return isset($auth['bearer']) && $auth['bearer'] !== '' ? ['Authorization' => 'Bearer ' . $auth['bearer']] : [];
    }

    protected function intOrNull(mixed $v): ?int
    {
        return is_numeric($v) ? (int)$v : null;
    }

    /**
     * An image URL a provider may be pointed at: https, at most 2048 characters, the authority only an ASCII DNS name
     * (letters, digits, hyphens, a TLD that starts with a letter, one trailing dot allowed) and an optional port. No
     * IP literal of any kind, no userinfo, no localhost / *.localhost, no "%" or "\" before the path (URL parsers
     * disagree on those: percent-encoded, IDN and fullwidth hosts, "\@" tricks), no backslash, whitespace, control
     * character, quote or angle bracket anywhere, no trailing newline (the D modifier: "$" is the true end).
     * ponytail: no DNS lookup; a public name that resolves to a private address still passes (the provider fetches
     * it from its own network, not ours).
     */
    public static function imageUrl(string $url): bool
    {
        if (strlen($url) > 2048
            || !preg_match('~^https://([^/?#]*)(?:[/?#][^\s\x00-\x1f\x7f"<>\\\\]*)?$~iD', $url, $m)
            || !preg_match('~^([a-z0-9.-]+)(?::(\d{1,5}))?$~iD', $m[1], $a) || (int)($a[2] ?? 443) > 65535) {
            return false;
        }
        $host = strtolower($a[1]);
        $host = str_ends_with($host, '.') ? substr($host, 0, -1) : $host;
        return (bool)preg_match('~^[a-z0-9-]+(\.[a-z0-9-]+)*\.[a-z][a-z0-9-]*$~', $host) && !str_ends_with($host, '.localhost');
    }

    /** Provider error message when the body is JSON with one, else the body as plain text; always short. */
    private function errorText(string $body): string
    {
        $data = json_decode($body, true);
        if (is_array($data)) {
            $err = $data['error'] ?? $data['message'] ?? $data['errors'][0] ?? null;
            $msg = is_array($err) ? ($err['message'] ?? null) : $err;
            if (is_string($msg) && $msg !== '') {
                return $this->excerpt($msg);
            }
        }
        return $this->excerpt($body);
    }

    private function excerpt(string $text): string
    {
        $text = trim((string)preg_replace('/\s+/', ' ', strip_tags($text)));
        return mb_strlen($text) > 200 ? mb_substr($text, 0, 200) . '…' : $text;
    }
}
