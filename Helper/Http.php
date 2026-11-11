<?php
/**
 * SMCstylus_MainCore – HTTP Helper.
 *
 * Lightweight wrapper over Magento's Curl client:
 *  • Safe GET/POST with sane defaults (timeouts, UA, gzip)
 *  • Optional retries with backoff
 *  • JSON helpers (decode with strict error handling)
 *
 * Security / Robustness:
 *  • Short default timeouts (connect=3s, response=7s)
 *  • Limited retry count, exponential backoff
 *  • Throws LocalizedException on transport/JSON errors when requested
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Helper;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\HTTP\Client\Curl;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\MainCore\Helper\Json as JsonHelper;
use SMCstylus\MainCore\Logger\LoggerManager;

class Http
{
    /** Default connect timeout (seconds). */
    private const DEFAULT_CONNECT_TIMEOUT = 3;

    /** Default overall timeout (seconds). */
    private const DEFAULT_TIMEOUT = 7;

    /** Default retries (0 = no retry). */
    private const DEFAULT_RETRIES = 1;

    /** Default backoff base (milliseconds). */
    private const DEFAULT_BACKOFF_MS = 200;

    /** Module UA token. */
    private const UA_TOKEN = 'SMCstylus-MainCore/1.27.0';

    private Curl $curl;
    private JsonHelper $json;
    private ?\Monolog\Logger $log = null;
    private string $baseUserAgent;

    /**
     * @param Curl                   $curl
     * @param JsonHelper             $json
     * @param StoreManagerInterface  $storeManager
     * @param LoggerManager          $loggerManager
     */
    public function __construct(
        Curl $curl,
        JsonHelper $json,
        StoreManagerInterface $storeManager,
        LoggerManager $loggerManager
    ) {
        $this->curl = $curl;
        $this->json = $json;
        $this->log  = $loggerManager->get('maincore');

        // Build a helpful UA with current base URL (no PII).
        $baseUrl = (string)$storeManager->getStore()->getBaseUrl();
        $this->baseUserAgent = sprintf('%s (+%s)', self::UA_TOKEN, $baseUrl);
    }

    /** GET */
    public function get(
        string $url,
        array $headers = [],
        int $timeout = self::DEFAULT_TIMEOUT,
        int $retries = self::DEFAULT_RETRIES
    ): array {
        return $this->request('GET', $url, null, $headers, $timeout, $retries);
    }

    /** POST JSON */
    public function postJson(
        string $url,
        array|object $payload,
        array $headers = [],
        int $timeout = self::DEFAULT_TIMEOUT,
        int $retries = self::DEFAULT_RETRIES
    ): array {
        $headers = ['Content-Type' => 'application/json'] + $headers;
        $body = $this->json->encode($payload);
        return $this->request('POST', $url, $body, $headers, $timeout, $retries);
    }

    /** GET JSON + decode */
    public function getJson(
        string $url,
        bool $throwOnJsonError = true,
        array $headers = [],
        int $timeout = self::DEFAULT_TIMEOUT,
        int $retries = self::DEFAULT_RETRIES
    ): mixed {
        $headers = ['Accept' => 'application/json'] + $headers;
        $resp = $this->get($url, $headers, $timeout, $retries);

        if ($resp['status'] < 200 || $resp['status'] >= 300) {
            $msg = __('HTTP %1 for %2', $resp['status'], $url);
            $this->log->warning('Http:getJson non-2xx', ['status' => $resp['status'], 'url' => $url]);
            if ($throwOnJsonError) {
                throw new LocalizedException($msg);
            }
            return null;
        }

        try {
            return $this->json->decode($resp['body']);
        } catch (\Throwable $e) {
            $this->log->error('Http:getJson decode failed', ['url' => $url, 'error' => $e->getMessage()]);
            if ($throwOnJsonError) {
                throw new LocalizedException(__('Invalid JSON from %1', $url));
            }
            return null;
        }
    }

    /**
     * Core request executor with retry & backoff.
     *
     * @param 'GET'|'POST'|'PUT'|'DELETE'|'PATCH' $method
     */
    public function request(
        string $method,
        string $url,
        ?string $body = null,
        array $headers = [],
        int $timeout = self::DEFAULT_TIMEOUT,
        int $retries = self::DEFAULT_RETRIES
    ): array {
        $attempt = 0;
        $maxAttempts = max(1, $retries + 1);
        $lastException = null;

        while ($attempt < $maxAttempts) {
            try {
                $attempt++;

                $this->configureClient($timeout);
                $this->applyHeaders($headers);

                switch (strtoupper($method)) {
                    case 'GET':
                        $this->curl->get($url);
                        break;

                    case 'POST':
                        $this->curl->post($url, $body ?? '');
                        break;

                    case 'PUT':
                        // Magento's Curl client has no put(): POST transport, PUT verb
                        $this->curl->setOption(CURLOPT_CUSTOMREQUEST, 'PUT');
                        $this->curl->post($url, $body ?? '');
                        break;

                    case 'DELETE':
                        // Nor delete(): GET transport (POST when there is a body), DELETE verb
                        $this->curl->setOption(CURLOPT_CUSTOMREQUEST, 'DELETE');
                        if ($body !== null && $body !== '') {
                            $this->curl->post($url, $body);
                        } else {
                            $this->curl->get($url);
                        }
                        break;

                    case 'PATCH':
                        // Emulate PATCH safely
                        $this->curl->setOption(CURLOPT_CUSTOMREQUEST, 'PATCH');
                        $this->curl->setOption(CURLOPT_POSTFIELDS, $body ?? '');
                        // Use POST transport channel
                        $this->curl->post($url, $body ?? '');
                        break;

                    default:
                        throw new LocalizedException(__('Unsupported HTTP method: %1', $method));
                }

                $status     = (int)$this->curl->getStatus();
                $respHeader = $this->normalizeHeaders($this->curl->getHeaders());
                $respBody   = (string)$this->curl->getBody();

                return [
                    'status'  => $status,
                    'body'    => $respBody,
                    'headers' => $respHeader,
                ];
            } catch (\Throwable $e) {
                $lastException = $e;

                if ($attempt >= $maxAttempts) {
                    $this->log->error('Http:request failed', [
                        'method' => $method, 'url' => $url, 'error' => $e->getMessage(), 'attempts' => $attempt
                    ]);
                    return [
                        'status'  => 0,
                        'body'    => $e->getMessage(),
                        'headers' => [],
                    ];
                }

                // Exponential backoff: 200ms, 400ms, 800ms, ...
                $sleepMs = self::DEFAULT_BACKOFF_MS * (2 ** ($attempt - 1));
                usleep($sleepMs * 1000);
            }
        }

        if ($lastException) {
            throw new LocalizedException(__($lastException->getMessage()));
        }

        return ['status' => 0, 'body' => '', 'headers' => []];
    }

    /**
     * Configure Curl client with sane defaults.
     */
    private function configureClient(int $timeout): void
    {
        // Magento Curl NU are reset(); curățăm header-ele și setăm din nou.
        if (method_exists($this->curl, 'setHeaders')) {
            $this->curl->setHeaders([]);
        }

        $this->curl->setTimeout(max(1, $timeout));
        // Replaces every option left by the previous request (a PATCH/PUT verb, a body);
        // the client has no setConnectTimeout(), so the connect timeout goes in as an option.
        // CURLOPT_ENCODING '' lets curl offer every encoding it supports and decode the body.
        $this->curl->setOptions([
            CURLOPT_CONNECTTIMEOUT => self::DEFAULT_CONNECT_TIMEOUT,
            CURLOPT_ENCODING       => '',
        ]);

        // UA
        $this->curl->addHeader('User-Agent', $this->baseUserAgent);
    }

    /**
     * Apply custom headers.
     *
     * @param array<string,string> $headers
     */
    private function applyHeaders(array $headers): void
    {
        foreach ($headers as $name => $value) {
            $n = $this->normalizeHeaderName($name);
            $this->curl->addHeader($n, (string)$value);
        }
    }

    /**
     * Normalize response headers to "Name" => "value" map.
     *
     * Repeated headers (e.g. Set-Cookie) arrive from Magento's Curl as arrays and are joined.
     *
     * @param array<int|string,string|string[]> $headers
     * @return array<string,string>
     */
    private function normalizeHeaders(array $headers): array
    {
        $out = [];
        foreach ($headers as $k => $v) {
            if (is_int($k)) {
                $line = (string)$v;
                $pos  = strpos($line, ':');
                if ($pos !== false) {
                    $name  = $this->normalizeHeaderName(substr($line, 0, $pos));
                    $value = trim(substr($line, $pos + 1));
                    $out[$name] = $value;
                }
                continue;
            }
            $out[$this->normalizeHeaderName((string)$k)] = is_array($v) ? implode(', ', $v) : (string)$v;
        }
        return $out;
    }

    /**
     * Make header names nice-looking (Title-Case).
     */
    private function normalizeHeaderName(string $name): string
    {
        $name = str_replace('_', '-', strtolower(trim($name)));
        return implode('-', array_map(static fn($p) => ucfirst($p), explode('-', $name)));
    }
}
