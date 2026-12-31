<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Plugin;

use B2B\QuoteManagement\Model\CartLineMark;
use Magento\Checkout\CustomerData\DefaultItem;
use Magento\Quote\Model\Quote\Item;

/**
 * Tells the cart dropdown which lines are quoted, so it shows their quantity without a field.
 */
class AddQuoteToCartSection
{
    public function __construct(
        private readonly CartLineMark $cartLineMark
    ) {
    }

    public function afterGetItemData(DefaultItem $subject, array $result, Item $item): array
    {
        $result['b2b_is_quoted'] = $this->cartLineMark->getQuoteItemId($item) > 0;

        return $result;
    }
}
