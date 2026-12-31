<?php

declare(strict_types=1);

namespace B2B\WholesalePricing\Plugin;

use B2B\WholesalePricing\Model\MinQtyRule;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Type\Price;

/**
 * In the cart, a wholesale customer who buys fewer pieces than the minimum pays the retail price
 * (the product's regular price) instead of the wholesale catalog price.
 * Calls without a quantity (product page, listings) are not touched.
 */
class RetailPriceBelowMinQty
{
    public const FALLBACK_FLAG = 'b2b_retail_price_fallback';
    private const FALLBACK_BY_QTY = 'b2b_retail_price_fallback_by_qty';

    public function __construct(
        private readonly MinQtyRule $minQtyRule
    ) {
    }

    /**
     * @param Price $subject
     * @param float|int|string $result
     * @param float|int|string|null $qty
     * @param Product $product
     * @return float|int|string
     */
    public function afterGetFinalPrice(Price $subject, $result, $qty, $product)
    {
        if ($qty === null) {
            return $result;
        }

        $groupId = $product->getCustomerGroupId();
        $websiteId = (int) $product->getStore()->getWebsiteId();
        if (!$this->minQtyRule->isApplicable($groupId === null ? null : (int) $groupId, $websiteId)) {
            return $result;
        }

        $retailPrice = (float) $product->getPrice();
        $belowMinQty = (float) $qty < $this->minQtyRule->getMinQty($websiteId);
        $useRetailPrice = $belowMinQty && $retailPrice > (float) $result;
        $product->setData(self::FALLBACK_FLAG, $useRetailPrice);
        $product->setData(
            self::FALLBACK_BY_QTY,
            [(string) (float) $qty => $useRetailPrice] + ($product->getData(self::FALLBACK_BY_QTY) ?? [])
        );

        if (!$useRetailPrice) {
            return $result;
        }

        $product->setFinalPrice($retailPrice);

        return $retailPrice;
    }

    /**
     * Two cart lines of one product share the product object, so the flag alone only tells about the last line.
     */
    public static function isRetailPriceUsed(Product $product, float $qty): bool
    {
        return $product->getData(self::FALLBACK_BY_QTY)[(string) $qty] ?? false;
    }
}
