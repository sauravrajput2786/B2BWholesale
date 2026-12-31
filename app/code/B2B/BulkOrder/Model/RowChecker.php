<?php

declare(strict_types=1);

namespace B2B\BulkOrder\Model;

use B2B\Marketplace\Model\CardProducts;
use B2B\WholesalePricing\Model\MinQtyRule;
use B2B\WholesalePricing\Plugin\RetailPriceBelowMinQty;
use Magento\Catalog\Helper\Data as CatalogHelper;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Type;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\InventorySalesApi\Api\AreProductsSalableForRequestedQtyInterface;
use Magento\InventorySalesApi\Api\Data\IsProductSalableForRequestedQtyRequestInterfaceFactory;
use Magento\InventorySalesApi\Api\Data\IsProductSalableForRequestedQtyResultInterface;
use Magento\InventorySalesApi\Api\GetProductSalableQtyInterface;
use Magento\InventorySalesApi\Model\StockByWebsiteIdResolverInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Product, price and stock of the bulk order rows. Pieces that are already in the cart count too,
 * because the cart adds them to the new ones.
 */
class RowChecker
{
    public const STATUS_OK = 'ok';
    public const STATUS_NOTE = 'note';
    public const STATUS_ERROR = 'error';

    private const MAX_CANDIDATES = 6;

    // Stock errors of Magento; the other errors are about minimum, maximum and steps of the quantity.
    private const STOCK_ERROR_CODES = [
        'back_order',
        'manage_stock',
        'is_any_source_item_in_stock',
        'is_salable_with_reservations',
        'requested-sku-is-not-assigned',
    ];

    public function __construct(
        private readonly ProductFinder $productFinder,
        private readonly CardProducts $cardProducts,
        private readonly MinQtyRule $minQtyRule,
        private readonly CatalogHelper $catalogHelper,
        private readonly CheckoutSession $checkoutSession,
        private readonly CustomerSession $customerSession,
        private readonly StoreManagerInterface $storeManager,
        private readonly PriceCurrencyInterface $priceCurrency,
        private readonly ManagerInterface $eventManager,
        private readonly StockByWebsiteIdResolverInterface $stockByWebsiteIdResolver,
        private readonly AreProductsSalableForRequestedQtyInterface $areProductsSalable,
        private readonly IsProductSalableForRequestedQtyRequestInterfaceFactory $salableRequestFactory,
        private readonly GetProductSalableQtyInterface $getProductSalableQty
    ) {
    }

    /**
     * @param array<int, array{id: int, term: string, qty: int}> $rows
     * @return array<int, array<string, mixed>>
     */
    public function check(array $rows): array
    {
        $terms = [];
        foreach ($rows as $key => $row) {
            if ($row['id'] === 0) {
                $terms[$key] = $row['term'];
            }
        }
        $matches = $this->productFinder->find($terms, self::MAX_CANDIDATES);
        foreach ($matches as $key => $match) {
            if ($match['total'] === 1) {
                $rows[$key]['id'] = $match['ids'][0];
            }
        }
        $rows = $this->mergeSameProducts($rows);

        $products = $this->loadProducts(array_merge(array_column($rows, 'id'), ...array_column($matches, 'ids')));
        $inCart = $this->getCartQuantities();
        $inSameLine = $this->getCartQuantities(true);
        $stock = $this->checkStock($rows, $products, $inCart);

        $result = [];
        foreach ($rows as $key => $row) {
            $product = $products[$row['id']] ?? null;
            $result[] = $product
                ? $this->checkProduct(
                    $row,
                    $product,
                    $inCart[$row['id']] ?? 0.0,
                    $inSameLine[$row['id']] ?? 0.0,
                    $stock[$row['id']] ?? null
                )
                : $this->describeUnknown($row, $matches[$key] ?? ['ids' => [], 'total' => 0], $products);
        }

        return $result;
    }

    /**
     * @param array<int, array<string, mixed>> $rows Rows from check()
     * @return array{ready: int, pieces: int, errors: int, total: string}
     */
    public function summarize(array $rows): array
    {
        $ready = array_filter($rows, static fn (array $row): bool => $row['status'] !== self::STATUS_ERROR);

        return [
            'ready' => count($ready),
            'pieces' => (int) array_sum(array_column($ready, 'qty')),
            'errors' => count($rows) - count($ready),
            'total' => $this->format((float) array_sum(array_column($ready, 'amount'))),
        ];
    }

    /**
     * Name, SKU and wholesale price of products, in the order of the IDs. Used for suggestions and "Order again".
     *
     * @param int[] $ids
     * @return array<int, array{id: int, name: string, sku: string, price: string}>
     */
    public function describeProducts(array $ids): array
    {
        return $this->describeLoaded($ids, $this->loadProducts($ids));
    }

    public function getMinQty(): int
    {
        return $this->minQtyRule->getMinQty($this->getWebsiteId());
    }

    /**
     * @param int[] $ids
     * @param array<int, Product> $products
     * @return array<int, array{id: int, name: string, sku: string, price: string}>
     */
    private function describeLoaded(array $ids, array $products): array
    {
        $minQty = (float) $this->getMinQty();
        $result = [];
        foreach ($ids as $id) {
            $product = $products[$id] ?? null;
            if ($product) {
                $result[] = [
                    'id' => $id,
                    'name' => (string) $product->getName(),
                    'sku' => (string) $product->getSku(),
                    // A product with options has no single price.
                    'price' => $this->canOrder($product) ? $this->format($this->getPrice($product, $minQty)) : '',
                ];
            }
        }

        return $result;
    }

    /**
     * The same product on two lines becomes one row, like in the cart. So does the same unclear name.
     *
     * @param array<int, array{id: int, term: string, qty: int}> $rows
     * @return array<int, array{id: int, term: string, qty: int}>
     */
    private function mergeSameProducts(array $rows): array
    {
        $firstKeys = [];
        foreach ($rows as $key => $row) {
            $same = $row['id'] > 0 ? 'id:' . $row['id'] : 'term:' . mb_strtolower($row['term']);
            if (isset($firstKeys[$same])) {
                $rows[$firstKeys[$same]]['qty'] += $row['qty'];
                unset($rows[$key]);
                continue;
            }
            $firstKeys[$same] = $key;
        }

        return $rows;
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

        $collection = $this->cardProducts->get($ids, ['required_options']);
        $collection->addTierPriceData();
        // Loads the catalog rule prices of all products at once instead of one by one.
        $this->eventManager->dispatch('prepare_catalog_product_collection_prices', [
            'collection' => $collection,
            'store_id' => (int) $this->storeManager->getStore()->getId(),
        ]);

        $products = [];
        foreach ($collection as $product) {
            $product->setCustomerGroupId((int) $this->customerSession->getCustomerGroupId());
            $products[(int) $product->getId()] = $product;
        }

        return $products;
    }

    /**
     * Lines with an own price, like the products of a price quote, stay separate in the cart. They need stock,
     * but new pieces are not added to them, so they do not count for the price of the new pieces.
     *
     * @param bool $withoutOwnPrice True for the pieces that count for the price
     * @return array<int, float> Quantity by product ID
     */
    private function getCartQuantities(bool $withoutOwnPrice = false): array
    {
        $quantities = [];
        foreach ($this->checkoutSession->getQuote()->getAllVisibleItems() as $item) {
            if ($withoutOwnPrice && $item->getCustomPrice() !== null) {
                continue;
            }
            $productId = (int) $item->getProductId();
            $quantities[$productId] = ($quantities[$productId] ?? 0.0) + (float) $item->getQty();
        }

        return $quantities;
    }

    /**
     * @param array<int, array{id: int, term: string, qty: int}> $rows
     * @param array<int, Product> $products
     * @param array<int, float> $inCart
     * @return array<int, IsProductSalableForRequestedQtyResultInterface> By product ID
     */
    private function checkStock(array $rows, array $products, array $inCart): array
    {
        $requests = [];
        foreach ($rows as $row) {
            $product = $products[$row['id']] ?? null;
            if ($product && $row['qty'] > 0 && $this->canOrder($product)) {
                $requests[$row['id']] = $this->salableRequestFactory->create([
                    'sku' => (string) $product->getSku(),
                    'qty' => $row['qty'] + ($inCart[$row['id']] ?? 0.0),
                ]);
            }
        }
        if (!$requests) {
            return [];
        }

        // The results come back in the order of the requests.
        return array_combine(
            array_keys($requests),
            $this->areProductsSalable->execute(array_values($requests), $this->getStockId())
        );
    }

    /**
     * @param array{id: int, term: string, qty: int} $row
     * @param Product $product
     * @param float $inCart All pieces in the cart, for the stock
     * @param float $inSameLine Pieces in the cart that count for the price
     * @param IsProductSalableForRequestedQtyResultInterface|null $stock
     * @return array<string, mixed>
     */
    private function checkProduct(
        array $row,
        Product $product,
        float $inCart,
        float $inSameLine,
        ?IsProductSalableForRequestedQtyResultInterface $stock
    ): array {
        $result = [
            'id' => $row['id'],
            'term' => '',
            'qty' => $row['qty'],
            'name' => (string) $product->getName(),
            'sku' => (string) $product->getSku(),
            'url' => (string) $product->getProductUrl(),
            'status' => self::STATUS_ERROR,
            'message' => '',
            'price' => '',
            'total' => '',
            'amount' => 0.0,
            'stock' => '',
            'candidates' => [],
        ];

        if (!$this->canOrder($product)) {
            $result['message'] = (string) __('This product has options. Choose them on the product page.');

            return $result;
        }

        $price = $this->getPrice($product, max(1, $row['qty']) + $inSameLine);
        $paysRetail = (bool) $product->getData(RetailPriceBelowMinQty::FALLBACK_FLAG);
        $result['price'] = $this->format($price);

        if ($row['qty'] < 1) {
            $result['message'] = (string) __('Enter a quantity of 1 or more.');

            return $result;
        }
        if ($stock === null || !$stock->isSalable()) {
            return array_merge($result, $this->describeStockProblem($product, $inCart, $stock));
        }

        $result['stock'] = (string) __('In stock');
        $result['status'] = self::STATUS_OK;
        $result['message'] = (string) __('Wholesale price');
        $result['amount'] = $price * $row['qty'];
        $result['total'] = $this->format($result['amount']);

        if ($paysRetail) {
            $minQty = $this->getMinQty();
            $result['status'] = self::STATUS_NOTE;
            $result['message'] = (string) __(
                'Retail price. Buy %1 more to pay %2 each.',
                ceil($minQty - $row['qty'] - $inSameLine),
                $this->format($this->getPrice($product, (float) $minQty))
            );
        }

        return $result;
    }

    /**
     * @return array{message: string, stock: string}
     */
    private function describeStockProblem(
        Product $product,
        float $inCart,
        ?IsProductSalableForRequestedQtyResultInterface $stock
    ): array {
        foreach ($stock ? $stock->getErrors() : [] as $error) {
            if (!$this->isStockError($error->getCode())) {
                return ['message' => $error->getMessage(), 'stock' => ''];
            }
        }

        $salable = max(0.0, $this->getProductSalableQty->execute((string) $product->getSku(), $this->getStockId()));
        if ($salable <= 0) {
            return [
                'message' => (string) __('This product is out of stock.'),
                'stock' => (string) __('Out of stock'),
            ];
        }

        return [
            'message' => (string) ($inCart > 0
                ? __('Only %1 pieces available, and %2 are already in your cart.', $salable, $inCart)
                : __('Only %1 pieces available. Lower the quantity.', $salable)),
            'stock' => (string) __('%1 left', $salable),
        ];
    }

    private function isStockError(string $code): bool
    {
        foreach (self::STOCK_ERROR_CODES as $prefix) {
            if (str_starts_with($code, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * A row that is not one single product: nothing was found, or the customer has to pick.
     *
     * @param array{id: int, term: string, qty: int} $row
     * @param array{ids: int[], total: int} $match
     * @param array<int, Product> $products
     * @return array<string, mixed>
     */
    private function describeUnknown(array $row, array $match, array $products): array
    {
        $candidates = $this->describeLoaded($match['ids'], $products);
        if (!$candidates) {
            $message = __('We could not find this product. Change the name or remove the row.');
        } elseif ($match['total'] > count($match['ids'])) {
            $message = __(
                '%1 products match. Choose one, or write more of the name to see others.',
                $match['total']
            );
        } else {
            $message = __('More than one product matches. Which one do you want?');
        }

        return [
            'id' => 0,
            'term' => $row['term'],
            'qty' => $row['qty'],
            'name' => $row['term'] !== '' ? $row['term'] : (string) __('Unknown product'),
            'sku' => '',
            'url' => '',
            'status' => self::STATUS_ERROR,
            'message' => (string) $message,
            'price' => '',
            'total' => '',
            'amount' => 0.0,
            'stock' => '',
            'candidates' => $candidates,
        ];
    }

    /**
     * Products with choices need their own page; the bulk order only takes a quantity.
     */
    private function canOrder(Product $product): bool
    {
        return in_array($product->getTypeId(), [Type::TYPE_SIMPLE, Type::TYPE_VIRTUAL], true)
            && !$product->getData('required_options');
    }

    /**
     * The price the cart will charge for this quantity, in the store currency.
     */
    private function getPrice(Product $product, float $qty): float
    {
        $price = (float) $this->catalogHelper->getTaxPrice($product, (float) $product->getFinalPrice($qty));

        return $this->priceCurrency->convertAndRound($price);
    }

    private function format(float $amount): string
    {
        return $this->priceCurrency->format($amount, false);
    }

    private function getStockId(): int
    {
        return (int) $this->stockByWebsiteIdResolver->execute($this->getWebsiteId())->getStockId();
    }

    private function getWebsiteId(): int
    {
        return (int) $this->storeManager->getStore()->getWebsiteId();
    }
}
