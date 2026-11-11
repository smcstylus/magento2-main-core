<?php
/**
 * SMCstylus_MainCore
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\UrlKey;

use Magento\Framework\Filter\Translit;

/**
 * Read-only access to Magento's own transliteration table (including url/convert config).
 * Only table() is meant to be called; filter() is never used through this class.
 */
class MagentoTranslitTable extends Translit
{
    /**
     * @return array<string, string>
     */
    public function table(): array
    {
        return $this->getConvertTable();
    }
}
