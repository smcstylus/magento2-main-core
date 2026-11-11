<?php
/**
 * SMCstylus_MainCore – Verifies the ChatGPT sign-in id_token (RS256) against OpenAI's published keys.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Ai\ChatGpt;

use SMCstylus\MainCore\Helper\Http;
use SMCstylus\MainCore\Model\Ai\AiException;

class Jwks
{
    public const URL = 'https://auth.openai.com/.well-known/jwks.json';
    public const ISSUER = 'https://auth.openai.com';
    private const SKEW = 60;

    public function __construct(private readonly Http $http)
    {
    }

    /**
     * Signature (RS256 only, key by kid), issuer, audience, expiry (60 s skew) and nonce.
     *
     * @return array<string,mixed> the claims
     * @throws AiException
     */
    public function verify(string $idToken, string $clientId, string $nonce): array
    {
        $parts = explode('.', $idToken);
        if (count($parts) !== 3) {
            throw $this->fail('malformed');
        }
        $header = json_decode((string)self::unb64($parts[0]), true);
        $claims = json_decode((string)self::unb64($parts[1]), true);
        $sig = self::unb64($parts[2]);
        // alg is pinned: "none" and HS* (a public key used as an HMAC secret) are refused.
        if (!is_array($header) || !is_array($claims) || !$sig || ($header['alg'] ?? null) !== 'RS256' || !is_string($header['kid'] ?? null)) {
            throw $this->fail('malformed');
        }
        $pem = $this->pem($header['kid']);
        $key = openssl_pkey_get_public($pem);
        if ($key === false || openssl_verify($parts[0] . '.' . $parts[1], $sig, $key, OPENSSL_ALGO_SHA256) !== 1) {
            throw $this->fail('signature');
        }
        if (($claims['iss'] ?? null) !== self::ISSUER) {
            throw $this->fail('issuer');
        }
        if (!in_array($clientId, (array)($claims['aud'] ?? []), true)) {
            throw $this->fail('audience');
        }
        if (!is_int($claims['exp'] ?? null) || $claims['exp'] + self::SKEW < time()) {
            throw $this->fail('expired');
        }
        if (!is_string($claims['nonce'] ?? null) || !hash_equals($nonce, $claims['nonce'])) {
            throw $this->fail('nonce');
        }
        return $claims;
    }

    /** The payload of a JWT, NOT verified: only for hints (scope, expiry) of a token that came straight from OpenAI over TLS. */
    public static function claims(string $jwt): ?array
    {
        $parts = explode('.', $jwt);
        $c = count($parts) === 3 ? json_decode((string)self::unb64($parts[1]), true) : null;
        return is_array($c) ? $c : null;
    }

    /** The PEM of the RSA key with this kid (fetched each time: it is used once per sign-in). */
    private function pem(string $kid): string
    {
        $resp = $this->http->request('GET', self::URL, null, ['Accept' => 'application/json'], 10, 1);
        $keys = (int)$resp['status'] === 200 ? (json_decode((string)$resp['body'], true)['keys'] ?? null) : null;
        if (!is_array($keys)) {
            throw new AiException('bad_response', __('The ChatGPT signing keys could not be read. Try again.'));
        }
        foreach ($keys as $k) {
            if (is_array($k) && ($k['kid'] ?? null) === $kid && ($k['kty'] ?? null) === 'RSA'
                && is_string($k['n'] ?? null) && is_string($k['e'] ?? null)) {
                // SubjectPublicKeyInfo { rsaEncryption OID + NULL, BIT STRING { RSAPublicKey { n, e } } }
                $rsa = self::der(0x30, self::derInt((string)self::unb64($k['n'])) . self::derInt((string)self::unb64($k['e'])));
                $spki = self::der(0x30, self::der(0x30, "\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00") . self::der(0x03, "\x00" . $rsa));
                return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($spki), 64, "\n") . "-----END PUBLIC KEY-----\n";
            }
        }
        throw $this->fail('unknown key');
    }

    private static function der(int $tag, string $body): string
    {
        $n = strlen($body);
        $len = $n < 128 ? chr($n) : (static function (int $n): string {
            $b = ltrim(pack('N', $n), "\0");
            return chr(0x80 | strlen($b)) . $b;
        })($n);
        return chr($tag) . $len . $body;
    }

    /** Unsigned big-endian integer as DER INTEGER (a leading 0 keeps it positive). */
    private static function derInt(string $bytes): string
    {
        $bytes = ltrim($bytes, "\0");
        return self::der(0x02, ($bytes === '' || ord($bytes[0]) > 127 ? "\0" : '') . $bytes);
    }

    private static function unb64(string $s): ?string
    {
        $d = base64_decode(strtr($s, '-_', '+/') . str_repeat('=', (4 - strlen($s) % 4) % 4), true);
        return $d === false ? null : $d;
    }

    private function fail(string $what): AiException
    {
        return new AiException('bad_response', __('The ChatGPT sign-in could not be verified (%1). Start again.', $what));
    }
}
