<?php

declare(strict_types=1);

namespace B2B\WholesaleCustomer\Controller\Adminhtml\Customer;

use B2B\WholesaleCustomer\Model\Config\Source\ApprovalStatus;
use Magento\Framework\App\Action\HttpPostActionInterface;

class MassApprove extends AbstractMassStatus implements HttpPostActionInterface
{
    /**
     * @inheritDoc
     */
    protected function getStatus(): string
    {
        return ApprovalStatus::APPROVED;
    }

    /**
     * @inheritDoc
     */
    protected function getGroupCode(): string
    {
        return 'Wholesale';
    }

    /**
     * @inheritDoc
     */
    protected function getSuccessMessage(): string
    {
        return 'A total of %1 customer(s) were approved.';
    }
}
