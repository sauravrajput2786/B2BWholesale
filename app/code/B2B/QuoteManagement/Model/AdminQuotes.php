<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Model;

use B2B\QuoteManagement\Model\Email\Queue;
use B2B\QuoteManagement\Model\ResourceModel\Quote as QuoteResource;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * What an admin can do with quotes: open one, and answer it once.
 */
class AdminQuotes
{
    private const XML_PATH_OFFER_DAYS = 'customer/b2b_quotes/offer_days';

    public function __construct(
        private readonly QuoteFactory $quoteFactory,
        private readonly QuoteResource $quoteResource,
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly TimezoneInterface $timezone,
        private readonly Queue $emailQueue
    ) {
    }

    public function get(int $quoteId): ?Quote
    {
        $quote = $this->quoteFactory->create();
        $this->quoteResource->load($quote, $quoteId);

        return $quote->getId() ? $quote : null;
    }

    /**
     * A new quote is "Under review" from the moment somebody who can answer opens it.
     */
    public function startReview(Quote $quote): void
    {
        if ($quote->getStatus() !== Status::SUBMITTED) {
            return;
        }

        $quoteId = (int) $quote->getId();
        $values = ['status' => Status::UNDER_REVIEW];
        if ($this->quoteResource->changeIfStatus($quoteId, [Status::SUBMITTED], $values)) {
            $this->quoteResource->addHistory($quoteId, Status::AUTHOR_ADMIN, Status::UNDER_REVIEW);
            $quote->setData('status', Status::UNDER_REVIEW);
        }
    }

    /**
     * @param Quote $quote
     * @param array<int|string, mixed> $answers One of Status::ANSWER_* by item ID
     * @param array<int|string, mixed> $prices Offered price by item ID, only used for a new price
     * @param string $expiresAt Y-m-d, last day of the offer
     * @param string $comment
     * @return string The new status
     * @throws LocalizedException When something is missing or wrong
     */
    public function answer(Quote $quote, array $answers, array $prices, string $expiresAt, string $comment): string
    {
        $quoteId = (int) $quote->getId();
        $offer = [];
        $total = 0.0;
        foreach ($this->quoteResource->getItems($quoteId) as $item) {
            $itemId = (int) $item['item_id'];
            $offer[$itemId] = $this->readAnswer($item, $answers[$itemId] ?? null, $prices[$itemId] ?? null);
            $total += (float) $offer[$itemId]['price'] * (int) $item['qty'];
        }

        $given = array_unique(array_column($offer, 'answer'));
        $status = match (true) {
            $given === [Status::ANSWER_REJECTED] => Status::REJECTED,
            $given === [Status::ANSWER_AGREED] => Status::APPROVED,
            default => Status::COUNTERED,
        };
        $values = ['status' => $status];
        if ($status !== Status::REJECTED) {
            $values['offered_total'] = $total;
            $values['expires_at'] = $this->readExpiryDate($expiresAt, $this->getToday($quote));
        }

        $this->quoteResource->beginTransaction();
        try {
            if (!$this->quoteResource->changeIfStatus($quoteId, Status::OPEN, $values)) {
                throw new LocalizedException(__('This quote was already answered.'));
            }
            foreach ($offer as $itemId => $answer) {
                $this->quoteResource->setItemAnswer($itemId, $answer['answer'], $answer['price']);
            }
            $this->quoteResource->addHistory($quoteId, Status::AUTHOR_ADMIN, $status, $comment);
            $this->quoteResource->commit();
        } catch (\Throwable $e) {
            $this->quoteResource->rollBack();
            throw $e;
        }
        $this->emailQueue->add($quoteId, $status);

        return $status;
    }

    /**
     * Today in the time zone of the customer's store, as Y-m-d.
     */
    public function getToday(Quote $quote): string
    {
        return $this->timezone->scopeDate($quote->getData('store_id'))->format('Y-m-d');
    }

    /**
     * The date that is filled in for a new offer, as Y-m-d.
     */
    public function getDefaultExpiryDate(Quote $quote): string
    {
        $days = (int) $this->scopeConfig->getValue(
            self::XML_PATH_OFFER_DAYS,
            ScopeInterface::SCOPE_WEBSITE,
            $quote->getData('website_id')
        );

        return (new \DateTimeImmutable($this->getToday($quote)))
            ->modify('+' . max(1, $days) . ' days')
            ->format('Y-m-d');
    }

    /**
     * @param array<string, string|null> $item
     * @return array{answer: string, price: float|null}
     * @throws LocalizedException
     */
    private function readAnswer(array $item, mixed $answer, mixed $price): array
    {
        $asked = (float) $item['asked_price'];
        if ($answer === Status::ANSWER_REJECTED) {
            return ['answer' => Status::ANSWER_REJECTED, 'price' => null];
        }
        if ($answer === Status::ANSWER_AGREED) {
            return ['answer' => Status::ANSWER_AGREED, 'price' => $asked];
        }
        if ($answer !== Status::ANSWER_NEW_PRICE) {
            throw new LocalizedException(__('Choose an answer for %1.', $item['name']));
        }

        $price = is_string($price) ? str_replace(',', '', trim($price)) : '';
        $price = preg_match('/^\d+(\.\d+)?$/', $price) === 1 ? round((float) $price, 2) : 0.0;
        if ($price <= 0) {
            throw new LocalizedException(__('Enter an offer price for %1.', $item['name']));
        }
        if ($price > (float) $item['wholesale_price']) {
            throw new LocalizedException(
                __('The offer price for %1 is higher than the wholesale price.', $item['name'])
            );
        }

        return [
            'answer' => abs($price - $asked) < 0.005 ? Status::ANSWER_AGREED : Status::ANSWER_NEW_PRICE,
            'price' => $price,
        ];
    }

    /**
     * @throws LocalizedException
     */
    private function readExpiryDate(string $value, string $today): string
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        // The second check refuses days like 31 February.
        if (!$date || $date->format('Y-m-d') !== $value) {
            throw new LocalizedException(__('Enter the last day of the offer.'));
        }
        if ($value < $today) {
            throw new LocalizedException(__('The last day of the offer is in the past.'));
        }

        return $value;
    }
}
