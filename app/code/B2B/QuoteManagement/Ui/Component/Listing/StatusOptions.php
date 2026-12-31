<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Ui\Component\Listing;

use B2B\QuoteManagement\Model\Status;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * Statuses for the filter and the column of the admin list.
 */
class StatusOptions implements OptionSourceInterface
{
    public function __construct(
        private readonly Status $status
    ) {
    }

    /**
     * @inheritDoc
     */
    public function toOptionArray()
    {
        return array_map(
            fn (string $status): array => ['value' => $status, 'label' => $this->status->getAdminLabel($status)],
            Status::ALL
        );
    }
}
