<?php

declare(strict_types=1);

namespace B2B\Marketplace\Plugin;

use B2B\WholesalePricing\Model\MinQtyRule;
use Magento\Elasticsearch\Model\Adapter\FieldMapper\Product\AttributeAdapter;
use Magento\Elasticsearch\Model\Adapter\FieldMapper\Product\FieldProvider\FieldName\Resolver\Price;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Every visitor of the Wholesale website sees the Wholesale price, so the price filter and the
 * price sorting must read that price too, not the price of the visitor's own group.
 */
class UseWholesalePriceInFilter
{
    private const XML_PATH_REQUIRE_APPROVAL = 'customer/b2b_wholesale/require_approval';

    public function __construct(
        private readonly MinQtyRule $minQtyRule,
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    /**
     * @param Price $subject
     * @param AttributeAdapter $attribute
     * @param array $context
     * @return array
     */
    public function beforeGetFieldName(Price $subject, AttributeAdapter $attribute, $context = []): array
    {
        // The indexer names the group itself, also group 0 (guests). That must never be changed.
        if ($attribute->getAttributeCode() !== 'price' || isset($context['customerGroupId'])) {
            return [$attribute, $context];
        }

        $websiteId = (int) ($context['websiteId'] ?? $this->storeManager->getStore()->getWebsiteId());
        $wholesaleGroupId = $this->isWholesale($websiteId) ? $this->minQtyRule->getWholesaleGroupId($websiteId) : null;
        if ($wholesaleGroupId !== null) {
            $context['customerGroupId'] = $wholesaleGroupId;
        }

        return [$attribute, $context];
    }

    private function isWholesale(int $websiteId): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_REQUIRE_APPROVAL,
            ScopeInterface::SCOPE_WEBSITE,
            $websiteId
        );
    }
}
