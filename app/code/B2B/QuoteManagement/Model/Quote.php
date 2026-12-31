<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Model;

use B2B\QuoteManagement\Model\ResourceModel\Quote as QuoteResource;
use Magento\Framework\Model\AbstractModel;

/**
 * A price quote. Not the Magento cart, which is also called "quote".
 */
class Quote extends AbstractModel
{
    protected function _construct()
    {
        $this->_init(QuoteResource::class);
    }

    public function getNumber(): string
    {
        return self::formatNumber((int) $this->getId());
    }

    public static function formatNumber(int $quoteId): string
    {
        return sprintf('Q-%06d', $quoteId);
    }

    public function getStatus(): string
    {
        return (string) $this->getData('status');
    }

    /**
     * The status on this day. An offer ends on its date, even before the daily job marks it.
     *
     * @param string $today Y-m-d
     */
    public function getStatusOn(string $today): string
    {
        $expiresAt = (string) $this->getData('expires_at');
        $isOver = $expiresAt !== '' && $expiresAt < $today;

        return $isOver && in_array($this->getStatus(), Status::CAN_EXPIRE, true)
            ? Status::EXPIRED
            : $this->getStatus();
    }
}
