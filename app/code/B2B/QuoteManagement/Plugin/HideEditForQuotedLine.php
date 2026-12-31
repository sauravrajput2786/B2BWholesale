<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Plugin;

use B2B\QuoteManagement\Model\CartLineMark;
use Magento\Checkout\Block\Cart\Item\Renderer\Actions\Edit;

/**
 * No "Edit" link in the cart for quoted lines.
 */
class HideEditForQuotedLine
{
    public function __construct(
        private readonly CartLineMark $cartLineMark
    ) {
    }

    /**
     * The template of the link asks this before it shows the link.
     *
     * @param Edit $subject
     * @param bool $result
     */
    public function afterIsProductVisibleInSiteVisibility(Edit $subject, $result): bool
    {
        return $result && !$this->cartLineMark->getQuoteItemId($subject->getItem());
    }
}
