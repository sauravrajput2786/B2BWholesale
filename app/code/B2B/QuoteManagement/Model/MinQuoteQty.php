<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Model;

use B2B\WholesalePricing\Model\MinQtyRule;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Pieces of one product a customer has to buy before they can ask for another price.
 */
class MinQuoteQty
{
    private const XML_PATH_MIN_QTY = 'customer/b2b_quotes/min_qty';

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly StoreManagerInterface $storeManager,
        private readonly MinQtyRule $minQtyRule
    ) {
    }

    /**
     * Never less than the minimum for the wholesale price: below it the customer pays the retail price.
     */
    public function get(): int
    {
        $websiteId = (int) $this->storeManager->getStore()->getWebsiteId();
        $minQty = (int) $this->scopeConfig->getValue(
            self::XML_PATH_MIN_QTY,
            ScopeInterface::SCOPE_WEBSITE,
            $websiteId
        );

        return max($minQty, $this->minQtyRule->getMinQty($websiteId));
    }
}
