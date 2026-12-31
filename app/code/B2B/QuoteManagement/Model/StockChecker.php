<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Model;

use Magento\InventorySalesApi\Api\AreProductsSalableForRequestedQtyInterface;
use Magento\InventorySalesApi\Api\Data\IsProductSalableForRequestedQtyRequestInterfaceFactory;
use Magento\InventorySalesApi\Api\GetProductSalableQtyInterface;
use Magento\InventorySalesApi\Model\StockByWebsiteIdResolverInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Finds products that this website cannot sell in the wanted quantity.
 */
class StockChecker
{
    public function __construct(
        private readonly StoreManagerInterface $storeManager,
        private readonly StockByWebsiteIdResolverInterface $stockByWebsiteIdResolver,
        private readonly AreProductsSalableForRequestedQtyInterface $areProductsSalable,
        private readonly IsProductSalableForRequestedQtyRequestInterfaceFactory $salableRequestFactory,
        private readonly GetProductSalableQtyInterface $getProductSalableQty
    ) {
    }

    /**
     * @param array<int, array{sku: string, qty: float}> $wanted
     * @return array<int, float> Available pieces by the same key, only for products with a problem
     */
    public function getShortages(array $wanted): array
    {
        if (!$wanted) {
            return [];
        }

        $stockId = (int) $this->stockByWebsiteIdResolver
            ->execute((int) $this->storeManager->getStore()->getWebsiteId())
            ->getStockId();
        $requests = array_map(fn (array $row) => $this->salableRequestFactory->create($row), $wanted);
        // The results come back in the order of the requests.
        $results = array_combine(
            array_keys($requests),
            $this->areProductsSalable->execute(array_values($requests), $stockId)
        );
        $shortages = [];
        foreach ($results as $key => $result) {
            if (!$result->isSalable()) {
                $shortages[$key] = max(0.0, $this->getProductSalableQty->execute($wanted[$key]['sku'], $stockId));
            }
        }

        return $shortages;
    }
}
