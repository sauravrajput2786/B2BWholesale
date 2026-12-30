<?php

declare(strict_types=1);

namespace B2B\Marketplace\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;
use Magento\InventoryCatalogApi\Api\DefaultStockProviderInterface;
use Magento\InventoryIndexer\Indexer\IndexStructure;
use Magento\InventoryIndexer\Model\StockIndexTableNameResolverInterface;
use Magento\InventorySalesApi\Model\StockByWebsiteIdResolverInterface;

/**
 * Indexed stock quantities of many products in one query, for the stock of a website.
 */
class StockQuantity
{
    public function __construct(
        private readonly ResourceConnection $resourceConnection,
        private readonly StockByWebsiteIdResolverInterface $stockByWebsiteIdResolver,
        private readonly DefaultStockProviderInterface $defaultStockProvider,
        private readonly StockIndexTableNameResolverInterface $stockIndexTableNameResolver
    ) {
    }

    /**
     * @param array<int, string> $skusById
     * @return array<int, float> Quantity by product ID
     */
    public function getByWebsite(array $skusById, int $websiteId): array
    {
        if (!$skusById) {
            return [];
        }

        $connection = $this->resourceConnection->getConnection();
        $stockId = (int) $this->stockByWebsiteIdResolver->execute($websiteId)->getStockId();

        // The default stock is kept in the older table, by product ID.
        if ($stockId === $this->defaultStockProvider->getId()) {
            $select = $connection->select()
                ->from($this->resourceConnection->getTableName('cataloginventory_stock_status'), ['product_id', 'qty'])
                ->where('product_id IN (?)', array_keys($skusById), \Zend_Db::INT_TYPE);

            return array_map('floatval', $connection->fetchPairs($select));
        }

        $select = $connection->select()
            ->from(
                $this->stockIndexTableNameResolver->execute($stockId),
                [IndexStructure::SKU, IndexStructure::QUANTITY]
            )
            ->where(IndexStructure::SKU . ' IN (?)', array_map('strval', array_values($skusById)));
        $quantitiesBySku = $connection->fetchPairs($select);

        $quantities = [];
        foreach ($skusById as $productId => $sku) {
            if (isset($quantitiesBySku[$sku])) {
                $quantities[$productId] = (float) $quantitiesBySku[$sku];
            }
        }

        return $quantities;
    }
}
