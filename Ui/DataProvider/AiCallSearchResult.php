<?php
/**
 * SMCstylus_MainCore – AI calls listing: the filtered rows plus the totals of the same filter.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Ui\DataProvider;

use Magento\Framework\DB\Select;
use Magento\Framework\View\Element\UiComponent\DataProvider\SearchResult;

class AiCallSearchResult extends SearchResult
{
    /**
     * Calls and tokens over every row the current filters match, not just the page shown.
     *
     * @return array{calls:int,tokens_in:int,tokens_out:int}
     */
    public function totals(): array
    {
        $select = clone $this->getSelect();
        $select->reset(Select::COLUMNS)->reset(Select::LIMIT_COUNT)->reset(Select::LIMIT_OFFSET)->reset(Select::ORDER)
            ->columns(['calls' => 'COUNT(*)', 'tokens_in' => 'COALESCE(SUM(main_table.tokens_in), 0)', 'tokens_out' => 'COALESCE(SUM(main_table.tokens_out), 0)']);
        $row = $this->getConnection()->fetchRow($select) ?: [];

        return ['calls' => (int)($row['calls'] ?? 0), 'tokens_in' => (int)($row['tokens_in'] ?? 0), 'tokens_out' => (int)($row['tokens_out'] ?? 0)];
    }
}
