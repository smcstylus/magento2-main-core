<?php
/**
 * SMCstylus_MainCore – The AI providers a store can connect to, in admin order.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Ai;

class Providers
{
    /**
     * driver: openai_compatible | openai | anthropic | google | ollama | cloudflare.
     * fields: the settings the admin form shows for the provider (api_key | base_url | account_id | auth_method).
     * free_filter: the provider's model list marks free models, so "Free models only" makes sense.
     * vision: the driver sends images in this provider's documented format (checked 2026-11-13); a model the list marks
     * as text-only, or one that rejects the images, still gets the prompt without them.
     *
     * @return array<string,array{label:string,driver:string,base_url:string,fields:list<string>,free_filter:bool,credentials_url:string,vision:bool}>
     */
    public static function all(): array
    {
        $key = ['api_key', 'base_url'];
        return [
            'openai' => self::row('OpenAI', 'openai', 'https://api.openai.com/v1', ['auth_method', 'api_key', 'base_url'], false, 'https://platform.openai.com/api-keys', true),
            'anthropic' => self::row('Anthropic Claude', 'anthropic', 'https://api.anthropic.com/v1', $key, false, 'https://console.anthropic.com/settings/keys', true),
            'google' => self::row('Google Gemini', 'google', 'https://generativelanguage.googleapis.com/v1beta', $key, false, 'https://aistudio.google.com/apikey', true),
            'deepseek' => self::row('DeepSeek', 'openai_compatible', 'https://api.deepseek.com/v1', $key, false, 'https://platform.deepseek.com/api_keys'),
            'mistral' => self::row('Mistral', 'openai_compatible', 'https://api.mistral.ai/v1', $key, false, 'https://console.mistral.ai/api-keys'),
            'xai' => self::row('xAI Grok', 'openai_compatible', 'https://api.x.ai/v1', $key, false, 'https://console.x.ai'),
            'openrouter' => self::row('OpenRouter', 'openai_compatible', 'https://openrouter.ai/api/v1', $key, true, 'https://openrouter.ai/keys', true),
            'kilocode' => self::row('Kilo Code Gateway', 'openai_compatible', 'https://api.kilo.ai/api/gateway', $key, true, 'https://app.kilo.ai'),
            'opencode' => self::row('OpenCode Zen/Go', 'openai_compatible', 'https://opencode.ai/zen/go/v1', $key, false, 'https://opencode.ai/auth'),
            'minimax' => self::row('MiniMax', 'openai_compatible', 'https://api.minimax.io/v1', $key, false, 'https://platform.minimax.io'),
            'nvidia' => self::row('NVIDIA NIM', 'openai_compatible', 'https://integrate.api.nvidia.com/v1', $key, false, 'https://build.nvidia.com/settings/api-keys'),
            'cloudflare' => self::row('Cloudflare Workers AI', 'cloudflare', 'https://api.cloudflare.com/client/v4/accounts/{account_id}/ai/v1', ['api_key', 'account_id', 'base_url'], false, 'https://dash.cloudflare.com/profile/api-tokens'),
            'vercel' => self::row('Vercel AI Gateway', 'openai_compatible', 'https://ai-gateway.vercel.sh/v1', $key, false, 'https://vercel.com/dashboard/ai-gateway'),
            'xiaomi' => self::row('Xiaomi MiMo', 'openai_compatible', 'https://api.xiaomimimo.com/v1', $key, false, 'https://platform.xiaomimimo.com'),
            'ollama' => self::row('Ollama', 'ollama', 'http://localhost:11434', ['base_url', 'api_key'], false, 'https://ollama.com/settings/keys'),
            'llamacpp' => self::row('llama.cpp server', 'openai_compatible', 'http://127.0.0.1:8080/v1', ['base_url'], false, ''),
        ];
    }

    /** @return array{label:string,driver:string,base_url:string,fields:list<string>,free_filter:bool,credentials_url:string,vision:bool}|null */
    public static function get(string $code): ?array
    {
        return self::all()[$code] ?? null;
    }

    /** @param list<string> $fields */
    private static function row(string $label, string $driver, string $baseUrl, array $fields, bool $free, string $url, bool $vision = false): array
    {
        return [
            'label' => $label, 'driver' => $driver, 'base_url' => $baseUrl,
            'fields' => $fields, 'free_filter' => $free, 'credentials_url' => $url, 'vision' => $vision,
        ];
    }
}
