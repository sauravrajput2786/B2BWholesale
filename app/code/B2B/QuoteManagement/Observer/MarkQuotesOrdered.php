<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Observer;

use B2B\QuoteManagement\Model\QuotedCart;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Exception\LocalizedException;

/**
 * Closes the quotes of a new order. It runs inside the transaction that saves the order,
 * so two orders at the same time cannot both use one quote: the second order is not saved.
 */
class MarkQuotesOrdered implements ObserverInterface
{
    public const ORDER_KEY = 'b2b_price_quote_ids';

    public function __construct(
        private readonly QuotedCart $quotedCart
    ) {
    }

    public function execute(Observer $observer): void
    {
        $order = $observer->getEvent()->getData('order');
        $quoteIds = $order->getData(self::ORDER_KEY) ?: [];
        $order->unsetData(self::ORDER_KEY);
        foreach ($quoteIds as $quoteId) {
            if (!$this->quotedCart->markOrdered($quoteId, (int) $order->getCustomerId(), (int) $order->getId())) {
                throw new LocalizedException(__('This quote was already ordered or has ended.'));
            }
        }
    }
}
