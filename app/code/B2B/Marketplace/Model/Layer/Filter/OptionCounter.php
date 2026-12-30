<?php

declare(strict_types=1);

namespace B2B\Marketplace\Model\Layer\Filter;

use Magento\Catalog\Model\Layer;
use Magento\Catalog\Model\Layer\Filter\Dynamic\AlgorithmFactory;
use Magento\Catalog\Model\Layer\Search as SearchLayer;
use Magento\Catalog\Model\Product\Visibility;
use Magento\CatalogSearch\Model\Layer\Filter\Category;
use Magento\CatalogSearch\Model\Layer\Filter\Decimal;
use Magento\CatalogSearch\Model\Layer\Filter\Price;
use Magento\CatalogSearch\Model\Search\RequestGenerator;
use Magento\Framework\Api\FilterBuilder;
use Magento\Framework\Api\Search\SearchCriteriaBuilderFactory;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Search\Api\SearchInterface;
use Magento\Search\Model\QueryFactory;
use Magento\Store\Model\ScopeInterface;

/**
 * Counts the products per option as if this filter was not used, while the other filters stay on.
 *
 * This is a separate search: all product collections of a page share one criteria builder,
 * so a second collection would still contain the filter that must be left out.
 */
class OptionCounter
{
    public function __construct(
        private readonly SearchInterface $search,
        private readonly SearchCriteriaBuilderFactory $criteriaBuilderFactory,
        private readonly FilterBuilder $filterBuilder,
        private readonly Visibility $visibility,
        private readonly QueryFactory $queryFactory,
        private readonly ScopeConfigInterface $scopeConfig
    ) {
    }

    /**
     * @return int[] Option value => number of products
     */
    public function getCounts(Layer $layer, MultiValueFilterInterface $countedFilter): array
    {
        $isSearch = $layer instanceof SearchLayer;
        $builder = $this->criteriaBuilderFactory->create();
        foreach ($this->getConditions($layer, $countedFilter, $isSearch) as $field => $value) {
            $builder->addFilter($this->filterBuilder->setField($field)->setValue($value)->create());
        }

        $criteria = $builder->create();
        $criteria->setRequestName($isSearch ? 'quick_search_container' : 'catalog_view_container');
        $criteria->setSortOrders([]);
        $criteria->setCurrentPage(0);
        // Only the counts are needed, not the products.
        $criteria->setPageSize(1);

        $aggregations = $this->search->search($criteria)->getAggregations();
        $bucket = $aggregations
            ? $aggregations->getBucket($countedFilter->getSearchField() . RequestGenerator::BUCKET_SUFFIX)
            : null;
        $counts = [];
        foreach ($bucket ? $bucket->getValues() : [] as $value) {
            $metrics = $value->getMetrics();
            $counts[$metrics['value']] = (int) $metrics['count'];
        }

        return $counts;
    }

    /**
     * The same conditions as the product list of this page, without the counted filter.
     */
    private function getConditions(Layer $layer, MultiValueFilterInterface $countedFilter, bool $isSearch): array
    {
        $conditions = [
            'category_ids' => $layer->getCurrentCategory()->getId(),
            'visibility' => $isSearch
                ? $this->visibility->getVisibleInSearchIds()
                : $this->visibility->getVisibleInCatalogIds(),
            'price_dynamic_algorithm' => $this->scopeConfig->getValue(
                AlgorithmFactory::XML_PATH_RANGE_CALCULATION,
                ScopeInterface::SCOPE_STORE
            ),
        ];
        if ($isSearch) {
            $conditions['search_term'] = trim((string) $this->queryFactory->get()->getQueryText());
        }

        foreach ($layer->getState()->getFilters() as $item) {
            $filter = $item->getFilter();
            if ($filter === $countedFilter) {
                continue;
            }
            $field = $filter->getRequestVar();
            if ($filter instanceof Flag) {
                $conditions[$filter->getSearchField() . '.from'] = $filter->getSearchFrom();
            } elseif ($filter instanceof MultiValueFilterInterface) {
                $conditions[$filter->getSearchField()] = $filter->getSearchValues();
            } elseif ($filter instanceof Price) {
                [$from, $to] = $item->getValue();
                $conditions[$field . '.from'] = $from;
                $conditions[$field . '.to'] = empty($to) || $from == $to ? $to : $to - Price::PRICE_DELTA;
            } elseif ($filter instanceof Decimal) {
                [$from, $to] = array_map('floatval', explode('-', $item->getValue()));
                $conditions[$field . '.from'] = $from;
                $conditions[$field . '.to'] = $to;
            } elseif ($filter instanceof Category) {
                $conditions['category_ids'] = $item->getValue();
            }
        }

        return array_filter($conditions);
    }
}
