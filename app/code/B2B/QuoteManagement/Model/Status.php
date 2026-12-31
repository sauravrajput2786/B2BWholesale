<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Model;

/**
 * Steps of a quote and the answer to each product.
 */
class Status
{
    public const SUBMITTED = 'submitted';
    public const UNDER_REVIEW = 'under_review';
    public const APPROVED = 'approved';
    public const COUNTERED = 'countered';
    public const REJECTED = 'rejected';
    public const ACCEPTED = 'accepted';
    public const DECLINED = 'declined';
    public const EXPIRED = 'expired';
    public const CONVERTED = 'converted';

    public const ALL = [
        self::SUBMITTED,
        self::UNDER_REVIEW,
        self::APPROVED,
        self::COUNTERED,
        self::REJECTED,
        self::ACCEPTED,
        self::DECLINED,
        self::EXPIRED,
        self::CONVERTED,
    ];

    /** Admin has not answered yet. */
    public const OPEN = [self::SUBMITTED, self::UNDER_REVIEW];

    /** The customer can accept or decline. */
    public const OFFERED = [self::APPROVED, self::COUNTERED];

    /** Has an expiry date that still counts. */
    public const CAN_EXPIRE = [self::APPROVED, self::COUNTERED, self::ACCEPTED];

    public const ANSWER_AGREED = 'agreed';
    public const ANSWER_NEW_PRICE = 'new_price';
    public const ANSWER_REJECTED = 'rejected';

    public const AUTHOR_CUSTOMER = 'customer';
    public const AUTHOR_ADMIN = 'admin';
    public const AUTHOR_SYSTEM = 'system';

    /**
     * Simple words for the customer; approved and countered are both an offer to answer.
     */
    public function getCustomerLabel(string $status): string
    {
        return (string) match ($status) {
            self::SUBMITTED, self::UNDER_REVIEW => __('Waiting for reply'),
            self::APPROVED, self::COUNTERED => __('Offer ready'),
            self::REJECTED => __('Rejected'),
            self::ACCEPTED => __('Accepted'),
            self::DECLINED => __('Declined'),
            self::EXPIRED => __('Expired'),
            self::CONVERTED => __('Ordered'),
            default => $status,
        };
    }

    public function getAdminLabel(string $status): string
    {
        return (string) match ($status) {
            self::SUBMITTED => __('New'),
            self::UNDER_REVIEW => __('Under review'),
            self::APPROVED => __('Approved as asked'),
            self::COUNTERED => __('Offer sent'),
            default => $this->getCustomerLabel($status),
        };
    }

    public function getAnswerLabel(string $answer): string
    {
        return (string) match ($answer) {
            self::ANSWER_AGREED => __('Agreed'),
            self::ANSWER_NEW_PRICE => __('New price'),
            self::ANSWER_REJECTED => __('Rejected'),
            default => $answer,
        };
    }
}
