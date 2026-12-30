<?php

declare(strict_types=1);

namespace B2B\WholesalePricing\Plugin;

use B2B\WholesalePricing\Model\AlertEmailState;
use B2B\WholesalePricing\Model\MinQtyRule;
use Magento\CatalogRule\Model\ResourceModel\Rule;
use Magento\CatalogRule\Pricing\Price\CatalogRulePrice;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;

/**
 * Alert emails are built in the background without a signed-in customer, so the Wholesale
 * catalog-rule price is missing there. Outside those emails this plugin changes nothing.
 */
class WholesalePriceInAlertEmail
{
    /**
     * @var array<string, float|false>
     */
    private array $prices = [];

    public function __construct(
        private readonly AlertEmailState $alertEmailState,
        private readonly MinQtyRule $minQtyRule,
        private readonly TimezoneInterface $timezone,
        private readonly Rule $ruleResource,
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
        if ($result || !$this->alertEmailState->isActive()) {
            return $result;
        }

        $product = $subject->getProduct();
        $store = $product->getStore();
        $websiteId = (int) $store->getWebsiteId();
        $wholesaleGroupId = $this->minQtyRule->getWholesaleGroupId($websiteId);
        if ($wholesaleGroupId === null) {
            return $result;
        }

        // The queue worker can run for a long time, so the date is part of the key.
        $date = $this->timezone->scopeDate($store->getId());
        $productId = (int) $product->getId();
        $key = $date->format('Y-m-d') . '|' . $websiteId . '|' . $productId;
        if (!array_key_exists($key, $this->prices)) {
            $rulePrice = $this->ruleResource->getRulePrice($date, $websiteId, $wholesaleGroupId, $productId);
            $this->prices[$key] = $rulePrice
                ? $this->priceCurrency->convertAndRound((float) $rulePrice, $store)
                : false;
        }

        return $this->prices[$key] ?: $result;
    }
}
