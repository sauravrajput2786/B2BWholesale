<?php

declare(strict_types=1);

namespace B2B\WholesalePricing\ViewModel;

use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Cart message for the free shipping offer. The limit is read from
 * Sales > Delivery Methods > Free Shipping > Minimum Order Amount (keep it equal to the cart price rule).
 */
class FreeShippingProgress implements ArgumentInterface
{
    private const XML_PATH_THRESHOLD = 'carriers/freeshipping/free_shipping_subtotal';

    public function __construct(
        private readonly CheckoutSession $checkoutSession,
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly PriceCurrencyInterface $priceCurrency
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

    private function getRemaining(): float
    {
        return max(0.0, $this->getThreshold() - (float) $this->checkoutSession->getQuote()->getBaseSubtotal());
    }

    private function getThreshold(): float
    {
        return (float) $this->scopeConfig->getValue(self::XML_PATH_THRESHOLD, ScopeInterface::SCOPE_STORE);
    }
}
