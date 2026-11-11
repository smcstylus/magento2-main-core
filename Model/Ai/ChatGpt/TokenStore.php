<?php
/**
 * SMCstylus_MainCore – Keeps the ChatGPT sign-in tokens encrypted in a flag and refreshes them before they expire.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Ai\ChatGpt;

use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\FlagManager;
use Magento\Framework\Lock\LockManagerInterface;
use SMCstylus\MainCore\Helper\Http;
use SMCstylus\MainCore\Logger\LoggerManager;
use SMCstylus\MainCore\Model\Ai\AiException;

/**
 * One record: access_token, refresh_token, expires_at, email, client_id (+ reconnect when OpenAI ended the session).
 * A flag, not core_config_data, so a refresh never cleans the config cache.
 */
class TokenStore
{
    public const FLAG = 'smc_ai_chatgpt_tokens';
    public const TOKEN_URL = 'https://auth.openai.com/api/accounts/oauth/token';
    public const RESOURCE = 'https://api.openai.com/v1';

    /** Refresh when the access token has less than this left. */
    private const REFRESH_BEFORE = 300;

    /** Refresh answers after which only a new sign-in helps. */
    private const TERMINAL = ['invalid_grant', 'refresh_token_reused', 'invalid_client', 'invalid_refresh_token',
        'token_expired', 'refresh_token_expired', 'refresh_token_invalidated'];

    public function __construct(
        private readonly FlagManager $flags,
        private readonly EncryptorInterface $encryptor,
        private readonly LockManagerInterface $locks,
        private readonly Http $http,
        private readonly LoggerManager $logger
    ) {
    }

    /** @param array<string,mixed> $record */
    public function save(array $record): void
    {
        $this->flags->saveFlag(self::FLAG, $this->encryptor->encrypt((string)json_encode($record)));
    }

    /** @return array<string,mixed> */
    public function get(): array
    {
        $raw = $this->flags->getFlagData(self::FLAG);
        $data = is_string($raw) && $raw !== '' ? json_decode($this->encryptor->decrypt($raw), true) : null;
        return is_array($data) ? $data : [];
    }

    /** A valid access token, refreshed first when it is about to expire. */
    public function accessToken(): string
    {
        $r = $this->get();
        $this->assertConnected($r);
        if ((int)($r['expires_at'] ?? 0) - time() >= self::REFRESH_BEFORE) {
            return (string)$r['access_token'];
        }
        return $this->refresh(false);
    }

    /** After a 401: a new access token even if the stored one looks valid. */
    public function forceRefresh(): void
    {
        $this->assertConnected($this->get());
        $this->refresh(true);
    }

    public function email(): ?string
    {
        $r = $this->get();
        return ($r['access_token'] ?? '') !== '' && is_string($r['email'] ?? null) ? $r['email'] : null;
    }

    public function needsReconnect(): bool
    {
        return (bool)($this->get()['reconnect'] ?? false);
    }

    /** The client id OpenAI issued; kept across sign-outs, for reconnecting. */
    public function clientId(): ?string
    {
        $id = $this->get()['client_id'] ?? null;
        return is_string($id) && $id !== '' ? $id : null;
    }

    /** Forgets the tokens, keeps the client id. */
    public function clear(bool $reconnect = false): void
    {
        $id = $this->clientId();
        $this->save(array_filter(['client_id' => $id, 'reconnect' => $reconnect ?: null]));
    }

    /**
     * Form POST to an auth.openai.com endpoint; non-2xx becomes an AiException whose code is OpenAI's error code.
     *
     * @param array<string,string> $fields
     * @return array<mixed>
     */
    public function post(string $url, array $fields): array
    {
        $resp = $this->http->request('POST', $url, http_build_query($fields, '', '&', PHP_QUERY_RFC3986), [
            'Content-Type' => 'application/x-www-form-urlencoded', 'Accept' => 'application/json',
        ], 20, 0);
        $status = (int)$resp['status'];
        $data = json_decode((string)$resp['body'], true);
        if ($status >= 200 && $status < 300 && is_array($data)) {
            return $data;
        }
        // The body may hold tokens (a truncated 200) and is never shown; only OpenAI's error code and description are.
        $err = is_array($data) ? ($data['error'] ?? null) : null;
        $code = is_string($err) ? $err : (is_array($err) && is_string($err['code'] ?? null) ? $err['code'] : 'http_' . $status);
        $text = is_array($data) ? ($data['error_description'] ?? (is_array($err) ? ($err['message'] ?? '') : '')) : '';
        $text = is_string($text) && $text !== '' ? mb_substr(strip_tags($text), 0, 200) : 'HTTP ' . $status;
        throw new AiException($code, __('ChatGPT sign-in answered: %1', $text));
    }

    /**
     * When a token answer expires: expires_in, else the access token's own exp, else in an hour.
     *
     * @param array<mixed> $t
     */
    public static function expiresAt(array $t): int
    {
        if (is_numeric($t['expires_in'] ?? null) && (int)$t['expires_in'] > 0) {
            return time() + (int)$t['expires_in'];
        }
        $exp = Jwks::claims((string)($t['access_token'] ?? ''))['exp'] ?? null;
        return is_int($exp) ? $exp : time() + 3600;
    }

    /** @param array<string,mixed> $r */
    private function assertConnected(array $r): void
    {
        if (($r['access_token'] ?? '') !== '') {
            return;
        }
        throw !empty($r['reconnect'])
            ? new AiException('reconnect_required', __('The ChatGPT session ended. Connect with ChatGPT again in the AI settings.'))
            : new AiException('not_connected', __('ChatGPT is not connected. Connect with ChatGPT in the AI settings.'));
    }

    /** One refresh at a time: refresh tokens rotate, and a reused one ends the session. */
    private function refresh(bool $force): string
    {
        if (!$this->locks->lock(self::FLAG, 15)) {
            throw new AiException('timeout', __('The ChatGPT token is being refreshed. Try again in a moment.'));
        }
        try {
            $r = $this->get(); // another request may have refreshed while this one waited
            $this->assertConnected($r);
            if (!$force && (int)($r['expires_at'] ?? 0) - time() >= self::REFRESH_BEFORE) {
                return (string)$r['access_token'];
            }
            try {
                $t = $this->post(self::TOKEN_URL, [
                    'grant_type' => 'refresh_token', 'client_id' => (string)($r['client_id'] ?? SignInFlow::DYNAMIC_CLIENT),
                    'refresh_token' => (string)$r['refresh_token'], 'resource' => self::RESOURCE,
                ]);
            } catch (AiException $e) {
                if (in_array($e->errorCode, self::TERMINAL, true)) {
                    $this->clear(true);
                    $this->logger->getAiLogger()->warning('ChatGPT session ended on refresh: ' . $e->errorCode);
                    throw new AiException('reconnect_required', __('The ChatGPT session ended. Connect with ChatGPT again in the AI settings.'), $e);
                }
                throw $e;
            }
            if (!is_string($t['access_token'] ?? null) || $t['access_token'] === '') {
                throw new AiException('bad_response', __('ChatGPT sign-in answered without a token.'));
            }
            $r['access_token'] = $t['access_token'];
            $r['refresh_token'] = is_string($t['refresh_token'] ?? null) && $t['refresh_token'] !== '' ? $t['refresh_token'] : $r['refresh_token'];
            $r['expires_at'] = self::expiresAt($t);
            $this->save($r);
            return $r['access_token'];
        } finally {
            $this->locks->unlock(self::FLAG);
        }
    }
}
