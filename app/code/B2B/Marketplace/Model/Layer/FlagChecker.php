<?php

declare(strict_types=1);

namespace B2B\Marketplace\Model\Layer;

use Magento\Catalog\Model\Layer\Resolver;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Framework\Api\FilterBuilder;
use Magento\Framework\Api\Search\SearchCriteriaBuilderFactory;
use Magento\Search\Api\SearchInterface;

/**
 * Tells whether the current category has any product for a simple filter.
 * A small search per filter; the result is kept in the Full Page Cache with the page.
 */
class FlagChecker
{
    public function __construct(
        private readonly SearchInterface $search,
        private readonly SearchCriteriaBuilderFactory $criteriaBuilderFactory,
        private readonly FilterBuilder $filterBuilder,
        private readonly Visibility $visibility,
        private readonly Resolver $layerResolver
    ) {
    }

    public function hasProducts(string $field, int $from): bool
    {
        $conditions = [
            'category_ids' => $this->layerResolver->get()->getCurrentCategory()->getId(),
            'visibility' => $this->visibility->getVisibleInCatalogIds(),
            $field . '.from' => $from,
        ];
        $builder = $this->criteriaBuilderFactory->create();
        foreach ($conditions as $name => $value) {
            $builder->addFilter($this->filterBuilder->setField($name)->setValue($value)->create());
        }

        $criteria = $builder->create();
        $criteria->setRequestName('catalog_view_container');
        $criteria->setSortOrders([]);
        $criteria->setCurrentPage(0);
        $criteria->setPageSize(1);

        return count($this->search->search($criteria)->getItems()) > 0;
    }
}
