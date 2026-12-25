<?php

declare(strict_types=1);

namespace B2B\WholesaleCustomer\Plugin;

use B2B\WholesaleCustomer\Model\ApprovalEmailSender;
use B2B\WholesaleCustomer\Model\Config\Source\ApprovalStatus;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\App\Area;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\State;
use Magento\Store\Model\ScopeInterface;
use Psr\Log\LoggerInterface;

/**
 * On websites that require approval: new storefront signups start as Pending,
 * the customer group always follows the approval status,
 * and the customer is emailed when the status changes to Approved or Rejected.
 */
class SetPendingOnRegistration
{
    private const XML_PATH_REQUIRE_APPROVAL = 'customer/b2b_wholesale/require_approval';
    private const GROUP_CODE_BY_STATUS = [
        ApprovalStatus::PENDING => 'Pending',
        ApprovalStatus::APPROVED => 'Wholesale',
        ApprovalStatus::REJECTED => 'Rejected',
    ];

    /** @var array<string, int|null> */
    private array $groupIds = [];

    /** @var array<int, string> New status by customer ID, emailed after a successful save. */
    private array $statusChanges = [];

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly State $appState,
        private readonly GroupRepositoryInterface $groupRepository,
        private readonly SearchCriteriaBuilder $searchCriteriaBuilder,
        private readonly ApprovalEmailSender $emailSender,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @param CustomerRepositoryInterface $subject
     * @param CustomerInterface $customer
     * @param string|null $passwordHash
     * @return array
     */
    public function beforeSave(
        CustomerRepositoryInterface $subject,
        CustomerInterface $customer,
        $passwordHash = null
    ): array {
        if (!$this->scopeConfig->isSetFlag(
            self::XML_PATH_REQUIRE_APPROVAL,
            ScopeInterface::SCOPE_WEBSITE,
            $customer->getWebsiteId()
        )) {
            return [$customer, $passwordHash];
        }

        // Admin-created customers keep the status the admin chose.
        if ($customer->getId() === null && $this->appState->getAreaCode() !== Area::AREA_ADMINHTML) {
            $customer->setCustomAttribute('approval_status', ApprovalStatus::PENDING);
        }

        $status = (string) $customer->getCustomAttribute('approval_status')?->getValue();
        $this->rememberStatusChange($subject, $customer, $status);

        $groupCode = self::GROUP_CODE_BY_STATUS[$status] ?? null;
        $groupId = $groupCode !== null ? $this->getGroupId($groupCode) : null;
        if ($groupId !== null) {
            $customer->setGroupId($groupId);
        }

        return [$customer, $passwordHash];
    }

    /**
     * @param CustomerRepositoryInterface $subject
     * @param CustomerInterface $result
     * @param CustomerInterface $customer
     * @param string|null $passwordHash
     * @return CustomerInterface
     */
    public function afterSave(
        CustomerRepositoryInterface $subject,
        CustomerInterface $result,
        CustomerInterface $customer,
        $passwordHash = null
    ): CustomerInterface {
        $customerId = (int) $result->getId();
        if (isset($this->statusChanges[$customerId])) {
            $status = $this->statusChanges[$customerId];
            unset($this->statusChanges[$customerId]);
            $this->emailSender->send($result, $status);
        }

        return $result;
    }

    private function rememberStatusChange(
        CustomerRepositoryInterface $subject,
        CustomerInterface $customer,
        string $newStatus
    ): void {
        if ($customer->getId() === null
            || !in_array($newStatus, [ApprovalStatus::APPROVED, ApprovalStatus::REJECTED], true)
        ) {
            return;
        }

        $oldStatus = (string) $subject->getById((int) $customer->getId())
            ->getCustomAttribute('approval_status')?->getValue();
        if ($oldStatus !== $newStatus) {
            $this->statusChanges[(int) $customer->getId()] = $newStatus;
        }
    }

    private function getGroupId(string $groupCode): ?int
    {
        if (array_key_exists($groupCode, $this->groupIds)) {
            return $this->groupIds[$groupCode];
        }

        $criteria = $this->searchCriteriaBuilder
            ->addFilter('customer_group_code', $groupCode)
            ->setPageSize(1)
            ->create();
        $groups = $this->groupRepository->getList($criteria)->getItems();

        if (!$groups) {
            $this->logger->error('B2B_WholesaleCustomer: customer group "' . $groupCode . '" not found.');
        }

        return $this->groupIds[$groupCode] = $groups ? (int) reset($groups)->getId() : null;
    }
}
