<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Observer;

use B2B\QuoteManagement\Model\QuotedCart;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Before the totals: quoted lines get their agreed quantity and price.
 */
class RestoreQuotedLines implements ObserverInterface
{
    public function __construct(
        private readonly QuotedCart $quotedCart
    ) {
    }

    public function execute(Observer $observer): void
    {
        $this->quotedCart->restoreTerms($observer->getEvent()->getData('quote'));
    }
}
