<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\ViewModel;

use B2B\QuoteManagement\Model\CustomerQuotes;
use B2B\QuoteManagement\Model\Quote;
use B2B\QuoteManagement\Model\ResourceModel\Quote as QuoteResource;
use B2B\QuoteManagement\Model\Status;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * Texts and amounts for My Quotes and the quote page.
 */
class QuoteDetails implements ArgumentInterface
{
    // Colour of the status and answer labels, as a CSS class suffix.
    private const TONES = [
        Status::SUBMITTED => 'info',
        Status::UNDER_REVIEW => 'info',
        Status::APPROVED => 'action',
        Status::COUNTERED => 'action',
        Status::ACCEPTED => 'good',
        Status::REJECTED => 'bad',
        Status::ANSWER_AGREED => 'good',
        Status::ANSWER_NEW_PRICE => 'action',
    ];

    public function __construct(
        private readonly Status $status,
        private readonly CustomerQuotes $customerQuotes,
        private readonly QuoteResource $quoteResource,
        private readonly PriceCurrencyInterface $priceCurrency,
        private readonly TimezoneInterface $timezone
    ) {
    }

    public function getStatus(Quote $quote): string
    {
        return $quote->getStatusOn($this->customerQuotes->getToday());
    }

    public function getStatusLabel(Quote $quote): string
    {
        return $this->status->getCustomerLabel($this->getStatus($quote));
    }

    public function getAnswerLabel(string $answer): string
    {
        return $this->status->getAnswerLabel($answer);
    }

    public function getTone(string $statusOrAnswer): string
    {
        return self::TONES[$statusOrAnswer] ?? 'plain';
    }

    public function canAnswer(Quote $quote): bool
    {
        return in_array($this->getStatus($quote), Status::OFFERED, true);
    }

    public function canOrder(Quote $quote): bool
    {
        return $this->getStatus($quote) === Status::ACCEPTED;
    }

    public function hasOffer(Quote $quote): bool
    {
        return $quote->getData('offered_total') !== null;
    }

    /**
     * One sentence about what happens next.
     */
    public function getIntro(Quote $quote): string
    {
        $date = $this->formatDay((string) $quote->getData('expires_at'));

        return (string) match ($this->getStatus($quote)) {
            Status::SUBMITTED, Status::UNDER_REVIEW => __('We are looking at your request.'),
            Status::APPROVED, Status::COUNTERED => $date !== ''
                ? __('This offer is valid until %1.', $date)
                : __('Our offer is ready.'),
            Status::ACCEPTED => $date !== ''
                ? __('Order by %1 to get these prices.', $date)
                : __('You accepted this offer.'),
            Status::REJECTED => __('We cannot offer a better price for these products.'),
            Status::DECLINED => __('You declined this offer.'),
            Status::EXPIRED => __('This offer ended on %1. You can send a new request.', $date),
            Status::CONVERTED => __('You ordered the products of this quote.'),
            default => '',
        };
    }

    /**
     * @return array<int, array<string, string|null>>
     */
    public function getItems(Quote $quote): array
    {
        return $this->quoteResource->getItems((int) $quote->getId());
    }

    /**
     * The conversation: only steps with a comment.
     *
     * @return array<int, array{author: string, date: string, comment: string}>
     */
    public function getMessages(Quote $quote): array
    {
        $messages = [];
        foreach ($this->quoteResource->getHistory((int) $quote->getId()) as $entry) {
            if ((string) $entry['comment'] === '') {
                continue;
            }
            $messages[] = [
                'author' => (string) ($entry['author'] === Status::AUTHOR_CUSTOMER ? __('You') : __('Sales team')),
                'date' => $this->timezone->formatDateTime(
                    (string) $entry['created_at'],
                    \IntlDateFormatter::MEDIUM,
                    \IntlDateFormatter::SHORT
                ),
                'comment' => (string) $entry['comment'],
            ];
        }

        return $messages;
    }

    /**
     * Amounts of the side box. Rejected products do not count in an offer.
     *
     * @param array<int, array<string, string|null>> $items
     * @return array{products: string, wholesale: float, total: float, saving: float, percent: int}
     */
    public function getTotals(Quote $quote, array $items): array
    {
        $hasOffer = $this->hasOffer($quote);
        $wholesale = 0.0;
        $total = 0.0;
        $counted = 0;
        foreach ($items as $item) {
            $price = $hasOffer ? $item['offered_price'] : $item['asked_price'];
            if ($price === null) {
                continue;
            }
            $counted++;
            $wholesale += (float) $item['wholesale_price'] * (int) $item['qty'];
            $total += (float) $price * (int) $item['qty'];
        }

        return [
            'products' => $counted === count($items)
                ? (string) $counted
                : (string) __('%1 of %2', $counted, count($items)),
            'wholesale' => $wholesale,
            'total' => $total,
            'saving' => $wholesale - $total,
            'percent' => $wholesale > 0 ? (int) round(($wholesale - $total) / $wholesale * 100) : 0,
        ];
    }

    public function formatPrice(Quote $quote, float $amount): string
    {
        return $this->priceCurrency->format(
            $amount,
            false,
            PriceCurrencyInterface::DEFAULT_PRECISION,
            null,
            (string) $quote->getData('currency_code')
        );
    }

    public function formatCreatedAt(Quote $quote): string
    {
        return $this->timezone->formatDateTime(
            (string) $quote->getData('created_at'),
            \IntlDateFormatter::MEDIUM,
            \IntlDateFormatter::NONE
        );
    }

    /**
     * A plain day has no time zone, so it must not move to the day before or after.
     */
    public function formatDay(string $day): string
    {
        return $day === '' ? '' : $this->timezone->formatDateTime(
            new \DateTime($day, new \DateTimeZone('UTC')),
            \IntlDateFormatter::MEDIUM,
            \IntlDateFormatter::NONE,
            null,
            'UTC'
        );
    }
}
