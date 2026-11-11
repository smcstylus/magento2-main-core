<?php
/**
 * SMCstylus_MainCore – AI calls listing data provider; adds the totals to the grid response.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Ui\DataProvider;

use Magento\Framework\Api\FilterBuilder;
use Magento\Framework\Api\Search\ReportingInterface;
use Magento\Framework\Api\Search\SearchCriteriaBuilder;
use Magento\Framework\Api\Search\SearchResultInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\View\Element\UiComponent\DataProvider\DataProvider;
use SMCstylus\MainCore\Model\Ai\FullAdmin;

class AiCallDataProvider extends DataProvider
{
    public function __construct(
        string $name,
        string $primaryFieldName,
        string $requestFieldName,
        ReportingInterface $reporting,
        SearchCriteriaBuilder $searchCriteriaBuilder,
        RequestInterface $request,
        FilterBuilder $filterBuilder,
        private readonly FullAdmin $fullAdmin,
        array $meta = [],
        array $data = []
    ) {
        parent::__construct($name, $primaryFieldName, $requestFieldName, $reporting, $searchCriteriaBuilder, $request, $filterBuilder, $meta, $data);
    }

    /** The grid is fed through mui/index/render, so the rows are held back here too: full admins only. */
    public function getData()
    {
        if (!$this->fullAdmin->isCurrent()) {
            return ['totalRecords' => 0, 'items' => [], 'totals' => ['calls' => 0, 'tokens_in' => 0, 'tokens_out' => 0]];
        }

        return parent::getData();
    }

    protected function searchResultToOutput(SearchResultInterface $searchResult)
    {
        $output = parent::searchResultToOutput($searchResult);
        if ($searchResult instanceof AiCallSearchResult) {
            $output['totals'] = $searchResult->totals();
        }

        return $output;
    }
}
