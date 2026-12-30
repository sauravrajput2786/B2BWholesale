<?php

declare(strict_types=1);

namespace B2B\WholesalePricing\ViewModel;

use B2B\WholesalePricing\Model\MinQtyRule;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Cart message for the free shipping offer. The limit is read from
 * Sales > Delivery Methods > Free Shipping > Minimum Order Amount (keep it equal to the cart price rule).
 * For wholesale customers only products that reach the minimum quantity count, like in the Wholesale cart price rule.
 */
class FreeShippingProgress implements ArgumentInterface
{
    private const XML_PATH_THRESHOLD = 'carriers/freeshipping/free_shipping_subtotal';

    public function __construct(
        private readonly CheckoutSession $checkoutSession,
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly PriceCurrencyInterface $priceCurrency,
        private readonly MinQtyRule $minQtyRule
    ) {
    }

    public function isVisible(): bool
    {
        return $this->getThreshold() > 0 && $this->checkoutSession->getQuote()->hasItems();
    }

    public function isUnlocked(): bool
    {
        return $this->getRemaining() <= 0;
    }

    public function getFormattedRemaining(): string
    {
        return $this->priceCurrency->convertAndFormat($this->getRemaining(), false);
    }

    public function getFormattedThreshold(): string
    {
        return $this->priceCurrency->convertAndFormat($this->getThreshold(), false);
    }

    /**
     * Pieces needed per product before it counts, or null when the whole cart counts.
     */
    public function getMinQty(): ?int
    {
        $quote = $this->checkoutSession->getQuote();
        $websiteId = (int) $quote->getStore()->getWebsiteId();

        return $this->minQtyRule->isApplicable((int) $quote->getCustomerGroupId(), $websiteId)
            ? $this->minQtyRule->getMinQty($websiteId)
            : null;
    }

    private function getRemaining(): float
    {
        return max(0.0, $this->getThreshold() - $this->getCountedAmount());
    }

    private function getCountedAmount(): float
    {
        $quote = $this->checkoutSession->getQuote();
        $minQty = $this->getMinQty();
        if ($minQty === null) {
            return (float) $quote->getBaseSubtotal();
        }

        $amount = 0.0;
        foreach ($quote->getAllVisibleItems() as $item) {
            if ((float) $item->getQty() >= $minQty) {
                $amount += (float) $item->getBaseRowTotal();
            }
        }

        return $amount;
    }

    private function getThreshold(): float
    {
        return (float) $this->scopeConfig->getValue(self::XML_PATH_THRESHOLD, ScopeInterface::SCOPE_STORE);
    }
}
