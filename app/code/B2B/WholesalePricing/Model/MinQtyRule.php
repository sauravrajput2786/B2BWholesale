<?php

declare(strict_types=1);

namespace B2B\WholesalePricing\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Settings for the "minimum quantity per product" wholesale rule, read per website.
 */
class MinQtyRule
{
    private const XML_PATH_ENABLED = 'customer/b2b_wholesale_pricing/enabled';
    private const XML_PATH_GROUP = 'customer/b2b_wholesale_pricing/customer_group';
    private const XML_PATH_MIN_QTY = 'customer/b2b_wholesale_pricing/min_qty';

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig
    ) {
    }

    public function isApplicable(?int $customerGroupId, int $websiteId): bool
    {
        return $customerGroupId !== null && $this->getWholesaleGroupId($websiteId) === $customerGroupId;
    }

    /**
     * The configured Wholesale group of the website, or null when the rule is off or no group is set.
     */
    public function getWholesaleGroupId(int $websiteId): ?int
    {
        if (!$this->scopeConfig->isSetFlag(self::XML_PATH_ENABLED, ScopeInterface::SCOPE_WEBSITE, $websiteId)) {
            return null;
        }

        $wholesaleGroupId = (string) $this->scopeConfig->getValue(
            self::XML_PATH_GROUP,
            ScopeInterface::SCOPE_WEBSITE,
            $websiteId
        );

        return $wholesaleGroupId === '' ? null : (int) $wholesaleGroupId;
    }

    public function getMinQty(int $websiteId): int
    {
        $minQty = (int) $this->scopeConfig->getValue(
            self::XML_PATH_MIN_QTY,
            ScopeInterface::SCOPE_WEBSITE,
            $websiteId
        );

        return max(1, $minQty);
    }
}
