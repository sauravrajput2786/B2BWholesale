<?php

declare(strict_types=1);

namespace B2B\Marketplace\Plugin;

use Magento\Customer\Helper\Session\CurrentCustomer;
use Magento\Framework\DB\Select;
use Magento\Wishlist\CustomerData\Wishlist as WishlistSection;
use Magento\Wishlist\Model\ResourceModel\Item\CollectionFactory;

/**
 * Magento sends only the last 3 wishlist products to the browser. This adds all of the signed-in
 * customer's own items, so the hearts can be filled without making the page uncacheable.
 */
class AddItemsToWishlistSection
{
    public function __construct(
        private readonly CurrentCustomer $currentCustomer,
        private readonly CollectionFactory $itemCollectionFactory
    ) {
    }

    /**
     * Adds "b2b_items": product ID => wishlist item ID.
     */
    public function afterGetSectionData(WishlistSection $subject, array $result): array
    {
        $customerId = (int) $this->currentCustomer->getCustomerId();
        $result['b2b_items'] = $customerId ? $this->getItemIds($customerId) : [];

        return $result;
    }

    /**
     * @return array<int, int>
     */
    private function getItemIds(int $customerId): array
    {
        $collection = $this->itemCollectionFactory->create()->addCustomerIdFilter($customerId);
        $select = $collection->getSelect()
            ->reset(Select::COLUMNS)
            ->columns(['product_id', 'wishlist_item_id'], 'main_table');

        return array_map('intval', $collection->getConnection()->fetchPairs($select));
    }
}
