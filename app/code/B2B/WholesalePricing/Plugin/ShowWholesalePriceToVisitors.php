<?php

declare(strict_types=1);

namespace B2B\WholesalePricing\Plugin;

use B2B\WholesalePricing\Model\MinQtyRule;
use Magento\CatalogRule\Model\ResourceModel\Rule;
use Magento\CatalogRule\Pricing\Price\CatalogRulePrice;
use Magento\Customer\Model\Session;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * On a website with the Wholesale group configured, visitors who are not in that group (guests)
 * see the Wholesale catalog-rule price on product, category and search pages.
 * Buying still needs an account: guest checkout is off.
 */
class ShowWholesalePriceToVisitors
{
    /**
     * @var array<int, float|false>
     */
    private array $prices = [];

    public function __construct(
        private readonly MinQtyRule $minQtyRule,
        private readonly StoreManagerInterface $storeManager,
        private readonly TimezoneInterface $timezone,
        private readonly Rule $ruleResource,
        private readonly Session $customerSession,
        private readonly PriceCurrencyInterface $priceCurrency
    ) {
    }

    /**
     * @param CatalogRulePrice $subject
     * @param float|false $result
     * @return float|false
     */
    public function afterGetValue(CatalogRulePrice $subject, $result)
    {
        if ($result) {
            return $result;
        }

        $store = $this->storeManager->getStore();
        $websiteId = (int) $store->getWebsiteId();
        $wholesaleGroupId = $this->minQtyRule->getWholesaleGroupId($websiteId);
        if ($wholesaleGroupId === null || (int) $this->customerSession->getCustomerGroupId() === $wholesaleGroupId) {
            return $result;
        }

        $productId = (int) $subject->getProduct()->getId();
        if (!array_key_exists($productId, $this->prices)) {
            $rulePrice = $this->ruleResource->getRulePrice(
                $this->timezone->scopeDate($store->getId()),
                $websiteId,
                $wholesaleGroupId,
                $productId
            );
            $this->prices[$productId] = $rulePrice ? $this->priceCurrency->convertAndRound((float) $rulePrice) : false;
        }

        return $this->prices[$productId] ?: $result;
    }
}
