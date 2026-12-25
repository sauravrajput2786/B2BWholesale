<?php

declare(strict_types=1);

namespace B2B\WholesaleCustomer\Controller\Adminhtml\Customer;

use B2B\WholesaleCustomer\Model\Config\Source\ApprovalStatus;
use Magento\Framework\App\Action\HttpPostActionInterface;

class MassReject extends AbstractMassStatus implements HttpPostActionInterface
{
    /**
     * @inheritDoc
     */
    protected function getStatus(): string
    {
        return ApprovalStatus::REJECTED;
    }

    /**
     * @inheritDoc
     */
    protected function getGroupCode(): string
    {
        return 'Rejected';
    }

    /**
     * @inheritDoc
     */
    protected function getSuccessMessage(): string
    {
        return 'A total of %1 customer(s) were rejected.';
    }
}
