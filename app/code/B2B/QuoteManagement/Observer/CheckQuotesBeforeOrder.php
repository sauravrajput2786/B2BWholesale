<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Observer;

use B2B\QuoteManagement\Model\QuotedCart;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Exception\LocalizedException;

/**
 * Before the payment: stops an order with an offer that has ended, and notes the quotes of the order.
 */
class CheckQuotesBeforeOrder implements ObserverInterface
{
    public function __construct(
        private readonly QuotedCart $quotedCart
    ) {
    }

    public function execute(Observer $observer): void
    {
        $cart = $observer->getEvent()->getData('quote');
        if ($this->quotedCart->getEndedItems($cart)) {
            throw new LocalizedException(
                __('A quote in your cart has ended. Open your cart to see the changes, then order again.')
            );
        }

        $quoteIds = $this->quotedCart->getQuoteIds($cart);
        if ($quoteIds) {
            $observer->getEvent()->getData('order')->setData(MarkQuotesOrdered::ORDER_KEY, $quoteIds);
        }
    }
}
