<?php
/**
 * SMCstylus_MainCore – Writes the cron expression of the registry refresh job.
 *
 * The crontab entry reads its schedule from a config path and Magento
 * schedules the job only while that path holds an expression: daily and
 * weekly write one, off empties it.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Config\Backend;

use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Value;
use Magento\Framework\App\Config\ValueFactory;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Registry;
use SMCstylus\MainCore\Model\Config\Source\RefreshSchedule;

class RegistryRefreshCron extends Value
{
    public const CRON_PATH = 'crontab/default/jobs/smcstylus_maincore_registry_refresh/schedule/cron_expr';

    public function __construct(
        Context $context,
        Registry $registry,
        ScopeConfigInterface $config,
        TypeListInterface $cacheTypeList,
        private readonly ValueFactory $valueFactory,
        AbstractResource $resource = null,
        AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        parent::__construct($context, $registry, $config, $cacheTypeList, $resource, $resourceCollection, $data);
    }

    /**
     * @inheritdoc
     */
    public function beforeSave()
    {
        if (!isset(RefreshSchedule::CRON_EXPR[(string)$this->getValue()])) {
            throw new LocalizedException(__('The registry refresh schedule must be daily, weekly or off.'));
        }

        return parent::beforeSave();
    }

    /**
     * @inheritdoc
     */
    public function afterSave()
    {
        $this->valueFactory->create()
            ->load(self::CRON_PATH, 'path')
            ->setValue(RefreshSchedule::CRON_EXPR[(string)$this->getValue()])
            ->setPath(self::CRON_PATH)
            ->save();

        return parent::afterSave();
    }
}
