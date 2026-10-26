<?php
/**
 * SMCstylus_MainCore – Options of the registry refresh schedule.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class RefreshSchedule implements OptionSourceInterface
{
    public const DAILY = 'daily';
    public const WEEKLY = 'weekly';
    public const OFF = 'off';

    /** Option value => cron expression; off has none, so Magento never schedules the job. */
    public const CRON_EXPR = [
        self::DAILY => '0 4 * * *',
        self::WEEKLY => '0 4 * * 0',
        self::OFF => '',
    ];

    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => self::DAILY, 'label' => __('Daily (04:00)')],
            ['value' => self::WEEKLY, 'label' => __('Weekly (Sunday 04:00)')],
            ['value' => self::OFF, 'label' => __('Off')],
        ];
    }
}
