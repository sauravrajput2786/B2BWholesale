<?php

declare(strict_types=1);

namespace B2B\Marketplace\Plugin;

use B2B\Marketplace\Model\ResourceModel\ProductFlags;
use Magento\Catalog\Model\Product;
use Magento\CatalogSearch\Model\Indexer\Fulltext;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Indexer\CacheContextFactory;
use Magento\Framework\Indexer\IndexerRegistry;
use Magento\Review\Model\ResourceModel\Review as ReviewResource;
use Psr\Log\LoggerInterface;

/**
 * The rating filter reads the search index, and Magento does not update it after a review.
 * Reviews are rare, so the one product is indexed right away, only when its rating really changed.
 */
class ReindexAfterRatingChange
{
    public function __construct(
        private readonly ProductFlags $productFlags,
        private readonly IndexerRegistry $indexerRegistry,
        private readonly CacheContextFactory $cacheContextFactory,
        private readonly ManagerInterface $eventManager,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * An around plugin, because the ratings before and after must be compared.
     *
     * @param ReviewResource $subject
     * @param callable $proceed
     * @param \Magento\Framework\Model\AbstractModel $review
     * @return mixed
     */
    public function aroundAggregate(ReviewResource $subject, callable $proceed, $review)
    {
        $productId = (int) $review->getEntityPkValue();
        $before = $productId ? $this->productFlags->getRatingsByStore($productId) : null;
        $result = $proceed($review);

        // Magento loads the product ID during the call when it was missing.
        $productId = (int) $review->getEntityPkValue();
        if ($productId && $before !== $this->productFlags->getRatingsByStore($productId)) {
            $this->reindex($productId);
        }

        return $result;
    }

    private function reindex(int $productId): void
    {
        try {
            $this->indexerRegistry->get(Fulltext::INDEXER_ID)->reindexRow($productId);

            $cacheContext = $this->cacheContextFactory->create();
            $cacheContext->registerEntities(Product::CACHE_TAG, [$productId]);
            $cacheContext->registerEntities(
                Product::CACHE_PRODUCT_CATEGORY_TAG,
                $this->productFlags->getCategoryIds($productId)
            );
            $this->eventManager->dispatch('clean_cache_by_tags', ['object' => $cacheContext]);
        } catch (\Exception $e) {
            // The review itself is saved; the next full reindex corrects the filter.
            $this->logger->error('Rating filter could not be updated after a review.', [
                'product_id' => $productId,
                'exception' => $e,
            ]);
        }
    }
}
