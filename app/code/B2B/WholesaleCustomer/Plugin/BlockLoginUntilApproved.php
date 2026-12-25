<?php

declare(strict_types=1);

namespace B2B\WholesaleCustomer\Plugin;

use B2B\WholesaleCustomer\Model\Config\Source\ApprovalStatus;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Store\Model\ScopeInterface;

/**
 * On websites that require approval, Pending and Rejected customers cannot sign in.
 * Runs after the password check, so wrong credentials still get the normal error.
 */
class BlockLoginUntilApproved
{
    private const XML_PATH_REQUIRE_APPROVAL = 'customer/b2b_wholesale/require_approval';

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig
    ) {
    }

    /**
     * @param AccountManagementInterface $subject
     * @param CustomerInterface $customer
     * @return CustomerInterface
     * @throws LocalizedException
     */
    public function afterAuthenticate(AccountManagementInterface $subject, CustomerInterface $customer): CustomerInterface
    {
        if (!$this->scopeConfig->isSetFlag(
            self::XML_PATH_REQUIRE_APPROVAL,
            ScopeInterface::SCOPE_WEBSITE,
            $customer->getWebsiteId()
        )) {
            return $customer;
        }

        $status = (string) $customer->getCustomAttribute('approval_status')?->getValue();

        if ($status === ApprovalStatus::PENDING) {
            throw new LocalizedException(
                __('Your wholesale account is awaiting approval. We will email you once it is approved.')
            );
        }

        if ($status === ApprovalStatus::REJECTED) {
            throw new LocalizedException(
                __('Your wholesale account application was not approved. Please contact us for details.')
            );
        }

        return $customer;
    }
}
