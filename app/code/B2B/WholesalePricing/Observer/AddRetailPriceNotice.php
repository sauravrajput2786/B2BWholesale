<?php

declare(strict_types=1);

namespace B2B\WholesalePricing\Observer;

use B2B\WholesalePricing\Model\MinQtyRule;
use B2B\WholesalePricing\Plugin\RetailPriceBelowMinQty;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Quote\Model\Quote;

/**
 * Tells the customer why a cart line is charged the retail price.
 */
class AddRetailPriceNotice implements ObserverInterface
{
    public function __construct(
        private readonly MinQtyRule $minQtyRule,
        private readonly PriceCurrencyInterface $priceCurrency
    ) {
    }

    public function execute(Observer $observer): void
    {
        /** @var Quote $quote */
        $quote = $observer->getEvent()->getQuote();
        $websiteId = (int) $quote->getStore()->getWebsiteId();
        if (!$this->minQtyRule->isApplicable((int) $quote->getCustomerGroupId(), $websiteId)) {
            return;
        }

        $minQty = $this->minQtyRule->getMinQty($websiteId);
        foreach ($quote->getAllVisibleItems() as $item) {
            $product = $item->getProduct();
            if (!$product->getData(RetailPriceBelowMinQty::FALLBACK_FLAG)) {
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
}
