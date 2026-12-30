<?php

declare(strict_types=1);

namespace B2B\Marketplace\Model;

use Magento\Catalog\Model\Config;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Model\ResourceModel\Product\Collection;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Review\Model\ResourceModel\Review\SummaryFactory;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Products for cards that are loaded after the page: "Recently viewed" and "Quick view".
 */
class CardProducts
{
    public function __construct(
        private readonly CollectionFactory $collectionFactory,
        private readonly Config $catalogConfig,
        private readonly Visibility $visibility,
        private readonly SummaryFactory $summaryFactory,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    /**
     * Only products a visitor of this website may see, in the order of the IDs.
     *
     * @param int[] $ids
     * @param string[] $attributes Attributes the product list does not load
     */
    public function get(array $ids, array $attributes = []): Collection
    {
        $storeId = (int) $this->storeManager->getStore()->getId();
        $ids = array_map('intval', $ids);
        $collection = $this->collectionFactory->create();
        $collection->setStoreId($storeId)
            ->addStoreFilter($storeId)
            ->addAttributeToSelect(array_merge($this->catalogConfig->getProductAttributes(), $attributes))
            ->addAttributeToFilter('status', Status::STATUS_ENABLED)
            ->setVisibility($this->visibility->getVisibleInCatalogIds())
            ->addIdFilter($ids)
            ->addMinimalPrice()
            ->addFinalPrice()
            ->addTaxPercents()
            ->addUrlRewrite();
        $this->summaryFactory->create()->appendSummaryFieldsToCollection($collection, $storeId, 'product');
        if (count($ids) > 1) {
            $collection->getSelect()->order(new \Zend_Db_Expr('FIELD(e.entity_id, ' . implode(',', $ids) . ')'));
        }

        return $collection;
    }
}
