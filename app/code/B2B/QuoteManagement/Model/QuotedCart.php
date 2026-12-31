<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Model;

use B2B\QuoteManagement\Model\ResourceModel\Quote as QuoteResource;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Quote\Model\Quote as Cart;
use Magento\Quote\Model\Quote\Item;
use Magento\Quote\Model\Quote\Item\AbstractItem;

/**
 * The quoted lines of a cart: their agreed quantity and price, and if the quote can still be ordered.
 */
class QuotedCart
{
    public function __construct(
        private readonly CartLineMark $cartLineMark,
        private readonly QuoteResource $quoteResource,
        private readonly TimezoneInterface $timezone
    ) {
    }

    /**
     * @return array<int, Item> By row of b2b_quote_item
     */
    public function getItems(Cart $cart): array
    {
        $items = [];
        foreach ($cart->getAllVisibleItems() as $item) {
            $quoteItemId = $this->cartLineMark->getQuoteItemId($item);
            if ($quoteItemId) {
                $items[$quoteItemId] = $item;
            }
        }

        return $items;
    }

    /**
     * Sets the agreed quantity and price again, whatever was sent to the cart.
     */
    public function restoreTerms(Cart $cart): void
    {
        $items = $this->getItems($cart);
        foreach ($this->quoteResource->getCartTerms(array_keys($items)) as $quoteItemId => $terms) {
            $item = $items[$quoteItemId];
            if ((float) $item->getQty() !== (float) $terms['qty']) {
                $item->setQty((int) $terms['qty']);
            }
            $item->setCustomPrice((float) $terms['offered_price']);
            $item->setOriginalCustomPrice((float) $terms['offered_price']);
        }
    }

    /**
     * Magento calculates a cart once per request and keeps the result and the list of lines. It can do that while
     * it loads the cart, so after adding or removing quoted lines the next save has to calculate again.
     */
    public function forgetTotals(Cart $cart): void
    {
        foreach ($cart->getAllAddresses() as $address) {
            $address->unsetData('cached_items_all');
        }
        $cart->setTotalsCollectedFlag(false);
    }

    /**
     * Lines that may not be ordered any more: the offer ended, was ordered already, or is not from this customer.
     *
     * @return array<int, Item>
     */
    public function getEndedItems(Cart $cart): array
    {
        $items = $this->getItems($cart);
        $terms = $this->quoteResource->getCartTerms(array_keys($items));
        $today = $this->getToday();

        return array_filter(
            $items,
            fn (int $id): bool => !isset($terms[$id]) || !$this->canOrder($terms[$id], $cart, $today),
            ARRAY_FILTER_USE_KEY
        );
    }

    /**
     * @return int[] Price quotes with a product in this cart
     */
    public function getQuoteIds(Cart $cart): array
    {
        $terms = $this->quoteResource->getCartTerms(array_keys($this->getItems($cart)));

        return array_values(array_unique(array_map('intval', array_column($terms, 'quote_id'))));
    }

    /**
     * Closes a quote for its order. Call it inside the transaction that saves the order.
     *
     * @return bool False when the quote cannot be ordered any more
     */
    public function markOrdered(int $quoteId, int $customerId, int $orderId): bool
    {
        if (!$this->quoteResource->markOrdered($quoteId, $customerId, $orderId, $this->getToday())) {
            return false;
        }
        $this->quoteResource->addHistory($quoteId, Status::AUTHOR_CUSTOMER, Status::CONVERTED);

        return true;
    }

    /**
     * What was agreed for one line of the cart, or null for a normal line.
     *
     * @return array<string, string|null>|null
     */
    public function getTerms(AbstractItem $item): ?array
    {
        $quoteItemId = $this->cartLineMark->getQuoteItemId($item);

        return $this->quoteResource->getCartTerms($quoteItemId ? [$quoteItemId] : [])[$quoteItemId] ?? null;
    }

    private function getToday(): string
    {
        return $this->timezone->date()->format('Y-m-d');
    }

    /**
     * @param array<string, string|null> $terms
     */
    private function canOrder(array $terms, Cart $cart, string $today): bool
    {
        return $terms['status'] === Status::ACCEPTED
            && $terms['offered_price'] !== null
            && (int) $terms['customer_id'] === (int) $cart->getCustomerId()
            && $terms['currency_code'] === $cart->getQuoteCurrencyCode()
            && ($terms['expires_at'] === null || $terms['expires_at'] >= $today);
    }
}
