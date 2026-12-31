<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Model;

use Magento\Framework\Validator\AbstractValidator;
use Magento\Quote\Model\Quote\Item\AbstractItem;

/**
 * No cart rule discount on quoted lines. The "no_discount" field of the line is not used for this,
 * because it also stops free shipping.
 */
class QuotedLineDiscountValidator extends AbstractValidator
{
    public function __construct(
        private readonly CartLineMark $cartLineMark
    ) {
    }

    /**
     * @param AbstractItem $value
     */
    public function isValid($value): bool
    {
        return $this->cartLineMark->getQuoteItemId($value) === 0;
    }
}
