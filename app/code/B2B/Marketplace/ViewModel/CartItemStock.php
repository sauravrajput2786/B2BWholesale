<?php

declare(strict_types=1);

namespace B2B\Marketplace\ViewModel;

use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\InventorySalesApi\Api\AreProductsSalableInterface;
use Magento\InventorySalesApi\Api\Data\SalesChannelInterface;
use Magento\InventorySalesApi\Api\StockResolverInterface;
use Magento\Quote\Model\Quote\Item\AbstractItem;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Stock state of a cart row. isSaleable() on a cart product can stay true after it sells out.
 */
class CartItemStock implements ArgumentInterface
{
    public function __construct(
        private readonly AreProductsSalableInterface $areProductsSalable,
        private readonly StockResolverInterface $stockResolver,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    /**
     * True when the product of the row, or one of its child products, is sold out on this website.
     */
    public function isSoldOut(AbstractItem $item): bool
    {
        // Configurable and bundle rows keep their stock on the child items.
        $skus = array_map(
            static fn (AbstractItem $row): string => (string) $row->getProduct()->getData('sku'),
            $item->getChildren() ?: [$item]
        );
        $stock = $this->stockResolver->execute(
            SalesChannelInterface::TYPE_WEBSITE,
            $this->storeManager->getWebsite()->getCode()
        );

        foreach ($this->areProductsSalable->execute($skus, (int) $stock->getStockId()) as $result) {
            if (!$result->isSalable()) {
                return true;
            }
        }

        return false;
    }
}
