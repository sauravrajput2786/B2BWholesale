<?php

declare(strict_types=1);

namespace B2B\Marketplace\Plugin;

use B2B\Marketplace\ViewModel\CartItemStock;
use Magento\Checkout\CustomerData\DefaultItem;
use Magento\Quote\Model\Quote\Item;

/**
 * Tells the cart dropdown which products are sold out, so the theme can make them pale.
 */
class AddSoldOutToCartSection
{
    public function __construct(
        private readonly CartItemStock $cartItemStock
    ) {
    }

    /**
     * Adds "b2b_sold_out". A sold-out item always has a message, so other items need no stock check.
     */
    public function afterGetItemData(DefaultItem $subject, array $result, Item $item): array
    {
        $result['b2b_sold_out'] = !empty($result['message']) && $this->cartItemStock->isSoldOut($item);

        return $result;
    }
}
