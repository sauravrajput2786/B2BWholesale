<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Model;

use Magento\Catalog\Model\Product;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Quote\Model\Quote\Item\AbstractItem;

/**
 * Marks a cart line as a product of a price quote. Magento keeps lines with different options apart,
 * so a quoted line never merges with a normal line of the same product.
 */
class CartLineMark
{
    private const OPTION_ITEM_ID = 'b2b_quote_item_id';
    private const OPTION_LABEL = 'additional_options'; // Magento shows this one in the cart and at checkout

    public function __construct(
        private readonly Json $json
    ) {
    }

    public function add(Product $product, int $quoteItemId, string $quoteNumber): void
    {
        $product->addCustomOption(self::OPTION_ITEM_ID, (string) $quoteItemId);
        $product->addCustomOption(self::OPTION_LABEL, $this->json->serialize([
            ['label' => (string) __('Quote'), 'value' => $quoteNumber],
        ]));
    }

    /**
     * @return int Row of b2b_quote_item, or 0 for a normal line
     */
    public function getQuoteItemId(AbstractItem $item): int
    {
        $option = $item->getOptionByCode(self::OPTION_ITEM_ID);

        return $option ? (int) $option->getValue() : 0;
    }
}
