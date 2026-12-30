<?php

declare(strict_types=1);

namespace B2B\HomeWidgets\Block\Widget;

use Magento\Catalog\Helper\Image as ImageHelper;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Model\ResourceModel\Product\Collection;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\CatalogInventory\Model\ResourceModel\Stock\Status as StockStatus;
use Magento\Customer\Model\Context as CustomerContext;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Http\Context as HttpContext;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Review\Model\ResourceModel\Review\SummaryFactory;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Widget\Block\BlockInterface;

class FeaturedProducts extends Template implements BlockInterface, IdentityInterface
{
    public const BADGE_BEST_SELLER = 'best_seller';
    public const BADGE_NEW = 'new';

    private const DEFAULT_PRODUCT_COUNT = 12;
    private const MAX_PRODUCT_COUNT = 20;
    private const FIVE_STAR_PERCENT = 100;
    private const IMAGE_ID = 'category_page_grid';
    private const IMAGE_WIDTH = 400;

    /**
     * @var string
     */
    protected $_template = 'B2B_HomeWidgets::widget/featured-products.phtml';

    /**
     * @var Product[]|null
     */
    private ?array $products = null;

    /**
     * @var array<int, string>
     */
    private array $badges = [];

    /**
     * @var array<int, float>|null
     */
    private ?array $wholesalePrices = null;

    public function __construct(
        Context $context,
        private readonly CollectionFactory $collectionFactory,
        private readonly SummaryFactory $summaryFactory,
        private readonly ResourceConnection $resourceConnection,
        private readonly StoreManagerInterface $storeManager,
        private readonly Visibility $visibility,
        private readonly ImageHelper $imageHelper,
        private readonly PriceCurrencyInterface $priceCurrency,
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly HttpContext $httpContext,
        private readonly StockStatus $stockStatus,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Slot 1: best seller, slot 2: newest product, then 5-star products.
     *
     * @return Product[]
     */
    public function getProducts(): array
    {
        if ($this->products !== null) {
            return $this->products;
        }

        $limit = $this->getProductCount();
        $products = [];

        $bestSellerId = $this->getBestSellerId();
        if ($bestSellerId) {
            $collection = $this->createCollection()->addIdFilter([$bestSellerId])->setPageSize(1);
            foreach ($collection as $product) {
                $products[(int)$product->getId()] = $product;
                $this->badges[(int)$product->getId()] = self::BADGE_BEST_SELLER;
            }
        }

        $newest = $this->createCollection()
            ->addAttributeToSort('created_at', 'DESC')
            ->setPageSize(1);
        if ($products) {
            $newest->addIdFilter(array_keys($products), true);
        }
        foreach ($newest as $product) {
            $products[(int)$product->getId()] = $product;
            $this->badges[(int)$product->getId()] = self::BADGE_NEW;
        }

        // 5-star products first, then any other visible product until the limit is reached.
        foreach ([true, false] as $fiveStarOnly) {
            if (count($products) >= $limit) {
                break;
            }
            $fill = $this->createCollection($fiveStarOnly)
                ->addAttributeToSort('created_at', 'DESC')
                ->setPageSize($limit - count($products));
            if ($products) {
                $fill->addIdFilter(array_keys($products), true);
            }
            foreach ($fill as $product) {
                $products[(int)$product->getId()] = $product;
            }
        }

        $this->products = array_slice($products, 0, $limit, true);

        return $this->products;
    }

    public function canAddDirectly(Product $product): bool
    {
        return in_array($product->getTypeId(), ['simple', 'virtual'], true)
            && !(int)$product->getData('required_options');
    }

    public function getAddToCartUrl(Product $product): string
    {
        return $this->getUrl('checkout/cart/add', ['product' => (int)$product->getId()]);
    }

    public function getHeading(): string
    {
        return trim((string)$this->getData('title'));
    }

    public function getBadge(Product $product): ?string
    {
        return $this->badges[(int)$product->getId()] ?? null;
    }

    public function getImageUrl(Product $product): string
    {
        return $this->imageHelper->init($product, self::IMAGE_ID)
            ->keepFrame(false)
            ->resize(self::IMAGE_WIDTH)
            ->getUrl();
    }

    /**
     * Star fill in percent (0-100) from the review summary.
     */
    public function getRatingPercent(Product $product): int
    {
        return max(0, min(100, (int)$product->getData('rating_summary')));
    }

    public function getReviewsCount(Product $product): int
    {
        return (int)$product->getData('reviews_count');
    }

    public function getFinalPrice(Product $product): string
    {
        return $this->priceCurrency->convertAndFormat($this->getPayablePrice($product), false);
    }

    /**
     * Regular price, only when it is higher than the price the customer pays.
     */
    public function getOldPrice(Product $product): ?string
    {
        $regular = (float)$product->getData('price');
        if ($regular > $this->getPayablePrice($product)) {
            return $this->priceCurrency->convertAndFormat($regular, false);
        }

        return null;
    }

    /**
     * On websites with "Require Approval" (Wholesale) everyone sees the Wholesale group price;
     * the cart still needs an account (guest checkout is off).
     */
    private function getPayablePrice(Product $product): float
    {
        $this->wholesalePrices ??= $this->loadWholesalePrices();

        return $this->wholesalePrices[(int)$product->getId()] ?? (float)$product->getData('min_price');
    }

    /**
     * @return array<int, float>
     */
    private function loadWholesalePrices(): array
    {
        if (!$this->scopeConfig->isSetFlag('customer/b2b_wholesale/require_approval', ScopeInterface::SCOPE_WEBSITE)) {
            return [];
        }

        $connection = $this->resourceConnection->getConnection();
        $groupId = (int)$connection->fetchOne(
            $connection->select()
                ->from($this->resourceConnection->getTableName('customer_group'), ['customer_group_id'])
                ->where('customer_group_code = ?', 'Wholesale')
        );
        if (!$groupId || (int)$this->httpContext->getValue(CustomerContext::CONTEXT_GROUP) === $groupId) {
            return [];
        }

        $ids = array_map('intval', array_keys($this->getProducts()));
        if (!$ids) {
            return [];
        }

        $select = $connection->select()
            ->from($this->resourceConnection->getTableName('catalogrule_product_price'), ['product_id', 'rule_price'])
            ->where('website_id = ?', (int)$this->storeManager->getWebsite()->getId())
            ->where('customer_group_id = ?', $groupId)
            ->where('rule_date = ?', $this->_localeDate->date()->format('Y-m-d'))
            ->where('product_id IN (?)', $ids);

        return array_map('floatval', $connection->fetchPairs($select));
    }

    /**
     * @inheritdoc
     */
    public function getIdentities(): array
    {
        $tags = [];
        foreach ($this->getProducts() as $product) {
            $tags[] = Product::CACHE_TAG . '_' . $product->getId();
        }

        return $tags;
    }

    private function createCollection(bool $fiveStarOnly = false): Collection
    {
        $storeId = (int)$this->storeManager->getStore()->getId();
        $collection = $this->collectionFactory->create();
        $collection->setStoreId($storeId)
            ->addStoreFilter($storeId)
            ->addAttributeToSelect(['name', 'small_image', 'price', 'required_options'])
            ->addAttributeToFilter('status', Status::STATUS_ENABLED)
            ->setVisibility($this->visibility->getVisibleInCatalogIds())
            ->addUrlRewrite()
            ->addPriceData();
        // Always in stock only, also when "Display Out of Stock Products" is on. The flag stops a second stock join.
        $this->stockStatus->addStockDataToCollection($collection, true);
        $collection->setFlag('has_stock_status_filter', true);
        $this->summaryFactory->create()->appendSummaryFieldsToCollection($collection, $storeId, 'product');
        if ($fiveStarOnly) {
            $collection->getSelect()->where('review_summary.rating_summary >= ?', self::FIVE_STAR_PERCENT);
        }

        return $collection;
    }

    /**
     * Top product by ordered quantity from the sales bestsellers report of the current store.
     * Empty until orders exist and Reports > Refresh Statistics has been run.
     */
    private function getBestSellerId(): ?int
    {
        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->from(
                $this->resourceConnection->getTableName('sales_bestsellers_aggregated_yearly'),
                ['product_id']
            )
            ->where('store_id = ?', (int)$this->storeManager->getStore()->getId())
            ->group('product_id')
            ->order('SUM(qty_ordered) DESC')
            ->limit(1);
        $id = $connection->fetchOne($select);

        return $id ? (int)$id : null;
    }

    private function getProductCount(): int
    {
        $count = (int)$this->getData('product_count');

        return $count > 0 ? min($count, self::MAX_PRODUCT_COUNT) : self::DEFAULT_PRODUCT_COUNT;
    }
}
