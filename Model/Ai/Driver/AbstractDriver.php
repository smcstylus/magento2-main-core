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
            throw new AiException('http_' . $status, __('The AI provider answered HTTP %1: %2', $status, $this->errorText((string)$resp['body'])));
        }
        return ['status' => $status, 'body' => (string)$resp['body'], 'headers' => (array)($resp['headers'] ?? [])];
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
