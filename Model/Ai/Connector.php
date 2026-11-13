<?php
/**
 * SMCstylus_MainCore – Checks a provider's connection by listing its models, keeps the result and the list, and builds the auth a driver needs.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Ai;

use SMCstylus\MainCore\Logger\LoggerManager;
use SMCstylus\MainCore\Model\Ai\ChatGpt\TokenStore;

class Connector
{
    /** A stored list older than this is refreshed (once) before it is used. */
    private const STALE_AFTER = 3600;

    public function __construct(
        private readonly Settings $settings,
        private readonly ModelStore $store,
        private readonly DriverPool $drivers,
        private readonly LoggerManager $logger,
        private readonly TokenStore $tokens
    ) {
    }

    /**
     * Lists the provider's models and stores the outcome. A failure keeps the previous list; a transient one keeps a
     * connected provider connected.
     *
     * @return array{connected:bool,reason:string,checked_at:int,models:list<array{id:string,label:string,free:bool}>}
     */
    public function check(string $provider): array
    {
        $state = $this->store->get($provider);
        $state['checked_at'] = time();
        $info = Providers::get($provider);
        try {
            if ($info === null) {
                throw new AiException('not_configured', __('Unknown AI provider "%1".', $provider));
            }
            if ($this->needsKey($provider) && $this->settings->apiKey($provider) === '') {
                throw new AiException('not_configured', __('API key missing'));
            }
            $state['models'] = $this->drivers->get($info['driver'])
                ->listModels($provider, $this->settings->baseUrl($provider), $this->auth($provider));
            $state['connected'] = true;
            $state['reason'] = '';
        } catch (\Throwable $e) {
            $reason = mb_scrub($e->getMessage(), 'UTF-8'); // provider text may not be valid UTF-8
            // A connected provider stays connected through a transient failure (timeout, unreachable, 429, 5xx);
            // anything else (401/403/404, missing key, bad answer) switches it off.
            if (($state['connected'] ?? false) && $e instanceof AiException && $this->isTransient($e->errorCode)) {
                $reason = __('Last check failed: %1', $reason)->render();
            } else {
                $state['connected'] = false;
            }
            $state['reason'] = mb_substr($reason, 0, 300);
        }
        try {
            $this->store->save($provider, $state);
        } catch (\Throwable $e) {
            // The answer is still returned; only the memory of it is lost. check() never throws.
            $this->logger->getAiLogger()->warning('AI state of ' . $provider . ' could not be stored: ' . get_class($e));
        }
        return $state;
    }

    /** @return array{bearer?:string,api_key?:string,chatgpt?:true} chatgpt: the driver uses the subscription request shape */
    public function auth(string $provider): array
    {
        if ($provider === 'openai' && $this->settings->authMethod('openai') === 'chatgpt') {
            return ['bearer' => $this->tokens->accessToken(), 'chatgpt' => true]; // refreshed first when about to expire
        }
        $key = $this->settings->apiKey($provider);
        if ($key === '') {
            return [];
        }
        return in_array($provider, ['anthropic', 'google'], true) ? ['api_key' => $key] : ['bearer' => $key];
    }

    /**
     * The stored list (refreshed once when older than an hour; a failed refresh keeps the old list).
     *
     * @return list<array{id:string,label:string,free:bool}>
     */
    public function models(string $provider, bool $applyFreeFilter = true): array
    {
        $state = $this->store->get($provider);
        $info = Providers::get($provider);
        $keyMissing = $info !== null && $this->needsKey($provider) && $this->settings->apiKey($provider) === '';
        if ($state['checked_at'] < time() - self::STALE_AFTER && $this->settings->isProviderEnabled($provider) && !$keyMissing) {
            $state = $this->check($provider);
        }
        $models = $state['models'];
        if ($applyFreeFilter && $this->settings->freeOnly($provider)) {
            $models = array_values(array_filter($models, static fn(array $m): bool => $m['free']));
        }
        return $models;
    }

    private function isTransient(string $code): bool
    {
        return in_array($code, ['timeout', 'http_0', 'http_429'], true) || preg_match('/^http_5\d\d$/', $code) === 1;
    }

    /** Whether the provider cannot work without an API key (Ollama's is optional; ChatGPT sign-in uses its own token). */
    public function needsKey(string $provider): bool
    {
        return in_array('api_key', Providers::get($provider)['fields'] ?? [], true) && $provider !== 'ollama'
            && !($provider === 'openai' && $this->settings->authMethod('openai') === 'chatgpt');
    }
}
