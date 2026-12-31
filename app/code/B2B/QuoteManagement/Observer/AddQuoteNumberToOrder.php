<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Observer;

use B2B\QuoteManagement\Model\Quote;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Writes the quote numbers in the comments of a new order, for the admin only.
 * It runs after the payment, when the order has its status, and before the order is saved.
 */
class AddQuoteNumberToOrder implements ObserverInterface
{
    public function execute(Observer $observer): void
    {
        $order = $observer->getEvent()->getData('order');
        $quoteIds = $order->getData(MarkQuotesOrdered::ORDER_KEY) ?: [];
        if ($quoteIds) {
            $numbers = implode(', ', array_map([Quote::class, 'formatNumber'], $quoteIds));
            $order->addCommentToStatusHistory((string) __('Ordered with agreed prices from quote: %1', $numbers));
        }
    }
}
