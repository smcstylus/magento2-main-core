<?php
/**
 * SMCstylus_MainCore – Reads the AI connector settings (Stores > Configuration > SMCstylus > Main Core > AI), default scope only.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Ai;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Encryption\EncryptorInterface;

class Settings
{
    private const ROOT = 'smc_main_core/ai/';

    public function __construct(
        private readonly ScopeConfigInterface $config,
        private readonly EncryptorInterface $encryptor
    ) {
    }

    public function isEnabled(): bool
    {
        return $this->flag('enabled');
    }

    public function defaultProvider(): ?string
    {
        return $this->string('default_provider') ?: null;
    }

    public function logAllCalls(): bool
    {
        return $this->flag('log_all');
    }

    public function isProviderEnabled(string $code): bool
    {
        return $this->flag("p_$code/enabled");
    }

    public function apiKey(string $code): string
    {
        $stored = $this->string("p_$code/api_key");
        return $stored === '' ? '' : $this->encryptor->decrypt($stored);
    }

    /** The saved URL or the catalogue default, {account_id} filled in, no trailing slash. */
    public function baseUrl(string $code): string
    {
        $url = $this->string("p_$code/base_url") ?: (Providers::get($code)['base_url'] ?? '');
        $url = str_replace('{account_id}', $this->string("p_$code/account_id"), $url);
        return rtrim($url, '/');
    }

    /** api_key | chatgpt; only openai offers the second. */
    public function authMethod(string $code): string
    {
        return $this->string("p_$code/auth_method") === 'chatgpt' ? 'chatgpt' : 'api_key';
    }

    public function freeOnly(string $code): bool
    {
        return (Providers::get($code)['free_filter'] ?? false) && $this->flag("p_$code/free_only");
    }

    public function defaultModel(string $code): ?string
    {
        return $this->string("p_$code/default_model") ?: null;
    }

    /** Whether a module (e.g. SMCstylus_Reviews) may use the AI connectors. */
    public function isModuleAllowed(string $module): bool
    {
        return $this->flag('modules/' . self::moduleKey($module));
    }

    /** SMCstylus_ProductIcons -> producticons */
    public static function moduleKey(string $module): string
    {
        return strtolower(preg_replace('/^SMCstylus_/', '', $module));
    }

    private function string(string $path): string
    {
        return trim((string)$this->config->getValue(self::ROOT . $path));
    }

    private function flag(string $path): bool
    {
        return $this->config->isSetFlag(self::ROOT . $path);
    }
}
