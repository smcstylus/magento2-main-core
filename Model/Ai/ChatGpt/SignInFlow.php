<?php
/**
 * SMCstylus_MainCore – "Sign in with ChatGPT": OAuth 2 authorization code + PKCE S256 + OIDC with OpenAI's dynamic client.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Ai\ChatGpt;

use Magento\Backend\Model\Auth\Session\Proxy as AuthSession;
use Magento\Framework\DataObject\IdentityGeneratorInterface;
use Magento\Framework\FlagManager;
use SMCstylus\MainCore\Model\Ai\AiException;

/**
 * start() gives the OpenAI page to open; OpenAI then sends the browser to 127.0.0.1:1455 (a page that does not load),
 * the admin pastes that address into complete(). The attempt (state, nonce, PKCE verifier) lives in the admin session
 * and is used once: complete() drops it whatever the outcome.
 */
class SignInFlow
{
    public const AUTHORIZE_URL = 'https://auth.openai.com/api/accounts/authorize';
    public const REVOKE_URL = 'https://auth.openai.com/api/accounts/oauth/revoke';
    public const REDIRECT_URI = 'http://127.0.0.1:1455/auth/callback';
    public const SCOPES = 'openid profile email offline_access resource.invoke chatgpt.tokens.use.direct';
    public const PLAN_SCOPE = 'chatgpt.tokens.use.direct';
    public const DYNAMIC_CLIENT = 'dynamic_agent_client';
    public const AGENT_NAME = 'SMCstylus MainCore';
    private const HOST_FLAG = 'smc_ai_chatgpt_host';
    private const PENDING_TTL = 600;

    public function __construct(
        private readonly TokenStore $store,
        private readonly Jwks $jwks,
        private readonly AuthSession $session,
        private readonly FlagManager $flags,
        private readonly IdentityGeneratorInterface $uuid
    ) {
    }

    /** The OpenAI authorize URL; the attempt is remembered in the admin session. */
    public function start(): string
    {
        $pending = [
            'state' => self::random(32),
            'nonce' => self::random(32),
            'verifier' => self::random(64),
            'client_id' => $this->store->clientId() ?? self::DYNAMIC_CLIENT,
            'created' => time(),
        ];
        $this->session->setSmcChatgptPending($pending);

        return self::AUTHORIZE_URL . '?' . http_build_query([
            'response_type' => 'code',
            'client_id' => $pending['client_id'],
            'redirect_uri' => self::REDIRECT_URI,
            'scope' => self::SCOPES,
            'code_challenge' => self::b64(hash('sha256', $pending['verifier'], true)),
            'code_challenge_method' => 'S256',
            'state' => $pending['state'],
            'nonce' => $pending['nonce'],
            'resource' => TokenStore::RESOURCE,
            'ext_agent_host_id' => 'urn:uuid:' . $this->hostId(),
            'agent_name_hint' => self::AGENT_NAME,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * Checks the pasted return address, exchanges the code, verifies the id_token and stores the tokens.
     *
     * @return string the account email
     * @throws AiException nothing is stored then
     */
    public function complete(string $pastedUrl): string
    {
        $pending = $this->session->getSmcChatgptPending();
        $this->session->unsSmcChatgptPending(); // single use, whatever happens below
        if (!is_array($pending) || (int)($pending['created'] ?? 0) + self::PENDING_TTL < time()) {
            throw $this->fail(__('No sign-in in progress. Click Connect with ChatGPT and start again.'));
        }
        $u = parse_url(trim($pastedUrl));
        if (!is_array($u) || ($u['scheme'] ?? '') !== 'http' || ($u['host'] ?? '') !== '127.0.0.1'
            || (int)($u['port'] ?? 0) !== 1455 || ($u['path'] ?? '') !== '/auth/callback') {
            throw $this->fail(__('Paste the whole address of the page OpenAI sent you to. It starts with %1', self::REDIRECT_URI));
        }
        parse_str($u['query'] ?? '', $q);
        $q = array_filter($q, 'is_string');
        if (($q['state'] ?? '') === '' || !hash_equals((string)$pending['state'], $q['state'])) {
            throw $this->fail(__('This address belongs to another sign-in attempt. Start again.'));
        }
        if (($q['error'] ?? '') !== '') {
            throw $this->fail(__('The sign-in was not completed: %1', mb_substr(strip_tags($q['error_description'] ?? $q['error']), 0, 200)));
        }
        if (($q['code'] ?? '') === '') {
            throw $this->fail(__('The address has no authorization code. Start again.'));
        }

        $clientId = ($q['client_id'] ?? '') !== '' ? $q['client_id'] : (string)$pending['client_id'];
        $t = $this->store->post(TokenStore::TOKEN_URL, [
            'grant_type' => 'authorization_code', 'client_id' => $clientId, 'code' => $q['code'],
            'code_verifier' => (string)$pending['verifier'], 'redirect_uri' => self::REDIRECT_URI, 'resource' => TokenStore::RESOURCE,
        ]);
        foreach (['access_token', 'refresh_token', 'id_token'] as $k) {
            if (!is_string($t[$k] ?? null) || $t[$k] === '') {
                throw new AiException('bad_response', __('ChatGPT sign-in answered without a token. Start again.'));
            }
        }
        if (is_string($t['client_id'] ?? null) && $t['client_id'] !== '') {
            $clientId = $t['client_id'];
        }
        $claims = $this->jwks->verify($t['id_token'], $clientId, (string)$pending['nonce']);
        $scopes = $this->grantedScopes($t, $q);
        if ($scopes !== null && !in_array(self::PLAN_SCOPE, $scopes, true)) {
            throw $this->fail(__('This account has no ChatGPT Plus, Pro or Go plan.'));
        }
        $email = is_string($claims['email'] ?? null) ? $claims['email'] : '';
        $this->store->save([
            'access_token' => $t['access_token'], 'refresh_token' => $t['refresh_token'],
            'expires_at' => TokenStore::expiresAt($t), 'email' => $email, 'client_id' => $clientId,
        ]);
        return $email;
    }

    /** Revokes the refresh token (an error is ignored: the tokens are forgotten anyway) and clears the store. */
    public function disconnect(): void
    {
        $r = $this->store->get();
        if (($r['refresh_token'] ?? '') !== '') {
            try {
                $this->store->post(self::REVOKE_URL, [
                    'token' => (string)$r['refresh_token'], 'token_type_hint' => 'refresh_token',
                    'client_id' => (string)($r['client_id'] ?? self::DYNAMIC_CLIENT),
                ]);
            } catch (\Throwable) {
                // nothing to do: OpenAI lets an unused token expire
            }
        }
        $this->store->clear();
    }

    /**
     * The granted scopes: the token answer may omit them when they equal the requested ones (RFC 6749 §5.1), so then
     * the callback's scope, then the access token's scp/scope claim; null when none of them says.
     *
     * @param array<mixed> $t token answer
     * @param array<string,string> $q callback query
     * @return list<string>|null
     */
    private function grantedScopes(array $t, array $q): ?array
    {
        $claims = Jwks::claims((string)$t['access_token']) ?? [];
        foreach ([$t['scope'] ?? null, $q['scope'] ?? null, $claims['scp'] ?? null, $claims['scope'] ?? null] as $s) {
            if (is_array($s)) {
                return array_values(array_filter($s, 'is_string'));
            }
            if (is_string($s) && trim($s) !== '') {
                return preg_split('/\s+/', trim($s));
            }
        }
        return null;
    }

    /** This installation's id, made once. */
    private function hostId(): string
    {
        $id = $this->flags->getFlagData(self::HOST_FLAG);
        if (!is_string($id) || $id === '') {
            $id = $this->uuid->generateId();
            $this->flags->saveFlag(self::HOST_FLAG, $id);
        }
        return $id;
    }

    private function fail(\Magento\Framework\Phrase $message): AiException
    {
        return new AiException('sign_in', $message);
    }

    private static function random(int $bytes): string
    {
        return self::b64(random_bytes($bytes));
    }

    private static function b64(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
