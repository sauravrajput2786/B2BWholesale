<?php

declare(strict_types=1);

namespace B2B\Marketplace\Model\ResourceModel;

use Magento\Customer\Model\Group;
use Magento\Framework\App\ResourceConnection;
use Magento\Review\Model\Review;

/**
 * Product facts for the search index, read for many products at once.
 */
class ProductFlags
{
    public function __construct(
        private readonly ResourceConnection $resourceConnection
    ) {
    }

    /**
     * @param int[] $productIds
     * @return array<int, int> Unix time by product ID
     */
    public function getCreatedAt(array $productIds): array
    {
        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->from($this->resourceConnection->getTableName('catalog_product_entity'), ['entity_id', 'created_at'])
            ->where('entity_id IN (?)', $productIds, \Zend_Db::INT_TYPE);

        return array_map(
            static fn (string $date): int => (int) strtotime($date . ' UTC'),
            $connection->fetchPairs($select)
        );
    }

    /**
     * @param int[] $productIds
     * @return array<int, int> Average rating in percent (80 = 4 stars) by product ID
     */
    public function getRatings(array $productIds, int $storeId): array
    {
        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->from(
                ['summary' => $this->resourceConnection->getTableName('review_entity_summary')],
                ['entity_pk_value', 'rating_summary']
            )
            ->join(
                ['entity' => $this->resourceConnection->getTableName('review_entity')],
                'entity.entity_id = summary.entity_type',
                []
            )
            ->where('entity.entity_code = ?', Review::ENTITY_PRODUCT_CODE)
            ->where('summary.store_id = ?', $storeId)
            ->where('summary.entity_pk_value IN (?)', $productIds, \Zend_Db::INT_TYPE);

        return array_map('intval', $connection->fetchPairs($select));
    }

    /**
     * @return array<int, string> Average rating in percent by store ID
     */
    public function getRatingsByStore(int $productId): array
    {
        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->from(
                ['summary' => $this->resourceConnection->getTableName('review_entity_summary')],
                ['store_id', 'rating_summary']
            )
            ->join(
                ['entity' => $this->resourceConnection->getTableName('review_entity')],
                'entity.entity_id = summary.entity_type',
                []
            )
            ->where('entity.entity_code = ?', Review::ENTITY_PRODUCT_CODE)
            ->where('summary.entity_pk_value = ?', $productId)
            ->order('summary.store_id');

        return $connection->fetchPairs($select);
    }

    /**
     * @return int[] Categories of the product and their parents
     */
    public function getCategoryIds(int $productId): array
    {
        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->from(['link' => $this->resourceConnection->getTableName('catalog_category_product')], [])
            ->join(
                ['category' => $this->resourceConnection->getTableName('catalog_category_entity')],
                'category.entity_id = link.category_id',
                ['path']
            )
            ->where('link.product_id = ?', $productId);
        $ids = explode('/', implode('/', $connection->fetchCol($select)));

        return array_values(array_unique(array_filter(array_map('intval', $ids))));
    }

    /**
     * Products that cost less than their regular price for every visitor (special price or catalog price rule).
     *
     * @param int[] $productIds
     * @return int[]
     */
    public function getOnOfferIds(array $productIds, int $websiteId): array
    {
        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->from($this->resourceConnection->getTableName('catalog_product_index_price'), ['entity_id'])
            ->where('website_id = ?', $websiteId)
            ->where('customer_group_id = ?', Group::NOT_LOGGED_IN_ID)
            ->where('final_price < price')
            ->where('entity_id IN (?)', $productIds, \Zend_Db::INT_TYPE);

        return array_map('intval', $connection->fetchCol($select));
    }

    /**
     * Top products of the bestsellers report. Empty until Reports > Refresh Statistics has run.
     *
     * @return int[]
     */
    public function getBestSellerIds(int $storeId, int $limit): array
    {
        if ($limit <= 0) {
            return [];
        }

        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->from($this->resourceConnection->getTableName('sales_bestsellers_aggregated_yearly'), ['product_id'])
            ->where('store_id = ?', $storeId)
            ->where('product_id IS NOT NULL')
            ->group('product_id')
            ->order('SUM(qty_ordered) DESC')
            ->limit($limit);

        return array_map('intval', $connection->fetchCol($select));
    }
}
