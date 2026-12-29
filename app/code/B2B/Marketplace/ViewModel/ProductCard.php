<?php

declare(strict_types=1);

namespace B2B\Marketplace\ViewModel;

use B2B\Marketplace\Model\ResourceModel\StockQuantity;
use B2B\WholesalePricing\Model\MinQtyRule;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Type;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\ProductAlert\Model\Observer;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Data for the Marketplace product card. Depends only on the website and the customer group,
 * so the page stays in the Full Page Cache.
 */
class ProductCard implements ArgumentInterface
{
    private const XML_PATH_REQUIRE_APPROVAL = 'customer/b2b_wholesale/require_approval';
    private const XML_PATH_LOW_STOCK_QTY = 'catalog/b2b_marketplace/low_stock_qty';

    public function __construct(
        private readonly MinQtyRule $minQtyRule,
        private readonly StockQuantity $stockQuantity,
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    /**
     * The Wholesale website is the one with "Require Approval" on; the minimum quantity rule must be on too.
     */
    public function isWholesale(): bool
    {
        $websiteId = $this->getWebsiteId();

        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_REQUIRE_APPROVAL,
            ScopeInterface::SCOPE_WEBSITE,
            $websiteId
        ) && $this->minQtyRule->getWholesaleGroupId($websiteId) !== null;
    }

    /**
     * "Allow Alert When Product Comes Back in Stock" in Stores > Configuration > Catalog > Product Alerts.
     */
    public function canNotify(): bool
    {
        return $this->scopeConfig->isSetFlag(Observer::XML_PATH_STOCK_ALLOW, ScopeInterface::SCOPE_STORE);
    }

    /**
     * First value of the quantity box: the wholesale minimum on Wholesale, 1 on Retail.
     */
    public function getStartQty(): int
    {
        return $this->isWholesale() ? $this->minQtyRule->getMinQty($this->getWebsiteId()) : 1;
    }

    /**
     * Whole percent between the regular price and the price shown, 0 when there is no saving.
     */
    public function getSavingPercent(Product $product): int
    {
        $priceInfo = $product->getPriceInfo();
        $regular = (float) $priceInfo->getPrice('regular_price')->getAmount()->getValue();
        $final = (float) $priceInfo->getPrice('final_price')->getAmount()->getValue();

        return $regular > 0 && $final < $regular ? (int) round((1 - $final / $regular) * 100) : 0;
    }

    /**
     * Products at or below the "Low Stock Quantity" setting. Only simple and virtual products have
     * their own quantity.
     *
     * @param iterable<Product> $products
     * @return array<int, bool> Product ID => true
     */
    public function getLowStockIds(iterable $products): array
    {
        $websiteId = $this->getWebsiteId();
        $limit = (int) $this->scopeConfig->getValue(
            self::XML_PATH_LOW_STOCK_QTY,
            ScopeInterface::SCOPE_WEBSITE,
            $websiteId
        );
        if ($limit <= 0) {
            return [];
        }

        $skusById = [];
        foreach ($products as $product) {
            if (in_array($product->getTypeId(), [Type::TYPE_SIMPLE, Type::TYPE_VIRTUAL], true)) {
                $skusById[(int) $product->getId()] = (string) $product->getSku();
            }
        }

        // Quantity 0 on a product that can still be bought means its stock is not managed.
        $low = array_filter(
            $this->stockQuantity->getByWebsite($skusById, $websiteId),
            static fn (float $qty): bool => $qty > 0 && $qty <= $limit
        );

        return array_fill_keys(array_keys($low), true);
    }

    private function getWebsiteId(): int
    {
        return (int) $this->storeManager->getStore()->getWebsiteId();
    }
}
