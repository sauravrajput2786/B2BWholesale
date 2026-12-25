<?php

declare(strict_types=1);

namespace B2B\WholesaleCustomer\Controller\Adminhtml\Customer;

use Magento\Backend\App\Action\Context;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Customer\Controller\Adminhtml\Index\AbstractMassAction;
use Magento\Customer\Model\ResourceModel\Customer\CollectionFactory;
use Magento\Eav\Model\Entity\Collection\AbstractCollection;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Ui\Component\MassAction\Filter;
use Psr\Log\LoggerInterface;

abstract class AbstractMassStatus extends AbstractMassAction
{
    public function __construct(
        Context $context,
        Filter $filter,
        CollectionFactory $collectionFactory,
        private readonly CustomerRepositoryInterface $customerRepository,
        private readonly GroupRepositoryInterface $groupRepository,
        private readonly SearchCriteriaBuilder $searchCriteriaBuilder,
        private readonly LoggerInterface $logger
    ) {
        parent::__construct($context, $filter, $collectionFactory);
    }

    abstract protected function getStatus(): string;

    abstract protected function getGroupCode(): string;

    abstract protected function getSuccessMessage(): string;

    /**
     * @inheritDoc
     */
    protected function massAction(AbstractCollection $collection)
    {
        $resultRedirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
        $resultRedirect->setPath($this->getComponentRefererUrl());

        $groupId = $this->getGroupId();
        if ($groupId === null) {
            $this->messageManager->addErrorMessage(
                __('Customer group "%1" does not exist. Create it first.', $this->getGroupCode())
            );
            return $resultRedirect;
        }

        $updated = 0;
        $failed = 0;
        foreach ($collection->getAllIds() as $customerId) {
            try {
                $customer = $this->customerRepository->getById((int) $customerId);
                $customer->setCustomAttribute('approval_status', $this->getStatus());
                $customer->setGroupId($groupId);
                // Only status and group change, so address validation is not needed.
                $customer->setData('ignore_validation_flag', true);
                $this->customerRepository->save($customer);
                $updated++;
            } catch (LocalizedException $e) {
                $failed++;
                $this->logger->error(
                    'B2B_WholesaleCustomer: could not set status for customer ID ' . $customerId
                    . ': ' . $e->getMessage()
                );
            }
        }

        if ($updated) {
            $this->messageManager->addSuccessMessage(__($this->getSuccessMessage(), $updated));
        }
        if ($failed) {
            $this->messageManager->addErrorMessage(
                __('%1 customer(s) could not be updated. See the log for details.', $failed)
            );
        }

        return $resultRedirect;
    }

    private function getGroupId(): ?int
    {
        $criteria = $this->searchCriteriaBuilder
            ->addFilter('customer_group_code', $this->getGroupCode())
            ->setPageSize(1)
            ->create();
        $groups = $this->groupRepository->getList($criteria)->getItems();

        return $groups ? (int) reset($groups)->getId() : null;
    }
}
