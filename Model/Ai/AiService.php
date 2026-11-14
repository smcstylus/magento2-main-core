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
use SMCstylus\MainCore\Model\Ai\Driver\AbstractDriver;

class AiService
{
    /** Largest data URI sent (base64 text, about 3.75 MB of image): bigger ones are dropped before the call. */
    public const DATA_URI_MAX = 5_000_000;

    /**
     * Largest total of all images of one request (characters of every data URI and URL together): the images that
     * would pass it are dropped before the call, in order. 15 MB keeps the whole request under 20 MB, the smallest
     * request cap among the vision providers (Gemini inline data).
     */
    public const IMAGES_MAX = 15_000_000;

    /** HTTP codes that mean "not with these images": the request is sent again with the next image set. */
    private const IMAGE_REFUSED = ['http_400', 'http_413', 'http_415', 'http_422'];

    /** Request too large: the embedded fallbacks would be larger still, so the next try is text only. */
    private const TOO_LARGE = 'http_413';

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
     * @param array{system?:string,temperature?:float|int,max_tokens?:int,reasoning?:'off'|'low'|'default',images?:list<string>,image_fallback?:list<string>,image_detail?:'low'|'high'|'auto'|'original'} $options
     *        reasoning is sent only to OpenRouter and Kilo Code; other providers ignore it. images, image_fallback: see generate()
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
     * $options['images']: https URLs (AbstractDriver::imageUrl(): an ASCII DNS name, no IP literal, userinfo,
     * localhost, "\\" or "%" before the path) and/or data:image/(png|jpeg|gif|webp);base64,... URIs; anything else is
     * dropped. They are sent only when the provider is marked vision in Providers, the model list does not mark the
     * model as text-only and the driver can use them (Gemini takes data URIs only).
     * $options['image_fallback']: data URIs matched to 'images' BY INDEX (fallback[i] is the embedded copy of
     * images[i]). A URL dropped before the call (refused by the check above, or not usable by the driver) is replaced
     * by its fallback. A data URI over DATA_URI_MAX bytes, and the images past IMAGES_MAX in all, are dropped.
     * When the provider rejects a request with images (HTTP 400/413/415/422):
     *  - 400/415/422 and some URL sent has a fallback: once more with each URL replaced by its fallback (a URL
     *    without one is left out);
     *  - then, and straight away after a 413 (a larger request would fail again): once more without images.
     * Each refused request is recorded in the call log as its own row (its HTTP status and image counts only).
     * vision=true only when every image the caller gave was sent, as itself or as its fallback (one dropped = false),
     * so vision=false tells the caller the answer did not see the whole set and it can use a text-only prompt.
     * $options['image_detail'] low|high|auto|original: the image detail (Codex ImageDetail), sent by the OpenAI driver
     * only (low = fewer tokens; original = the image as given, not resized).
     *
     * @param array{system?:string,temperature?:float|int,max_tokens?:int,reasoning?:'off'|'low'|'default',images?:list<string>,image_fallback?:list<string>,image_detail?:'low'|'high'|'auto'|'original'} $options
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
        $given = array_values((array)($options['images'] ?? []));
        $backup = array_values((array)($options['image_fallback'] ?? []));
        unset($options['images'], $options['image_fallback']);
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
            // One slot per image given: what is sent first, and what replaces it when the provider refuses URLs.
            $first = $later = [];
            $swap = false; // some URL sent first has a fallback
            if ($info['vision'] && ($entry['vision'] ?? true) !== false) {
                foreach ($given as $k => $image) {
                    $image = $this->image($image);
                    $fb = $this->image($backup[$k] ?? null);
                    $fb = $fb !== null && str_starts_with($fb, 'data:') ? $fb : null;
                    if ($image === null || ($info['driver'] === 'google' && !str_starts_with($image, 'data:'))) {
                        $image = $fb; // refused or unusable URL: its embedded copy, when the caller gave one
                    }
                    $isUrl = $image !== null && !str_starts_with($image, 'data:');
                    $swap = $swap || ($isUrl && $fb !== null);
                    $first[] = $image;
                    $later[] = $isUrl ? $fb : $image;
                }
            }
            // The image sets tried in turn while the provider refuses them: first, the fallbacks for the URLs, none.
            $tries = [$this->capped($first)];
            $retry = $swap ? $this->capped($later) : [];
            if ($retry !== []) {
                $tries[] = $retry;
            }
            if ($tries[0] !== []) {
                $tries[] = [];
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
            for ($i = 0;; $i++) {
                try {
                    $r = $attempt($tries[$i]);
                    break;
                } catch (AiException $e) {
                    // The model or the provider refused the images (text-only model, unreachable URL): next set, once.
                    if (!isset($tries[$i + 1]) || !in_array($e->errorCode, self::IMAGE_REFUSED, true)) {
                        throw $e;
                    }
                    $refused = count($tries[$i]);
                    if ($e->errorCode === self::TOO_LARGE) {
                        $i = count($tries) - 2; // the next try is the last one: no images
                    }
                    // The refused request gets its own row, counts only (no image data, no provider text).
                    $next = count($tries[$i + 1]);
                    $this->recorder->record($caller, $p, $m, $e->tokensIn, $e->tokensOut, $this->ms($start), $e->errorCode,
                        sprintf('Images refused (%d sent); sent again %s.', $refused, $next ? "with $next image(s), URLs replaced by their fallbacks" : 'without images'));
                    $start = hrtime(true);
                }
            }
            $sent = $tries[$i];
            $this->recorder->record($caller, $p, $m, $r['tokens_in'], $r['tokens_out'], $this->ms($start), 'ok', null);
            return ['text' => $r['text'], 'vision' => $sent !== [] && count($sent) === count($given) && ($r['vision'] ?? false)];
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

    /** The image if usable: an https URL that passes AbstractDriver::imageUrl(), or a data URI up to DATA_URI_MAX bytes. */
    private function image(mixed $image): ?string
    {
        $image = is_string($image) ? trim($image) : '';
        return AbstractDriver::imageUrl($image)
            || (strlen($image) <= self::DATA_URI_MAX && preg_match('#^data:image/(png|jpeg|gif|webp);base64,[A-Za-z0-9+/]+={0,2}$#', $image))
            ? $image : null;
    }

    /** @return list<string> the images without the empty slots, IMAGES_MAX bytes in all (one that would pass it is dropped, later smaller ones still fit) */
    private function capped(array $images): array
    {
        $out = [];
        $total = 0;
        foreach ($images as $image) {
            if ($image !== null && $total + strlen($image) <= self::IMAGES_MAX) {
                $out[] = $image;
                $total += strlen($image);
            }
        }
        return $out;
    }

    private function ms(int $start): int
    {
        return (int)((hrtime(true) - $start) / 1_000_000);
    }
}
