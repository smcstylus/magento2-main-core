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
    /** Largest data URI sent (base64 text, about 3.75 MB of image): bigger ones are dropped before the call. */
    public const DATA_URI_MAX = 5_000_000;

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
     * @param array{system?:string,temperature?:float|int,max_tokens?:int,reasoning?:'off'|'low'|'default',images?:list<string>,image_detail?:'low'|'high'|'auto'} $options
     *        reasoning is sent only to OpenRouter and Kilo Code; other providers ignore it. images: see generate()
     * @throws AiException every problem, with a code (see AiException)
     */
    public function generateText(
        string $caller,
        string $prompt,
        ?string $provider = null,
        ?string $model = null,
        array $options = []
    ): string {
        return $this->generate($caller, $prompt, $provider, $model, $options)['text'];
    }

    /**
     * generateText() that also says whether the model saw the images.
     *
     * $options['images']: http(s) URLs and/or data:image/(png|jpeg|gif|webp);base64,... URIs; anything else is dropped.
     * They are sent only when the provider is marked vision in Providers, the model list does not mark the model as
     * text-only and the driver can use them (Gemini and the ChatGPT subscription take data URIs only). When the
     * provider rejects a request with images (HTTP 400/413/415/422), the prompt is sent once more without them. A data URI
     * over DATA_URI_MAX bytes is dropped before the call (providers cap the request size; 5 MB per image at Anthropic).
     * vision=false means the answer came from the text alone, so the caller can fall back to a text-only prompt.
     * $options['image_detail'] low|high|auto: the image detail, sent by the OpenAI driver only (low = fewer tokens).
     *
     * @param array{system?:string,temperature?:float|int,max_tokens?:int,reasoning?:'off'|'low'|'default',images?:list<string>,image_detail?:'low'|'high'|'auto'} $options
     * @return array{text:string,vision:bool}
     * @throws AiException every problem, with a code (see AiException)
     */
    public function generate(
        string $caller,
        string $prompt,
        ?string $provider = null,
        ?string $model = null,
        array $options = []
    ): array {
        $start = hrtime(true);
        $p = $provider ?? $this->settings->defaultProvider() ?? '';
        $m = '';
        $images = $this->images($options['images'] ?? []);
        unset($options['images']);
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
            $entry = array_values(array_filter($known, static fn(array $k): bool => $k['id'] === $m))[0] ?? [];
            if (!$info['vision'] || ($entry['vision'] ?? true) === false) {
                $images = [];
            }
            if (isset($entry['efforts'])) {
                $options['efforts'] = $entry['efforts']; // the reasoning levels the model lists (ChatGPT catalogue)
            }
            $send = fn(array $imgs): array => $this->drivers->get($info['driver'])->generate(
                $p,
                $this->settings->baseUrl($p),
                $this->connector->auth($p),
                $m,
                $prompt,
                $imgs ? ['images' => $imgs] + $options : $options
            );
            $attempt = function (array $imgs) use ($send, $p): array {
                try {
                    return $send($imgs);
                } catch (AiException $e) {
                    // A ChatGPT token can be revoked before it expires: refresh once and send again.
                    if ($e->errorCode !== 'http_401' || $p !== 'openai' || $this->settings->authMethod('openai') !== 'chatgpt') {
                        throw $e;
                    }
                    $this->tokens->forceRefresh();
                    return $send($imgs);
                }
            };
            try {
                $r = $attempt($images);
            } catch (AiException $e) {
                // The model or the provider refused the images (text-only model, unreachable URL): text alone, once.
                if ($images === [] || !in_array($e->errorCode, ['http_400', 'http_413', 'http_415', 'http_422'], true)) {
                    throw $e;
                }
                $images = [];
                $r = $attempt([]);
            }
            $this->recorder->record($caller, $p, $m, $r['tokens_in'], $r['tokens_out'], $this->ms($start), 'ok', null);
            return ['text' => $r['text'], 'vision' => $images !== [] && ($r['vision'] ?? false)];
        } catch (\Throwable $e) {
            if (!$e instanceof AiException) {
                // The raw message can carry URLs with keys: store and show a fixed text only.
                $text = 'Unexpected error: ' . get_class($e);
                // LocalizedException only chains an \Exception, never an \Error.
                $e = new AiException('bad_response', __($text), $e instanceof \Exception ? $e : null);
            }
            $this->recorder->record($caller, $p, $m, $e->tokensIn, $e->tokensOut, $this->ms($start), $e->errorCode, $e->getMessage());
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

    /** @return list<string> the usable images; URLs up to 2048 characters, data URIs up to DATA_URI_MAX bytes */
    private function images(mixed $images): array
    {
        $out = [];
        foreach ((array)$images as $image) {
            $image = is_string($image) ? trim($image) : '';
            if ((strlen($image) <= 2048 && preg_match('#^https?://[^\s"<>]+$#i', $image))
                || (strlen($image) <= self::DATA_URI_MAX && preg_match('#^data:image/(png|jpeg|gif|webp);base64,[A-Za-z0-9+/]+={0,2}$#', $image))) {
                $out[] = $image;
            }
        }
        return $out;
    }

    private function ms(int $start): int
    {
        return (int)((hrtime(true) - $start) / 1_000_000);
    }
}
