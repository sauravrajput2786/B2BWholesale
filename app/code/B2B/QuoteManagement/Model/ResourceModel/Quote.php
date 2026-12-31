<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Model\ResourceModel;

use B2B\QuoteManagement\Model\Status;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * Quotes with their products and history.
 */
class Quote extends AbstractDb
{
    private const TABLE_ITEM = 'b2b_quote_item';
    private const TABLE_HISTORY = 'b2b_quote_history';

    protected function _construct()
    {
        $this->_init('b2b_quote', 'quote_id');
    }

    /**
     * @param array<int, array<string, mixed>> $items Column values by name
     */
    public function addItems(int $quoteId, array $items): void
    {
        $rows = array_map(static fn (array $item): array => ['quote_id' => $quoteId] + $item, $items);
        $this->getConnection()->insertMultiple($this->getTable(self::TABLE_ITEM), $rows);
    }

    /**
     * @return array<int, array<string, string|null>>
     */
    public function getItems(int $quoteId): array
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getTable(self::TABLE_ITEM))
            ->where('quote_id = ?', $quoteId)
            ->order('item_id ASC');

        return $connection->fetchAll($select);
    }

    public function addHistory(int $quoteId, string $author, string $status, string $comment = ''): void
    {
        $this->getConnection()->insert($this->getTable(self::TABLE_HISTORY), [
            'quote_id' => $quoteId,
            'author' => $author,
            'status' => $status,
            'comment' => $comment === '' ? null : $comment,
        ]);
    }

    /**
     * @return array<int, array<string, string|null>> Newest first
     */
    public function getHistory(int $quoteId): array
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getTable(self::TABLE_HISTORY))
            ->where('quote_id = ?', $quoteId)
            ->order('history_id DESC');

        return $connection->fetchAll($select);
    }

    /**
     * Changes a quote only while it has one of the given statuses, so two people cannot both answer it.
     *
     * @param string[] $from Allowed current statuses
     * @param array<string, mixed> $values New values, with the new status
     */
    public function changeIfStatus(int $quoteId, array $from, array $values): bool
    {
        $changed = $this->getConnection()->update(
            $this->getMainTable(),
            $values,
            ['quote_id = ?' => $quoteId, 'status IN (?)' => $from]
        );

        return $changed === 1;
    }

    /**
     * @param int $itemId
     * @param string $answer One of Status::ANSWER_*
     * @param float|null $price Null for a rejected product
     */
    public function setItemAnswer(int $itemId, string $answer, ?float $price): void
    {
        $this->getConnection()->update(
            $this->getTable(self::TABLE_ITEM),
            ['answer' => $answer, 'offered_price' => $price],
            ['item_id = ?' => $itemId]
        );
    }

    /**
     * The customer's answer to an open offer. One UPDATE checks owner, status and date,
     * so two clicks at the same time cannot both win.
     *
     * @param string[] $from Allowed current statuses
     * @param string $today Y-m-d
     */
    public function answerOffer(int $quoteId, int $customerId, array $from, string $status, string $today): bool
    {
        $changed = $this->getConnection()->update($this->getMainTable(), ['status' => $status], [
            'quote_id = ?' => $quoteId,
            'customer_id = ?' => $customerId,
            'status IN (?)' => $from,
            'expires_at IS NULL OR expires_at >= ?' => $today,
        ]);

        return $changed === 1;
    }

    /**
     * Offers with a last day before the given day that are not marked as expired yet.
     *
     * @param string $day Y-m-d
     * @return array<int, array<string, string|null>>
     */
    public function getOffersEndedBefore(string $day): array
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getMainTable(), ['quote_id', 'store_id', 'expires_at'])
            ->where('status IN (?)', Status::CAN_EXPIRE)
            ->where('expires_at < ?', $day);

        return $connection->fetchAll($select);
    }

    /**
     * What was agreed for the quoted lines of a cart.
     *
     * @param int[] $itemIds
     * @return array<int, array<string, string|null>> By item ID
     */
    public function getCartTerms(array $itemIds): array
    {
        if (!$itemIds) {
            return [];
        }
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from(
                ['item' => $this->getTable(self::TABLE_ITEM)],
                ['item_id', 'quote_id', 'qty', 'offered_price', 'wholesale_price']
            )
            ->join(
                ['quote' => $this->getMainTable()],
                'quote.quote_id = item.quote_id',
                ['customer_id', 'status', 'expires_at', 'currency_code']
            )
            ->where('item.item_id IN (?)', $itemIds, \Zend_Db::INT_TYPE);

        return $connection->fetchAssoc($select);
    }

    /**
     * Links an accepted quote to its order. One UPDATE checks everything, so only one order can get the quote.
     *
     * @param string $today Y-m-d
     */
    public function markOrdered(int $quoteId, int $customerId, int $orderId, string $today): bool
    {
        $values = ['status' => Status::CONVERTED, 'order_id' => $orderId];
        $changed = $this->getConnection()->update($this->getMainTable(), $values, [
            'quote_id = ?' => $quoteId,
            'customer_id = ?' => $customerId,
            'status = ?' => Status::ACCEPTED,
            'expires_at IS NULL OR expires_at >= ?' => $today,
        ]);

        return $changed === 1;
    }
}
