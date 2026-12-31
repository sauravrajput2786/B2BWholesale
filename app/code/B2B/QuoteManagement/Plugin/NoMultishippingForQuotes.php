<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Plugin;

use B2B\QuoteManagement\Model\QuotedCart;
use Magento\Multishipping\Helper\Data;

/**
 * "Ship to multiple addresses" makes several orders, but a quote is for one order.
 */
class NoMultishippingForQuotes
{
    public function __construct(
        private readonly QuotedCart $quotedCart
    ) {
    }

    /**
     * @param Data $subject
     * @param bool $result
     */
    public function afterIsMultishippingCheckoutAvailable(Data $subject, $result): bool
    {
        return $result && !$this->quotedCart->getItems($subject->getQuote());
    }
}
