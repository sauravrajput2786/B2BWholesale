<?php

declare(strict_types=1);

namespace B2B\WholesalePricing\Observer;

use B2B\WholesalePricing\Model\MinQtyRule;
use B2B\WholesalePricing\Plugin\RetailPriceBelowMinQty;
use Magento\CatalogRule\Model\ResourceModel\Rule;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Quote\Model\Quote;

/**
 * Tells the customer why a cart line is charged the retail price.
 */
class AddRetailPriceNotice implements ObserverInterface
{
    public function __construct(
        private readonly MinQtyRule $minQtyRule,
        private readonly PriceCurrencyInterface $priceCurrency,
        private readonly Rule $ruleResource,
        private readonly TimezoneInterface $timezone
    ) {
    }

    public function execute(Observer $observer): void
    {
        /** @var Quote $quote */
        $quote = $observer->getEvent()->getQuote();
        $websiteId = (int) $quote->getStore()->getWebsiteId();
        if (!$this->minQtyRule->isApplicable((int) $quote->getCustomerGroupId(), $websiteId)) {
            $this->addVisitorNotices($quote, $websiteId);

            return;
        }

        $minQty = $this->minQtyRule->getMinQty($websiteId);
        foreach ($quote->getAllVisibleItems() as $item) {
            $product = $item->getProduct();
            // A line with an own price, like a product of a price quote, is not charged at the retail price.
            if ($item->getCustomPrice() !== null
                || !RetailPriceBelowMinQty::isRetailPriceUsed($product, (float) $item->getQty())
            ) {
                continue;
            }

            $item->setMessage((string) __(
                'Buy at least %1 pieces of this product to get the wholesale price. '
                . 'Otherwise it is charged at the retail price of %2 each.',
                $minQty,
                $this->priceCurrency->format((float) $product->getPrice(), false)
            ));
        }
    }

    /**
     * Guests see wholesale prices in the catalog but pay retail in the cart, so explain how to get the wholesale price.
     * Products without a cheaper wholesale price (e.g. on the Retail website) get no notice.
     */
    private function addVisitorNotices(Quote $quote, int $websiteId): void
    {
        $wholesaleGroupId = $this->minQtyRule->getWholesaleGroupId($websiteId);
        $items = $quote->getAllVisibleItems();
        if ($wholesaleGroupId === null || !$items) {
            return;
        }

        $wholesalePrices = $this->ruleResource->getRulePrices(
            $this->timezone->scopeDate($quote->getStoreId()),
            $websiteId,
            $wholesaleGroupId,
            array_map(static fn ($item): int => (int) $item->getProduct()->getId(), $items)
        );
        $minQty = $this->minQtyRule->getMinQty($websiteId);

        foreach ($items as $item) {
            $wholesalePrice = $wholesalePrices[(int) $item->getProduct()->getId()] ?? null;
            if ($wholesalePrice === null || (float) $wholesalePrice >= (float) $item->getBaseCalculationPrice()) {
                continue;
            }

            $retailPrice = $this->priceCurrency->format((float) $item->getCalculationPrice(), false);
            $message = (float) $item->getQty() < $minQty
                ? __(
                    'Buy at least %1 pieces of this product and sign in with an approved wholesale account '
                    . 'to get the wholesale price. Otherwise it is charged at the retail price of %2 each.',
                    $minQty,
                    $retailPrice
                )
                : __(
                    'Sign in with an approved wholesale account to get the wholesale price. '
                    . 'Otherwise it is charged at the retail price of %1 each.',
                    $retailPrice
                );
            $item->setMessage((string) $message);
        }
    }
}
