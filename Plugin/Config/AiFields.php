<?php
/**
 * SMCstylus_MainCore – One sub-group per AI provider and one per module, added to the configuration structure.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Plugin\Config;

use Magento\Config\Model\Config\Backend\Encrypted;
use Magento\Config\Model\Config\Source\Yesno;
use Magento\Config\Model\Config\Structure\Data;
use SMCstylus\MainCore\Model\Ai\AiModules;
use SMCstylus\MainCore\Model\Ai\Providers;
use SMCstylus\MainCore\Model\Ai\Settings;
use SMCstylus\MainCore\Model\Config\Source\AiAuthMethod;
use SMCstylus\MainCore\Block\Adminhtml\System\Config\AiModelField;
use SMCstylus\MainCore\Block\Adminhtml\System\Config\AiStatus;
use SMCstylus\MainCore\Block\Adminhtml\System\Config\ChatGptConnect;
use SMCstylus\MainCore\Model\Config\Source\AiModel;

/**
 * Adds smc_main_core/ai/p_<provider>/* and smc_main_core/ai/modules/* to the group "ai" before Magento merges and
 * caches the structure, so the fields exist for the admin form and for bin/magento config:set alike (global, like
 * NativeMenuFields). Rebuilt by setup:upgrade and cache:flush.
 */
class AiFields
{
    private const PATH = 'smc_main_core/ai';

    public function __construct(private readonly AiModules $aiModules)
    {
    }

    /**
     * @param array<string,mixed> $config
     * @return array{0:array<string,mixed>}
     */
    public function beforeMerge(Data $subject, array $config): array
    {
        $wrapped = isset($config['config']['system']);
        $system = $wrapped ? $config['config']['system'] : $config;
        if (!isset($system['sections']['smc_main_core']['children']['ai'])) {
            return [$config];
        }
        $groups = [];
        $order = 100;
        foreach (Providers::all() as $code => $provider) {
            $path = self::PATH . "/p_$code";
            $fields = ['enabled' => $this->field($path, 'enabled', __('Enabled'), 'select', ['source_model' => Yesno::class]),
                'status' => $this->field($path, 'status', __('Status'), 'label', [
                    'frontend_model' => AiStatus::class, 'smc_provider' => $code,
                ]),
            ];
            foreach ($provider['fields'] as $name) {
                $fields[$name] = match ($name) {
                    'auth_method' => $this->field($path, $name, __('Sign In With'), 'select', [
                        'source_model' => AiAuthMethod::class,
                    ]),
                    'api_key' => $this->field($path, $name, __('API Key'), 'obscure', [
                        'backend_model' => Encrypted::class,
                    ]),
                    'base_url' => $this->field($path, $name, __('Base URL'), 'text', [
                        'comment' => __('Default: %1', $provider['base_url'])->render(),
                    ]),
                    'account_id' => $this->field($path, $name, __('Account ID'), 'text'),
                };
                if ($name === 'auth_method') {
                    // Shown only for "ChatGPT subscription"; mappers already ran, so depends comes resolved.
                    $fields['chatgpt'] = $this->field($path, 'chatgpt', __('ChatGPT Account'), 'label', [
                        'frontend_model' => ChatGptConnect::class,
                        'depends' => ['fields' => ['auth_method' => [
                            'id' => "$path/auth_method", 'value' => 'chatgpt', '_elementType' => 'field',
                            'dependPath' => explode('/', "$path/auth_method"),
                        ]]],
                    ]);
                }
            }
            if ($provider['free_filter']) {
                $fields['free_only'] = $this->field($path, 'free_only', __('Free Models Only'), 'select', ['source_model' => Yesno::class]);
            }
            $fields['default_model'] = $this->field($path, 'default_model', __('Default Model'), 'select', [
                'source_model' => AiModel::class, 'frontend_model' => AiModelField::class, 'smc_provider' => $code,
            ]);
            $this->number($fields);
            $groups["p_$code"] = $this->group(self::PATH, "p_$code", $provider['label'], $order += 10, $fields);
        }

        $path = self::PATH . '/modules';
        $fields = [];
        foreach ($this->aiModules->names() as $module) {
            $key = Settings::moduleKey($module);
            $fields[$key] = $this->field($path, $key, $module, 'select', ['source_model' => Yesno::class]);
        }
        $this->number($fields);
        $groups['modules'] = $this->group(self::PATH, 'modules', __('Modules Allowed To Use AI'), 1000, $fields);
        // Without fields Magento hides the group: it shows once a module declares "extra.smcstylus.ai": true.
        $groups['modules']['comment'] = __('Only SMCstylus modules that use AI are listed. No: the module cannot send AI requests.')->render();

        $children = &$system['sections']['smc_main_core']['children']['ai']['children'];
        $children = ($children ?? []) + $groups;
        unset($children);
        if ($wrapped) {
            $config['config']['system'] = $system;
        } else {
            $config = $system;
        }

        return [$config];
    }

    /** @param array<string,mixed> $extra */
    private function field(string $path, string $id, mixed $label, string $type, array $extra = []): array
    {
        return $extra + [
            'id' => $id, 'type' => $type, 'sortOrder' => '0', 'showInDefault' => '1',
            'label' => (string)$label, '_elementType' => 'field', 'path' => $path,
        ];
    }

    /** @param array<string,array<string,mixed>> $fields */
    private function group(string $path, string $id, mixed $label, int $order, array $fields): array
    {
        return [
            'id' => $id, 'type' => 'text', 'sortOrder' => (string)$order, 'showInDefault' => '1',
            'label' => (string)$label, '_elementType' => 'group', 'path' => $path, 'children' => $fields,
        ];
    }

    /** @param array<string,array<string,mixed>> $fields */
    private function number(array &$fields): void
    {
        $n = 0;
        foreach ($fields as &$f) {
            $f['sortOrder'] = (string)(++$n * 10);
        }
    }
}
