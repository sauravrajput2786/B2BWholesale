<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Model;

use B2B\QuoteManagement\Model\ResourceModel\Quote as QuoteResource;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Checkout\Model\Cart;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Quote\Model\Quote\Item;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Puts the agreed products of an accepted quote in the cart: all of them or none.
 */
class QuoteToCart
{
    public const CHOICE_REPLACE = 'replace';
    public const CHOICE_KEEP = 'keep';

    public function __construct(
        private readonly QuoteResource $quoteResource,
        private readonly QuotedCart $quotedCart,
        private readonly CartLineMark $cartLineMark,
        private readonly StockChecker $stockChecker,
        private readonly CustomerQuotes $customerQuotes,
        private readonly ProductRepositoryInterface $productRepository,
        private readonly StoreManagerInterface $storeManager,
        private readonly PriceCurrencyInterface $priceCurrency,
        private readonly Cart $cart
    ) {
    }

    /**
     * Products of the quote that the customer also has in the cart as a normal line.
     *
     * @return array<int, array{name: string, cartQty: float, cartPrice: string, quoteQty: int, quotePrice: string}>
     */
    public function getSameProducts(Quote $quote): array
    {
        $missing = $this->getMissingItems($quote);
        $same = [];
        foreach ($this->getNormalLines($missing) as $line) {
            $item = $missing[(int) $line->getProductId()];
            $same[] = [
                'name' => (string) $item['name'],
                'cartQty' => (float) $line->getQty(),
                'cartPrice' => $this->format((float) $line->getCalculationPrice()),
                'quoteQty' => (int) $item['qty'],
                'quotePrice' => $this->format((float) $item['offered_price']),
            ];
        }

        return $same;
    }

    /**
     * @param string $choice What to do with normal lines of the same products: CHOICE_REPLACE or CHOICE_KEEP
     * @return bool False when all products of the quote are in the cart already
     * @throws LocalizedException When a product cannot be added; the saved cart stays as it was
     */
    public function add(Quote $quote, string $choice): bool
    {
        if ($quote->getStatusOn($this->customerQuotes->getToday()) !== Status::ACCEPTED) {
            throw new LocalizedException(__('This quote can no longer be ordered.'));
        }
        $currency = (string) $quote->getData('currency_code');
        if ($currency !== $this->storeManager->getStore()->getCurrentCurrencyCode()) {
            throw new LocalizedException(__('The prices of this quote are in %1. Change the currency first.', $currency));
        }
        $missing = $this->getMissingItems($quote);
        if (!$missing) {
            return false;
        }

        if ($choice === self::CHOICE_REPLACE) {
            foreach ($this->getNormalLines($missing) as $line) {
                $this->cart->removeItem($line->getId());
            }
        }
        $this->checkStock($missing);

        $errors = [];
        foreach ($missing as $item) {
            try {
                $this->addItem($item, $quote->getNumber());
            } catch (LocalizedException $e) {
                $errors[] = $item['name'] . ': ' . $e->getMessage();
            }
        }
        if ($errors) {
            throw new LocalizedException(__(implode(' ', $errors)));
        }
        // The agreed prices are set while the totals are collected, see Observer\RestoreQuotedLines.
        $this->quotedCart->forgetTotals($this->cart->getQuote());
        $this->cart->save();

        return true;
    }

    /**
     * @return array<int, array<string, string|null>> Offered products that are not in the cart yet, by product ID
     */
    private function getMissingItems(Quote $quote): array
    {
        $inCart = $this->quotedCart->getItems($this->cart->getQuote());
        $missing = [];
        foreach ($this->quoteResource->getItems((int) $quote->getId()) as $item) {
            if ($item['offered_price'] === null || isset($inCart[(int) $item['item_id']])) {
                continue;
            }
            if ($item['product_id'] === null) {
                throw new LocalizedException(__('%1 is no longer sold. Please contact us.', $item['name']));
            }
            $missing[(int) $item['product_id']] = $item;
        }

        return $missing;
    }

    /**
     * @param array<int, array<string, string|null>> $quoteItems By product ID
     * @return Item[]
     */
    private function getNormalLines(array $quoteItems): array
    {
        return array_filter(
            $this->cart->getQuote()->getAllVisibleItems(),
            fn (Item $line): bool => isset($quoteItems[(int) $line->getProductId()])
                && !$this->cartLineMark->getQuoteItemId($line)
        );
    }

    /**
     * The pieces that are already in the cart need stock too.
     *
     * @param array<int, array<string, string|null>> $quoteItems By product ID
     */
    private function checkStock(array $quoteItems): void
    {
        $wanted = [];
        foreach ($quoteItems as $productId => $item) {
            $wanted[$productId] = ['sku' => (string) $item['sku'], 'qty' => (float) $item['qty']];
        }
        foreach ($this->cart->getQuote()->getAllItems() as $line) {
            $productId = (int) $line->getProductId();
            if (isset($wanted[$productId])) {
                $parent = $line->getParentItem();
                $wanted[$productId]['qty'] += (float) $line->getQty() * ($parent ? (float) $parent->getQty() : 1);
            }
        }

        $messages = [];
        foreach ($this->stockChecker->getShortages($wanted) as $productId => $available) {
            $messages[] = (string) __(
                '%1: %2 pieces are available, but you need %3.',
                $quoteItems[$productId]['name'],
                $available,
                $wanted[$productId]['qty']
            );
        }
        if ($messages) {
            throw new LocalizedException(__(implode(' ', $messages)));
        }
    }

    /**
     * @param array<string, string|null> $item
     */
    private function addItem(array $item, string $quoteNumber): void
    {
        $productId = (int) $item['product_id'];
        // Loaded again on purpose: the mark must not stay on the product that other code gets from the repository.
        $product = $this->productRepository->getById(
            $productId,
            false,
            (int) $this->storeManager->getStore()->getId(),
            true
        );
        $this->cartLineMark->add($product, (int) $item['item_id'], $quoteNumber);
        $this->cart->addProduct($product, ['product' => $productId, 'qty' => (int) $item['qty']]);
    }

    private function format(float $amount): string
    {
        return $this->priceCurrency->format($amount, false);
    }
}
