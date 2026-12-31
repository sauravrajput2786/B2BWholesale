<?php

declare(strict_types=1);

namespace B2B\BulkOrder\Model;

use B2B\Marketplace\ViewModel\ProductCard;
use B2B\WholesalePricing\Model\MinQtyRule;
use Magento\Customer\Model\Session;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Who may use the bulk order page: signed-in customers of the Wholesale group, on the Wholesale website.
 */
class Access
{
    public function __construct(
        private readonly Session $customerSession,
        private readonly StoreManagerInterface $storeManager,
        private readonly MinQtyRule $minQtyRule,
        private readonly ProductCard $productCard
    ) {
    }

    public function isWholesaleWebsite(): bool
    {
        return $this->productCard->isWholesale();
    }

    public function isAllowed(): bool
    {
        return $this->isWholesaleWebsite()
            && $this->customerSession->isLoggedIn()
            && $this->minQtyRule->isApplicable(
                (int) $this->customerSession->getCustomerGroupId(),
                (int) $this->storeManager->getStore()->getWebsiteId()
            );
    }
}
