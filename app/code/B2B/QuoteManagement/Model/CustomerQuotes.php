<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Model;

use B2B\QuoteManagement\Model\Email\Queue;
use B2B\QuoteManagement\Model\ResourceModel\Quote as QuoteResource;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * What a customer can do with quotes: send one, open an own one, and answer an offer.
 */
class CustomerQuotes
{
    public function __construct(
        private readonly QuoteFactory $quoteFactory,
        private readonly QuoteResource $quoteResource,
        private readonly RequestChecker $requestChecker,
        private readonly StoreManagerInterface $storeManager,
        private readonly TimezoneInterface $timezone,
        private readonly Queue $emailQueue
    ) {
    }

    /**
     * @param array<int, array<string, mixed>> $rows Rows from RequestChecker, all of them without a problem
     */
    public function create(int $customerId, array $rows, string $note): Quote
    {
        $store = $this->storeManager->getStore();
        $quote = $this->quoteFactory->create();
        $quote->addData([
            'customer_id' => $customerId,
            'website_id' => (int) $store->getWebsiteId(),
            'store_id' => (int) $store->getId(),
            'status' => Status::SUBMITTED,
            'currency_code' => $store->getCurrentCurrencyCode(),
            'item_count' => count($rows),
            'wholesale_total' => $this->requestChecker->sum($rows, 'wholesale_price'),
            'asked_total' => $this->requestChecker->sum($rows, 'asked_price'),
        ]);
        $items = array_map(static fn (array $row): array => [
            'product_id' => $row['id'],
            'sku' => $row['sku'],
            'name' => $row['name'],
            'qty' => $row['qty'],
            'wholesale_price' => $row['wholesale_price'],
            'asked_price' => $row['asked_price'],
        ], $rows);

        $this->inTransaction(function () use ($quote, $items, $note): void {
            $this->quoteResource->save($quote);
            $quoteId = (int) $quote->getId();
            $this->quoteResource->addItems($quoteId, $items);
            $this->quoteResource->addHistory($quoteId, Status::AUTHOR_CUSTOMER, Status::SUBMITTED, $note);
        });
        $this->emailQueue->add((int) $quote->getId(), Status::SUBMITTED);

        return $quote;
    }

    /**
     * @return Quote|null Null when the quote does not exist or belongs to someone else
     */
    public function get(int $quoteId, int $customerId): ?Quote
    {
        $quote = $this->quoteFactory->create();
        $this->quoteResource->load($quote, $quoteId);

        return $quote->getId() && (int) $quote->getData('customer_id') === $customerId ? $quote : null;
    }

    /**
     * @param string $status Status::ACCEPTED or Status::DECLINED
     * @return bool False when there is no open offer for this customer
     */
    public function answer(int $quoteId, int $customerId, string $status): bool
    {
        $answered = false;
        $this->inTransaction(function () use ($quoteId, $customerId, $status, &$answered): void {
            $answered = $this->quoteResource->answerOffer(
                $quoteId,
                $customerId,
                Status::OFFERED,
                $status,
                $this->getToday()
            );
            if ($answered) {
                $this->quoteResource->addHistory($quoteId, Status::AUTHOR_CUSTOMER, $status);
            }
        });
        if ($answered) {
            $this->emailQueue->add($quoteId, $status);
        }

        return $answered;
    }

    /**
     * Today in the time zone of the store, as Y-m-d.
     */
    public function getToday(): string
    {
        return $this->timezone->date()->format('Y-m-d');
    }

    private function inTransaction(callable $work): void
    {
        $this->quoteResource->beginTransaction();
        try {
            $work();
            $this->quoteResource->commit();
        } catch (\Throwable $e) {
            $this->quoteResource->rollBack();
            throw $e;
        }
    }
}
