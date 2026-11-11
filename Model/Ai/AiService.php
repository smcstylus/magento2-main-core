<?php
/**
 * SMCstylus_MainCore – The one entry point other modules use to ask an AI provider for text.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Ai;

use SMCstylus\MainCore\Model\Ai\ChatGpt\TokenStore;

class AiService
{
    public function __construct(
        private readonly Settings $settings,
        private readonly Connector $connector,
        private readonly ModelStore $store,
        private readonly DriverPool $drivers,
        private readonly CallRecorder $recorder,
        private readonly AiModules $aiModules,
        private readonly TokenStore $tokens
    ) {
    }

    /**
     * @param array{system?:string,temperature?:float|int,max_tokens?:int,reasoning?:'off'|'low'|'default'} $options reasoning is
     *        sent only to OpenRouter and Kilo Code; other providers ignore it
     * @throws AiException every problem, with a code (see AiException)
     */
    public function generateText(
        string $caller,
        string $prompt,
        ?string $provider = null,
        ?string $model = null,
        array $options = []
    ): string {
        $start = hrtime(true);
        $p = $provider ?? $this->settings->defaultProvider() ?? '';
        $m = '';
        try {
            $this->guard($caller);
            $info = Providers::get($p) ?? throw new AiException('not_configured', __('No AI provider is configured.'));
            if (!$this->settings->isProviderEnabled($p)) {
                throw new AiException('provider_disabled', __('The AI provider "%1" is switched off.', $info['label']));
            }
            if (!$this->store->get($p)['connected']) {
                throw new AiException('not_connected', __('The AI provider "%1" is not connected.', $info['label']));
            }
            $m = $model ?? $this->settings->defaultModel($p)
                ?? throw new AiException('not_configured', __('No AI model is selected for "%1".', $info['label']));
            // The unfiltered list: "free models only" is a display filter and never blocks a call.
            $known = $this->connector->models($p, false);
            if ($known && !in_array($m, array_column($known, 'id'), true)) {
                throw new AiException('unknown_model', __('The model "%1" is not offered by "%2".', $m, $info['label']));
            }
            if ($this->connector->needsKey($p) && $this->settings->apiKey($p) === '') {
                throw new AiException('not_configured', __('The API key of "%1" is missing.', $info['label']));
            }
            $send = fn(): array => $this->drivers->get($info['driver'])->generate(
                $p,
                $this->settings->baseUrl($p),
                $this->connector->auth($p),
                $m,
                $prompt,
                $options
            );
            try {
                $r = $send();
            } catch (AiException $e) {
                // A ChatGPT token can be revoked before it expires: refresh once and send again.
                if ($e->errorCode !== 'http_401' || $p !== 'openai' || $this->settings->authMethod('openai') !== 'chatgpt') {
                    throw $e;
                }
                $this->tokens->forceRefresh();
                $r = $send();
            }
            $this->recorder->record($caller, $p, $m, $r['tokens_in'], $r['tokens_out'], $this->ms($start), 'ok', null);
            return $r['text'];
        } catch (\Throwable $e) {
            if (!$e instanceof AiException) {
                // The raw message can carry URLs with keys: store and show a fixed text only.
                $text = 'Unexpected error: ' . get_class($e);
                // LocalizedException only chains an \Exception, never an \Error.
                $e = new AiException('bad_response', __($text), $e instanceof \Exception ? $e : null);
            }
            $this->recorder->record($caller, $p, $m, null, null, $this->ms($start), $e->errorCode, $e->getMessage());
            throw $e;
        }
    }

    /** Never throws. */
    public function isAvailable(string $caller, ?string $provider = null): bool
    {
        try {
            $this->guard($caller);
            $p = $provider ?? $this->settings->defaultProvider();
            return $p !== null && Providers::get($p) !== null && $this->settings->isProviderEnabled($p)
                && $this->store->get($p)['connected'];
        } catch (\Throwable) {
            return false;
        }
    }

    /** @return list<array{code:string,label:string,enabled:bool,connected:bool}> */
    public function listProviders(): array
    {
        $out = [];
        foreach (Providers::all() as $code => $info) {
            $out[] = [
                'code' => $code,
                'label' => $info['label'],
                'enabled' => $this->settings->isProviderEnabled($code),
                'connected' => $this->store->get($code)['connected'],
            ];
        }
        return $out;
    }

    /** @return list<array{id:string,label:string,free:bool}> */
    public function listModels(string $provider): array
    {
        return Providers::get($provider) === null ? [] : $this->connector->models($provider);
    }

    /** AI on; caller is an enabled SMCstylus module that declares AI use and is switched on in the settings. */
    private function guard(string $caller): void
    {
        if (!$this->settings->isEnabled()) {
            throw new AiException('disabled', __('AI connectors are switched off.'));
        }
        if (!$this->aiModules->uses($caller) || !$this->settings->isModuleAllowed($caller)) {
            throw new AiException('not_allowed', __('The module "%1" may not use the AI connectors.', $caller));
        }
    }

    private function ms(int $start): int
    {
        return (int)((hrtime(true) - $start) / 1_000_000);
    }
}
