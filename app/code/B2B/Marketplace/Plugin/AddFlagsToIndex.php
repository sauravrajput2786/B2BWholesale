<?php

declare(strict_types=1);

namespace B2B\Marketplace\Plugin;

use B2B\Marketplace\Model\Layer\FlagList;
use B2B\Marketplace\Model\ResourceModel\ProductFlags;
use Magento\Elasticsearch\Model\Adapter\BatchDataMapper\ProductDataMapper;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Writes creation date, rating, offer and best seller of each product to the search index.
 */
class AddFlagsToIndex
{
    private const XML_PATH_BEST_SELLER_COUNT = 'catalog/b2b_marketplace/best_seller_count';

    public function __construct(
        private readonly ProductFlags $productFlags,
        private readonly StoreManagerInterface $storeManager,
        private readonly ScopeConfigInterface $scopeConfig
    ) {
    }

    /**
     * @param ProductDataMapper $subject
     * @param array $result Documents by product ID
     * @param array $documentData
     * @param int|string $storeId
     * @return array
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterMap(ProductDataMapper $subject, array $result, array $documentData, $storeId): array
    {
        if (!$result) {
            return $result;
        }

        $productIds = array_map('intval', array_keys($result));
        $websiteId = (int) $this->storeManager->getStore($storeId)->getWebsiteId();
        $bestSellerCount = (int) $this->scopeConfig->getValue(
            self::XML_PATH_BEST_SELLER_COUNT,
            ScopeInterface::SCOPE_WEBSITE,
            $websiteId
        );
        $createdAt = $this->productFlags->getCreatedAt($productIds);
        $ratings = $this->productFlags->getRatings($productIds, (int) $storeId);
        $onOffer = array_flip($this->productFlags->getOnOfferIds($productIds, $websiteId));
        $bestSellers = array_flip($this->productFlags->getBestSellerIds((int) $storeId, $bestSellerCount));

        foreach (array_keys($result) as $productId) {
            $result[$productId][FlagList::FIELD_CREATED_AT] = $createdAt[$productId] ?? 0;
            $result[$productId][FlagList::FIELD_RATING] = $ratings[$productId] ?? 0;
            // 20 percent per star: 60 to 79 is "3 stars", 0 is "no reviews".
            $result[$productId][FlagList::FIELD_STARS] = intdiv($ratings[$productId] ?? 0, 20);
            $result[$productId][FlagList::FIELD_ON_OFFER] = (int) isset($onOffer[$productId]);
            $result[$productId][FlagList::FIELD_BEST_SELLER] = (int) isset($bestSellers[$productId]);
        }

        return $result;
    }
}
