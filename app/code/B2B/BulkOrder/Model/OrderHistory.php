<?php

declare(strict_types=1);

namespace B2B\BulkOrder\Model;

use Magento\Catalog\Model\Product\Type;
use Magento\Framework\App\ResourceConnection;
use Magento\Sales\Model\Order;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Products a customer bought before, newest order first.
 */
class OrderHistory
{
    // Enough to find some different products without reading the full history.
    private const MAX_ITEMS = 200;

    public function __construct(
        private readonly ResourceConnection $resourceConnection,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    /**
     * @return array<int, array{qty: int, date: string}> By product ID
     */
    public function getLastProducts(int $customerId, int $limit): array
    {
        $connection = $this->resourceConnection->getConnection('sales');
        $select = $connection->select()
            ->from(
                ['o' => $this->resourceConnection->getTableName('sales_order', 'sales')],
                ['created_at']
            )
            ->join(
                ['i' => $this->resourceConnection->getTableName('sales_order_item', 'sales')],
                'i.order_id = o.entity_id',
                ['product_id', 'qty_ordered']
            )
            ->where('o.customer_id = ?', $customerId)
            ->where('o.store_id IN (?)', $this->storeManager->getWebsite()->getStoreIds())
            ->where('o.state != ?', Order::STATE_CANCELED)
            ->where('i.parent_item_id IS NULL')
            ->where('i.product_id IS NOT NULL')
            ->where('i.product_type IN (?)', [Type::TYPE_SIMPLE, Type::TYPE_VIRTUAL])
            ->order('o.entity_id DESC')
            ->limit(self::MAX_ITEMS);

        $products = [];
        foreach ($connection->fetchAll($select) as $row) {
            $products[(int) $row['product_id']] ??= [
                'qty' => max(1, (int) $row['qty_ordered']),
                'date' => (string) $row['created_at'],
            ];
        }

        return array_slice($products, 0, $limit, true);
    }
}
