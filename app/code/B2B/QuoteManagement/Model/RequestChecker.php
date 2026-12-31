<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Model;

use B2B\BulkOrder\Model\ProductFinder;
use B2B\BulkOrder\Model\RowChecker;
use B2B\Marketplace\Model\CardProducts;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Type;
use Magento\Customer\Model\Session;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Product, wholesale price and stock of the quote rows. Unlike in Bulk Order the cart does not count:
 * a quote for products in the cart asks for the same pieces, not for more.
 */
class RequestChecker
{
    public const STATUS_OK = 'ok';
    public const STATUS_NOTE = 'note'; // only the price is missing
    public const STATUS_ERROR = 'error';

    private const MAX_CANDIDATES = 6;

    public function __construct(
        private readonly RequestParser $requestParser,
        private readonly ProductFinder $productFinder,
        private readonly RowChecker $rowChecker,
        private readonly CardProducts $cardProducts,
        private readonly Session $customerSession,
        private readonly StoreManagerInterface $storeManager,
        private readonly PriceCurrencyInterface $priceCurrency,
        private readonly ManagerInterface $eventManager,
        private readonly StockChecker $stockChecker,
        private readonly MinQuoteQty $minQuoteQty
    ) {
    }

    /**
     * @param array<int, array{id: int, term: string, qty: int, price: float}> $rows
     * @return array<int, array<string, mixed>>
     */
    public function check(array $rows): array
    {
        $terms = array_map(
            static fn (array $row): string => $row['term'],
            array_filter($rows, static fn (array $row): bool => $row['id'] === 0)
        );
        $matches = $this->productFinder->find($terms, self::MAX_CANDIDATES);
        foreach ($rows as $key => $row) {
            $match = $matches[$key] ?? ['ids' => [], 'total' => 0];
            if ($row['id'] === 0 && $match['total'] === 1) {
                $rows[$key]['id'] = $match['ids'][0];
            }
            $rows[$key]['match'] = $match;
        }
        $rows = $this->requestParser->mergeSame($rows);

        $products = $this->loadProducts(array_column($rows, 'id'));
        $stockProblems = $this->getStockProblems($rows, $products);
        $candidateIds = [];
        foreach ($rows as $row) {
            if ($row['id'] === 0) {
                $candidateIds[] = $row['match']['ids'];
            }
        }
        $candidates = array_column(
            $this->rowChecker->describeProducts(array_values(array_unique(array_merge(...$candidateIds)))),
            null,
            'id'
        );

        $result = [];
        foreach ($rows as $row) {
            $product = $products[$row['id']] ?? null;
            $result[] = $product
                ? $this->describeProduct($row, $product, $stockProblems[$row['id']] ?? '')
                : $this->describeUnknown($row, $candidates);
        }

        return $result;
    }

    /**
     * @param array<int, array<string, mixed>> $rows Rows from check()
     * @return array<string, mixed>
     */
    public function summarize(array $rows): array
    {
        $ready = array_filter($rows, static fn (array $row): bool => $row['status'] === self::STATUS_OK);
        $wholesale = $this->sum($ready, 'wholesale_price');
        $asked = $this->sum($ready, 'asked_price');

        return [
            'canSend' => $rows && count($ready) === count($rows),
            'ready' => count($ready),
            'open' => count($rows) - count($ready),
            'wholesale' => $this->format($wholesale),
            'saving' => $wholesale > 0
                ? sprintf('%s (%d%%)', $this->format($wholesale - $asked), $this->getPercent($wholesale, $asked))
                : $this->format(0.0),
            'total' => $this->format($asked),
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $rows Rows from check()
     * @param string $priceKey wholesale_price or asked_price
     */
    public function sum(array $rows, string $priceKey): float
    {
        return (float) array_sum(array_map(static fn (array $row): float => $row[$priceKey] * $row['qty'], $rows));
    }

    public function getMinQty(): int
    {
        return $this->minQuoteQty->get();
    }

    /**
     * @param int[] $ids
     * @return array<int, Product>
     */
    private function loadProducts(array $ids): array
    {
        $ids = array_values(array_unique(array_filter($ids)));
        if (!$ids) {
            return [];
        }

        $groupId = (int) $this->customerSession->getCustomerGroupId();
        $collection = $this->cardProducts->get($ids, ['required_options'])->addTierPriceData();
        // Loads the catalog rule prices of all products at once instead of one by one.
        $this->eventManager->dispatch('prepare_catalog_product_collection_prices', [
            'collection' => $collection,
            'store_id' => (int) $this->storeManager->getStore()->getId(),
        ]);

        $products = [];
        foreach ($collection as $product) {
            $products[(int) $product->getId()] = $product->setCustomerGroupId($groupId);
        }

        return $products;
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @param array<int, Product> $products
     * @return array<int, string> Message by product ID, only for products with a problem
     */
    private function getStockProblems(array $rows, array $products): array
    {
        $wanted = [];
        foreach ($rows as $row) {
            $product = $products[$row['id']] ?? null;
            if ($product && $row['qty'] > 0 && $this->canQuote($product)) {
                $wanted[$row['id']] = ['sku' => (string) $product->getSku(), 'qty' => (float) $row['qty']];
            }
        }

        $problems = [];
        foreach ($this->stockChecker->getShortages($wanted) as $productId => $available) {
            $problems[$productId] = $available > 0
                ? (string) __('This quantity is not possible. %1 pieces are available.', $available)
                : (string) __('This product is out of stock.');
        }

        return $problems;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function describeProduct(array $row, Product $product, string $stockProblem): array
    {
        $canQuote = $this->canQuote($product);
        $minQty = $this->getMinQty();
        // The price for at least the minimum: below it the cart charges the retail price.
        $wholesale = $canQuote ? $this->getPrice($product, max($minQty, $row['qty'])) : 0.0;
        $asked = $row['price'];

        $status = self::STATUS_ERROR;
        if (!$canQuote) {
            $message = __('This product has options, so it cannot be in a quote.');
        } elseif ($row['qty'] < $minQty) {
            $message = __('You can ask for a price from %1 pieces of a product.', $minQty);
        } elseif ($stockProblem !== '') {
            $message = $stockProblem;
        } elseif ($asked <= 0) {
            $status = self::STATUS_NOTE;
            $message = __('Enter the price you want for one piece.');
        } elseif ($asked >= $wholesale) {
            $message = __('Ask for less than the wholesale price of %1.', $this->format($wholesale));
        } else {
            $status = self::STATUS_OK;
            $message = __('%1% less than the wholesale price', $this->getPercent($wholesale, $asked));
        }

        return [
            'id' => $row['id'],
            'term' => '',
            'qty' => $row['qty'],
            'price' => $asked > 0 ? (string) $asked : '',
            'name' => (string) $product->getName(),
            'sku' => (string) $product->getSku(),
            'url' => (string) $product->getProductUrl(),
            'status' => $status,
            'message' => (string) $message,
            'wholesale' => $canQuote ? $this->format($wholesale) : '',
            'total' => $status === self::STATUS_OK ? $this->format($asked * $row['qty']) : '',
            'candidates' => [],
            'wholesale_price' => $wholesale,
            'asked_price' => $asked,
        ];
    }

    /**
     * A row that is not one single product: nothing was found, or the customer has to pick.
     *
     * @param array<string, mixed> $row
     * @param array<int, array<string, mixed>> $products Possible products of all rows, by ID
     * @return array<string, mixed>
     */
    private function describeUnknown(array $row, array $products): array
    {
        $candidates = [];
        foreach ($row['id'] === 0 ? $row['match']['ids'] : [] as $id) {
            if (isset($products[$id])) {
                $candidates[] = $products[$id];
            }
        }
        if (!$candidates) {
            $message = __('We could not find this product. Change the name or remove the row.');
        } elseif ($row['match']['total'] > count($candidates)) {
            $message = __('%1 products match. Choose one, or write more of the name.', $row['match']['total']);
        } else {
            $message = __('More than one product matches. Which one do you want?');
        }

        return [
            'id' => 0,
            'term' => $row['term'],
            'qty' => $row['qty'],
            'price' => $row['price'] > 0 ? (string) $row['price'] : '',
            'name' => $row['term'] !== '' ? $row['term'] : (string) __('Unknown product'),
            'sku' => '',
            'url' => '',
            'status' => self::STATUS_ERROR,
            'message' => (string) $message,
            'wholesale' => '',
            'total' => '',
            'candidates' => $candidates,
            'wholesale_price' => 0.0,
            'asked_price' => $row['price'],
        ];
    }

    private function canQuote(Product $product): bool
    {
        return in_array($product->getTypeId(), [Type::TYPE_SIMPLE, Type::TYPE_VIRTUAL], true)
            && !$product->getData('required_options');
    }

    /**
     * The price the cart starts from, in the currency of the store.
     */
    private function getPrice(Product $product, int $qty): float
    {
        return $this->priceCurrency->convertAndRound((float) $product->getFinalPrice($qty));
    }

    private function getPercent(float $from, float $to): int
    {
        return (int) round(($from - $to) / $from * 100);
    }

    private function format(float $amount): string
    {
        return $this->priceCurrency->format($amount, false);
    }
}
