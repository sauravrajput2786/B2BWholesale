<?php

declare(strict_types=1);

namespace B2B\Marketplace\CustomerData;

use Magento\Customer\CustomerData\SectionSourceInterface;
use Magento\Customer\Helper\Session\CurrentCustomer;
use Magento\ProductAlert\Model\ResourceModel\Stock\CollectionFactory;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Products the signed-in customer waits for on this website, so the page itself stays in the Full Page Cache.
 */
class StockAlerts implements SectionSourceInterface
{
    private const STATUS_NOT_SENT = 0;

    public function __construct(
        private readonly CurrentCustomer $currentCustomer,
        private readonly CollectionFactory $collectionFactory,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    /**
     * @inheritdoc
     */
    public function getSectionData(): array
    {
        $customerId = (int) $this->currentCustomer->getCustomerId();
        if (!$customerId) {
            return ['products' => []];
        }

        $collection = $this->collectionFactory->create();
        $collection->addFieldToFilter('customer_id', $customerId)
            ->addWebsiteFilter((int) $this->storeManager->getStore()->getWebsiteId())
            ->addStatusFilter(self::STATUS_NOT_SENT);

        return ['products' => array_map('intval', $collection->getColumnValues('product_id'))];
    }
}
