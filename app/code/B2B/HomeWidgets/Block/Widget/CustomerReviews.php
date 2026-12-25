<?php

declare(strict_types=1);

namespace B2B\HomeWidgets\Block\Widget;

use Magento\Catalog\Model\Product;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Review\Model\Review;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Widget\Block\BlockInterface;

/**
 * Newest approved 5-star product reviews of the current store view, written by registered customers
 * (guest and sample-data reviews are never shown).
 * Retail and Wholesale are separate store views, so each site shows its own customers' reviews.
 */
class CustomerReviews extends Template implements BlockInterface, IdentityInterface
{
    private const DEFAULT_REVIEW_COUNT = 8;
    private const MAX_REVIEW_COUNT = 20;
    private const FIVE_STARS = 5;

    /**
     * @var string
     */
    protected $_template = 'B2B_HomeWidgets::widget/customer-reviews.phtml';

    /**
     * @var array<int, array<string, mixed>>|null
     */
    private ?array $reviews = null;

    public function __construct(
        Context $context,
        private readonly ResourceConnection $resourceConnection,
        private readonly StoreManagerInterface $storeManager,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function getHeading(): string
    {
        return trim((string)$this->getData('title'));
    }

    /**
     * The heading with its last two words split off, so the template can colour them.
     *
     * @return string[] [plain part, accent part]
     */
    public function getHeadingParts(): array
    {
        $words = preg_split('/\s+/', $this->getHeading(), -1, PREG_SPLIT_NO_EMPTY);
        if (count($words) < 3) {
            return [implode(' ', $words), ''];
        }

        return [implode(' ', array_slice($words, 0, -2)), implode(' ', array_slice($words, -2))];
    }

    public function getBadgeText(): string
    {
        return trim((string)$this->getData('badge'));
    }

    public function getSubtitle(): string
    {
        $text = $this->getData('subtitle');

        return $text === null ? (string)__('Real feedback from verified customers') : trim((string)$text);
    }

    /**
     * Each item: detail, name, initial, photo URL (or null), verified.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getReviews(): array
    {
        if ($this->reviews !== null) {
            return $this->reviews;
        }

        $rows = $this->loadReviewRows();
        $customers = $this->loadCustomerNames(array_column($rows, 'customer_id'));
        $buyers = $this->loadBuyers($rows);
        $photos = $this->loadPhotos(array_column($rows, 'customer_id'));

        $this->reviews = [];
        foreach ($rows as $row) {
            $customerId = (int)$row['customer_id'];
            $name = $customers[$customerId] ?? trim((string)$row['nickname']);
            $this->reviews[] = [
                'id' => (int)$row['review_id'],
                'product_id' => (int)$row['entity_pk_value'],
                'detail' => (string)$row['detail'],
                'name' => $name,
                'initial' => mb_strtoupper(mb_substr($name, 0, 1)),
                'photo' => $photos[$customerId] ?? null,
                'verified' => isset($buyers[$customerId . '-' . $row['entity_pk_value']]),
            ];
        }

        return $this->reviews;
    }

    /**
     * @inheritdoc
     */
    public function getIdentities(): array
    {
        $tags = [Review::CACHE_TAG];
        foreach ($this->getReviews() as $review) {
            $tags[] = Product::CACHE_TAG . '_' . $review['product_id'];
        }

        return array_values(array_unique($tags));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function loadReviewRows(): array
    {
        $connection = $this->resourceConnection->getConnection();
        $table = fn(string $name): string => $this->resourceConnection->getTableName($name);

        $select = $connection->select()
            ->from(['r' => $table('review')], ['review_id', 'entity_pk_value'])
            ->join(['e' => $table('review_entity')], 'e.entity_id = r.entity_id', [])
            ->join(['d' => $table('review_detail')], 'd.review_id = r.review_id', ['detail', 'nickname', 'customer_id'])
            ->join(['s' => $table('review_store')], 's.review_id = r.review_id', [])
            ->join(['v' => $table('rating_option_vote')], 'v.review_id = r.review_id', [])
            ->where('e.entity_code = ?', Review::ENTITY_PRODUCT_CODE)
            ->where('r.status_id = ?', Review::STATUS_APPROVED)
            ->where('d.customer_id IS NOT NULL')
            ->where('s.store_id = ?', (int)$this->storeManager->getStore()->getId())
            ->group('r.review_id')
            ->having('MIN(v.value) = ?', self::FIVE_STARS)
            ->order('r.created_at DESC')
            ->limit($this->getReviewCount());

        return $connection->fetchAll($select);
    }

    /**
     * Public name is "First L." so the full name is never shown.
     *
     * @param array<int, mixed> $customerIds
     * @return array<int, string>
     */
    private function loadCustomerNames(array $customerIds): array
    {
        $customerIds = array_filter(array_map('intval', $customerIds));
        if (!$customerIds) {
            return [];
        }

        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->from($this->resourceConnection->getTableName('customer_entity'), ['entity_id', 'firstname', 'lastname'])
            ->where('entity_id IN (?)', $customerIds);

        $names = [];
        foreach ($connection->fetchAll($select) as $row) {
            $last = mb_substr(trim((string)$row['lastname']), 0, 1);
            $names[(int)$row['entity_id']] = trim($row['firstname'] . ($last !== '' ? ' ' . $last . '.' : ''));
        }

        return $names;
    }

    /**
     * Profile photo URLs (attribute profile_photo, served by the B2B_WholesaleCustomer photo controller).
     *
     * @param array<int, mixed> $customerIds
     * @return array<int, string>
     */
    private function loadPhotos(array $customerIds): array
    {
        $customerIds = array_filter(array_map('intval', $customerIds));
        if (!$customerIds) {
            return [];
        }

        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->from(['v' => $this->resourceConnection->getTableName('customer_entity_varchar')], ['entity_id', 'value'])
            ->join(['a' => $this->resourceConnection->getTableName('eav_attribute')], 'a.attribute_id = v.attribute_id', [])
            ->join(['t' => $this->resourceConnection->getTableName('eav_entity_type')], 't.entity_type_id = a.entity_type_id', [])
            ->where('t.entity_type_code = ?', 'customer')
            ->where('a.attribute_code = ?', 'profile_photo')
            ->where('v.entity_id IN (?)', $customerIds)
            ->where('v.value IS NOT NULL AND v.value != ?', '');

        $photos = [];
        foreach ($connection->fetchPairs($select) as $customerId => $value) {
            $photos[(int)$customerId] = $this->getUrl(
                'b2bphoto/view/index',
                ['id' => (int)$customerId, 'v' => substr(md5((string)$value), 0, 8)]
            );
        }

        return $photos;
    }

    /**
     * Customer and product pairs with a real, not cancelled order.
     *
     * @param array<int, array<string, mixed>> $rows
     * @return array<string, bool>
     */
    private function loadBuyers(array $rows): array
    {
        $customerIds = array_filter(array_map('intval', array_column($rows, 'customer_id')));
        $productIds = array_map('intval', array_column($rows, 'entity_pk_value'));
        if (!$customerIds || !$productIds) {
            return [];
        }

        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()->distinct()
            ->from(['o' => $this->resourceConnection->getTableName('sales_order')], ['customer_id'])
            ->join(
                ['i' => $this->resourceConnection->getTableName('sales_order_item')],
                'i.order_id = o.entity_id',
                ['product_id']
            )
            ->where('o.customer_id IN (?)', $customerIds)
            ->where('i.product_id IN (?)', $productIds)
            ->where('o.state != ?', 'canceled');

        $buyers = [];
        foreach ($connection->fetchAll($select) as $row) {
            $buyers[$row['customer_id'] . '-' . $row['product_id']] = true;
        }

        return $buyers;
    }

    private function getReviewCount(): int
    {
        $count = (int)$this->getData('review_count');

        return $count > 0 ? min($count, self::MAX_REVIEW_COUNT) : self::DEFAULT_REVIEW_COUNT;
    }
}
