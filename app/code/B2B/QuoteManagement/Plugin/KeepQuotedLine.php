<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Plugin;

use B2B\QuoteManagement\Model\CartLineMark;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Model\Quote;

/**
 * "Edit" would turn a quoted line into a normal line with another price.
 */
class KeepQuotedLine
{
    public function __construct(
        private readonly CartLineMark $cartLineMark
    ) {
    }

    /**
     * @param Quote $subject
     * @param int|string $itemId
     */
    public function beforeUpdateItem(Quote $subject, $itemId): void
    {
        $item = $subject->getItemById($itemId);
        if ($item && $this->cartLineMark->getQuoteItemId($item)) {
            throw new LocalizedException(__('A product from a quote cannot be changed. You can remove it.'));
        }
    }
}
