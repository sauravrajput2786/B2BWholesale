<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Cron;

use B2B\QuoteManagement\Model\Email\Queue;
use B2B\QuoteManagement\Model\ResourceModel\Quote as QuoteResource;
use B2B\QuoteManagement\Model\Status;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Psr\Log\LoggerInterface;

/**
 * Marks offers as expired after their last day and tells the customer.
 * The shop already refuses such an offer by its date, so it does not depend on this job.
 */
class ExpireOffers
{
    // The place where a new day starts first.
    private const FIRST_TIME_ZONE = 'Pacific/Kiritimati';

    public function __construct(
        private readonly QuoteResource $quoteResource,
        private readonly Queue $emailQueue,
        private readonly TimezoneInterface $timezone,
        private readonly LoggerInterface $logger
    ) {
    }

    public function execute(): void
    {
        $latestToday = (new \DateTimeImmutable('now', new \DateTimeZone(self::FIRST_TIME_ZONE)))->format('Y-m-d');
        $todayByStore = [];
        foreach ($this->quoteResource->getOffersEndedBefore($latestToday) as $offer) {
            $storeId = $offer['store_id'];
            $todayByStore[(int) $storeId] ??= $this->timezone->scopeDate($storeId)->format('Y-m-d');
            if ($offer['expires_at'] < $todayByStore[(int) $storeId]) {
                $this->expire((int) $offer['quote_id']);
            }
        }
    }

    /**
     * One bad quote is logged and does not stop the others.
     */
    private function expire(int $quoteId): void
    {
        $this->quoteResource->beginTransaction();
        try {
            // False when the quote got another status a moment ago.
            $isExpired = $this->quoteResource->changeIfStatus(
                $quoteId,
                Status::CAN_EXPIRE,
                ['status' => Status::EXPIRED]
            );
            if ($isExpired) {
                $this->quoteResource->addHistory($quoteId, Status::AUTHOR_SYSTEM, Status::EXPIRED);
            }
            $this->quoteResource->commit();
        } catch (\Exception $e) {
            $this->quoteResource->rollBack();
            $this->logger->error(
                'B2B_QuoteManagement: could not expire quote ID ' . $quoteId,
                ['exception' => $e]
            );

            return;
        }

        if ($isExpired) {
            $this->emailQueue->add($quoteId, Status::EXPIRED);
        }
    }
}
