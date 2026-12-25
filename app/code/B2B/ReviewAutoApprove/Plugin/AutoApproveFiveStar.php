<?php

declare(strict_types=1);

namespace B2B\ReviewAutoApprove\Plugin;

use Magento\Framework\App\ResourceConnection;
use Magento\PageCache\Model\Cache\Type as PageCache;
use Magento\Review\Model\Review;

/**
 * aggregate() runs after the star votes of a new review are saved, so this is the first moment
 * the stars are known. A Pending review of a logged-in customer with only 5-star votes is approved.
 * Other reviews stay Pending for the admin.
 */
class AutoApproveFiveStar
{
    private const FIVE_STARS = 5;

    public function __construct(
        private readonly ResourceConnection $resourceConnection,
        private readonly PageCache $pageCache
    ) {
    }

    public function afterAggregate(Review $subject, Review $result): Review
    {
        if ((int)$subject->getStatusId() !== Review::STATUS_PENDING
            || !(int)$subject->getCustomerId()
            || !$this->hasOnlyFiveStarVotes((int)$subject->getId())
        ) {
            return $result;
        }

        $connection = $this->resourceConnection->getConnection();
        $connection->update(
            $this->resourceConnection->getTableName('review'),
            ['status_id' => Review::STATUS_APPROVED],
            ['review_id = ?' => (int)$subject->getId()]
        );
        $subject->setStatusId(Review::STATUS_APPROVED);
        // The first aggregate counted approved reviews only, so the product summary needs a second run.
        $subject->getResource()->aggregate($subject);
        // Direct update skips the model's cache clean, so refresh pages that show the review slider.
        $this->pageCache->clean(\Zend_Cache::CLEANING_MODE_MATCHING_ANY_TAG, [Review::CACHE_TAG]);

        return $result;
    }

    private function hasOnlyFiveStarVotes(int $reviewId): bool
    {
        $connection = $this->resourceConnection->getConnection();
        $row = $connection->fetchRow(
            $connection->select()
                ->from(
                    $this->resourceConnection->getTableName('rating_option_vote'),
                    ['votes' => 'COUNT(*)', 'lowest' => 'MIN(value)']
                )
                ->where('review_id = ?', $reviewId)
        );

        return (int)$row['votes'] > 0 && (int)$row['lowest'] === self::FIVE_STARS;
    }
}
