<?php
/**
 * SMCstylus_MainCore – One Yes/No setting per native menu placement.
 *
 * Adds a field smc_main_core/native_menu/<key> for every installed module with a placement
 * (Model\Menu\NativePlacements) to the configuration structure before Magento merges and caches it, so the
 * fields exist for the admin form and for bin/magento config:set alike. The structure cache is rebuilt by
 * setup:upgrade and cache:flush, as after installing or removing a module.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Plugin\Config;

use Magento\Config\Model\Config\Source\Yesno;
use Magento\Config\Model\Config\Structure\Data;
use SMCstylus\MainCore\Block\Adminhtml\System\Config\NativeMenuField;
use SMCstylus\MainCore\Model\Config\Backend\CleanMenuCache;
use SMCstylus\MainCore\Model\Menu\NativePlacements;

class NativeMenuFields
{
    public function __construct(private readonly NativePlacements $placements)
    {
    }

    /**
     * @param array<string,mixed> $config
     * @return array{0:array<string,mixed>}
     */
    public function beforeMerge(Data $subject, array $config): array
    {
        [$section, $group] = explode('/', NativePlacements::CONFIG_PATH);
        $wrapped = isset($config['config']['system']);
        $system = $wrapped ? $config['config']['system'] : $config;
        if (!isset($system['sections'][$section]['children'][$group])) {
            return [$config];
        }
        $fields = [];
        foreach (array_keys($this->placements->all()) as $n => $module) {
            $id = NativePlacements::key($module);
            $fields[$id] = [
                'id' => $id,
                'type' => 'select',
                'sortOrder' => (string)(($n + 1) * 10),
                'showInDefault' => '1',
                'label' => $module,
                'source_model' => Yesno::class,
                'backend_model' => CleanMenuCache::class,
                'frontend_model' => NativeMenuField::class,
                'smc_module' => $module,
                '_elementType' => 'field',
                'path' => NativePlacements::CONFIG_PATH,
            ];
        }
        $system['sections'][$section]['children'][$group]['children'] =
            ($system['sections'][$section]['children'][$group]['children'] ?? []) + $fields;
        if ($wrapped) {
            $config['config']['system'] = $system;
        } else {
            $config = $system;
        }

        return [$config];
    }
}
