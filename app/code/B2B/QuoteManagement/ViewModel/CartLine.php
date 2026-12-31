<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\ViewModel;

use B2B\QuoteManagement\Model\QuotedCart;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Quote\Model\Quote\Item\AbstractItem;

/**
 * The note under a quoted line in the cart.
 */
class CartLine implements ArgumentInterface
{
    public function __construct(
        private readonly QuotedCart $quotedCart,
        private readonly PriceCurrencyInterface $priceCurrency
    ) {
    }

    /**
     * @return string Empty for a normal line
     */
    public function getNote(AbstractItem $item): string
    {
        $terms = $this->quotedCart->getTerms($item);

        return $terms ? (string) __(
            'Quote price, instead of %1. The quantity is fixed.',
            $this->priceCurrency->format((float) $terms['wholesale_price'], false)
        ) : '';
    }
}
