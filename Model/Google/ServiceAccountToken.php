<?php
/**
 * SMCstylus_MainCore – Google OAuth access token from a service-account key.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Google;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\HTTP\Client\CurlFactory;

/**
 * Service-account JWT (RS256, openssl) exchanged for an access token at Google's token endpoint, cached until 5 minutes
 * before Google's expires_in (3600 s when missing); fresh() skips the cached one (a revoked key shows at once).
 * A fresh Curl per request (the shared DI Curl could carry another service's Authorization header), connect timeout
 * 8 s, total 30 s. Nothing secret is logged, returned or put into an exception message: every error has a fixed text.
 */
class ServiceAccountToken
{
    public const TOKEN_URL = 'https://oauth2.googleapis.com/token';
    /** Cache tag of the tokens; clean it when a key changes. */
    public const CACHE_TAG = 'SMC_GOOGLE_TOKEN';
    /** Seconds before Google's expiry at which a cached token is dropped. */
    private const MARGIN = 300;

    public function __construct(
        private readonly CurlFactory $curlFactory,
        private readonly CacheInterface $cache
    ) {
    }

    /**
     * @param array{client_email?:string,private_key?:string} $credentials the decoded service-account JSON key
     * @param string $scope one OAuth scope, or several separated by spaces
     * @throws LocalizedException fixed texts only
     */
    public function get(array $credentials, string $scope): string
    {
        return $this->token($credentials, $scope, true);
    }

    /**
     * A new token from Google whatever is cached (connection tests); it then replaces the cached one.
     *
     * @param array{client_email?:string,private_key?:string} $credentials
     * @param string $scope
     * @throws LocalizedException fixed texts only
     */
    public function fresh(array $credentials, string $scope): string
    {
        return $this->token($credentials, $scope, false);
    }

    /**
     * @throws LocalizedException fixed texts only
     */
    private function token(array $credentials, string $scope, bool $useCache): string
    {
        $email = (string)($credentials['client_email'] ?? '');
        $privateKey = (string)($credentials['private_key'] ?? '');
        if ($email === '' || $privateKey === '' || trim($scope) === '') {
            throw new LocalizedException(__('The Google service account key is missing or not valid.'));
        }
        $cacheKey = 'smc_google_token_' . sha1($email . $scope);
        $cached = $useCache ? $this->cache->load($cacheKey) : false;
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }
        $now = time();
        $signing = $this->b64((string)json_encode(['alg' => 'RS256', 'typ' => 'JWT']))
            . '.' . $this->b64((string)json_encode([
                'iss' => $email, 'scope' => $scope, 'aud' => self::TOKEN_URL, 'iat' => $now, 'exp' => $now + 3600,
            ]));
        $signature = '';
        $pk = @openssl_pkey_get_private($privateKey);
        if ($pk === false || !openssl_sign($signing, $signature, $pk, OPENSSL_ALGO_SHA256)) {
            throw new LocalizedException(__('The Google service account private key is not valid.'));
        }
        try {
            $curl = $this->curlFactory->create();
            $curl->setTimeout(30);
            $curl->setOption(CURLOPT_CONNECTTIMEOUT, 8);
            $curl->setHeaders(['Content-Type' => 'application/x-www-form-urlencoded']);
            $curl->post(self::TOKEN_URL, [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $signing . '.' . $this->b64($signature),
            ]);
            $status = (int)$curl->getStatus();
            $body = (string)$curl->getBody();
        } catch (\Throwable) {
            throw new LocalizedException(__('Google could not be reached.'));
        }
        $data = json_decode($body, true);
        $data = is_array($data) ? $data : [];
        if ($status !== 200) {
            // Google's error code (e.g. invalid_grant) is a short fixed word, safe to show; its description is not kept.
            $code = is_string($data['error'] ?? null) && preg_match('/^[a-z_]{1,40}$/', $data['error']) ? $data['error'] : '-';
            throw new LocalizedException(__('Google refused the service account key (HTTP %1, %2).', $status, $code));
        }
        $token = (string)($data['access_token'] ?? '');
        if ($token === '') {
            throw new LocalizedException(__('Google did not return an access token.'));
        }
        $ttl = min(3600, (int)($data['expires_in'] ?? 3600)) - self::MARGIN;
        if ($ttl > 0) {
            $this->cache->save($token, $cacheKey, [self::CACHE_TAG], $ttl);
        } else {
            $this->cache->remove($cacheKey);
        }
        return $token;
    }

    private function b64(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }
}
