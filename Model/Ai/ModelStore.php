<?php
/**
 * SMCstylus_MainCore – Remembers each AI provider's last connection check and model list (never expires; refreshed on save, on demand and when stale).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Ai;

use Magento\Framework\FlagManager;

class ModelStore
{
    public function __construct(private readonly FlagManager $flags)
    {
    }

    /** @return array{connected:bool,reason:string,checked_at:int,models:list<array{id:string,label:string,free:bool,vision?:bool,efforts?:list<string>}>} */
    public function get(string $provider): array
    {
        $s = $this->flags->getFlagData('smc_ai_state_' . $provider);
        $s = is_array($s) ? $s : [];
        return [
            'connected' => (bool)($s['connected'] ?? false),
            'reason' => (string)($s['reason'] ?? ''),
            'checked_at' => (int)($s['checked_at'] ?? 0),
            'models' => array_map(
                static fn(array $m): array => ['id' => (string)$m['id'], 'label' => (string)($m['label'] ?? $m['id']), 'free' => (bool)$m['free']]
                    + (isset($m['vision']) ? ['vision' => (bool)$m['vision']] : [])
                    + (isset($m['efforts']) ? ['efforts' => array_values(array_filter((array)$m['efforts'], 'is_string'))] : []),
                array_values(array_filter((array)($s['models'] ?? []), 'is_array'))
            ),
        ];
    }

    /** @param array<string,mixed> $state */
    public function save(string $provider, array $state): void
    {
        // Only id, free and (when the list says) vision and reasoning efforts are kept per model; the provider's display
        // name only when it is not the id (control characters as spaces, up to 100 characters).
        $state['models'] = array_map(
            static fn(array $m): array => ['id' => $m['id'], 'free' => $m['free']]
                + (($label = self::label($m)) !== '' && $label !== $m['id'] ? ['label' => $label] : [])
                + (isset($m['vision']) ? ['vision' => $m['vision']] : [])
                + (isset($m['efforts']) ? ['efforts' => $m['efforts']] : []),
            array_values((array)($state['models'] ?? []))
        );
        $this->flags->saveFlag('smc_ai_state_' . $provider, $state);
    }

    /** The display name on one line (control characters as spaces), at most 100 characters. */
    private static function label(array $m): string
    {
        $label = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', mb_scrub((string)($m['label'] ?? ''), 'UTF-8'));
        return mb_substr(trim((string)$label), 0, 100);
    }
}
