<?php

declare(strict_types=1);

namespace B2B\WholesaleCustomer\Model\Config\Source;

use Magento\Eav\Model\Entity\Attribute\Source\AbstractSource;

class ApprovalStatus extends AbstractSource
{
    public const PENDING = 'pending';
    public const APPROVED = 'approved';
    public const REJECTED = 'rejected';

    /**
     * @inheritDoc
     */
    public function getAllOptions(): array
    {
        if ($this->_options === null) {
            $this->_options = [
                ['value' => self::PENDING, 'label' => __('Pending')],
                ['value' => self::APPROVED, 'label' => __('Approved')],
                ['value' => self::REJECTED, 'label' => __('Rejected')],
            ];
        }

        return $this->_options;
    }
}
