<?php

declare(strict_types=1);

namespace B2B\WholesaleCustomer\Plugin;

use B2B\WholesaleCustomer\Model\Config\Source\ApprovalStatus;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Magento logs a customer in right after signup. On websites that require approval,
 * skip that for Pending and Rejected customers so they stay logged out.
 */
class SkipAutoLoginUntilApproved
{
    private const XML_PATH_REQUIRE_APPROVAL = 'customer/b2b_wholesale/require_approval';

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig
    ) {
    }

    /**
     * @param Session $subject
     * @param callable $proceed
     * @param CustomerInterface $customer
     * @return Session
     */
    public function aroundSetCustomerDataAsLoggedIn(Session $subject, callable $proceed, $customer): Session
    {
        if ($this->scopeConfig->isSetFlag(
            self::XML_PATH_REQUIRE_APPROVAL,
            ScopeInterface::SCOPE_WEBSITE,
            $customer->getWebsiteId()
        )) {
            $status = (string) $customer->getCustomAttribute('approval_status')?->getValue();
            if (in_array($status, [ApprovalStatus::PENDING, ApprovalStatus::REJECTED], true)) {
                return $subject;
            }
        }

        return $proceed($customer);
    }
}
