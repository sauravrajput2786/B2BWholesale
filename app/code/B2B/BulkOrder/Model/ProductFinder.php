<?php

declare(strict_types=1);

namespace B2B\BulkOrder\Model;

use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Model\ResourceModel\Product\Collection;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Helper;
use Magento\Framework\DB\Select;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Finds the products a customer means by a SKU, a full name or a part of a name.
 */
class ProductFinder
{
    private const MIN_TERM_LENGTH = 2;
    private const MAX_WORDS = 6;
    private const SORT_BUFFER = 200;

    public function __construct(
        private readonly CollectionFactory $collectionFactory,
        private readonly Visibility $visibility,
        private readonly StoreManagerInterface $storeManager,
        private readonly Helper $dbHelper,
        private readonly ResourceConnection $resourceConnection
    ) {
    }

    /**
     * An exact SKU wins over an exact name, and an exact name over a part of a name.
     *
     * @param string[] $terms
     * @param int $limit Most products to return for one term
     * @return array<int, array{ids: int[], total: int}> Best matches first, by the key of the term
     */
    public function find(array $terms, int $limit): array
    {
        $found = [];
        foreach ($this->findExact($terms) as $key => $ids) {
            $found[$key] = ['ids' => array_slice($ids, 0, $limit), 'total' => count($ids)];
        }

        return $found + $this->findByWords(array_diff_key($terms, $found), $limit);
    }

    /**
     * Suggestions while typing: exact matches first, then the best names with all the words.
     *
     * @return int[]
     */
    public function suggest(string $term, int $limit): array
    {
        $ids = array_merge(
            $this->findExact([$term])[0] ?? [],
            $this->findByWords([$term], $limit)[0]['ids'] ?? []
        );

        return array_slice(array_values(array_unique($ids)), 0, $limit);
    }

    /**
     * @param string[] $terms
     * @return array<int, int[]>
     */
    private function findExact(array $terms): array
    {
        if (!$terms) {
            return [];
        }

        $values = array_values(array_unique($terms));
        $collection = $this->createCollection();
        $collection->addAttributeToSelect('name')
            ->addAttributeToFilter([
                ['attribute' => 'sku', 'in' => $values],
                ['attribute' => 'name', 'in' => $values],
            ]);

        $bySku = [];
        $byName = [];
        foreach ($collection as $product) {
            $bySku[$this->toKey((string) $product->getSku())][] = (int) $product->getId();
            $byName[$this->toKey((string) $product->getName())][] = (int) $product->getId();
        }

        $found = [];
        foreach ($terms as $key => $term) {
            $term = $this->toKey($term);
            $ids = $bySku[$term] ?? $byName[$term] ?? [];
            if ($ids) {
                $found[$key] = $ids;
            }
        }

        return $found;
    }

    /**
     * Reads the product names once for all terms, so a long list stays fast in a large catalog.
     *
     * @param string[] $terms
     * @return array<int, array{ids: int[], total: int}>
     */
    private function findByWords(array $terms, int $limit): array
    {
        $connection = $this->resourceConnection->getConnection();
        $wordsByKey = [];
        $conditions = [];
        foreach ($terms as $key => $term) {
            $words = preg_split('/\s+/u', $this->simplify($term), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $words = array_slice($words, 0, self::MAX_WORDS);
            if (mb_strlen(implode('', $words)) < self::MIN_TERM_LENGTH) {
                continue;
            }
            $wordsByKey[$key] = $words;
            $conditions[] = '(' . implode(' AND ', array_map(
                fn (string $word): string => $connection->quoteInto(
                    'match_name LIKE ?',
                    $this->dbHelper->escapeLikeValue($word, ['position' => 'any'])
                ),
                $words
            )) . ')';
        }
        if (!$wordsByKey) {
            return [];
        }

        $collection = $this->createCollection();
        $select = $collection->getSelect();
        $select->reset(Select::COLUMNS)->columns(['product_id' => 'e.entity_id']);
        $collection->addExpressionAttributeToSelect('match_name', '{{name}}', 'name');
        $select->having(implode(' OR ', array_unique($conditions)));

        $matches = [];
        $totals = [];
        $statement = $connection->query($select);
        while ($row = $statement->fetch()) {
            $name = $this->simplify((string) $row['match_name']);
            foreach ($wordsByKey as $key => $words) {
                if (!$this->hasAllWords($name, $words)) {
                    continue;
                }
                $totals[$key] = ($totals[$key] ?? 0) + 1;
                $matches[$key][(int) $row['product_id']] = $this->rank($name, implode(' ', $words));
                // A wide term can match thousands of products; only the best ones are kept.
                if (count($matches[$key]) >= $limit + self::SORT_BUFFER) {
                    $matches[$key] = $this->getBest($matches[$key], $limit);
                }
            }
        }

        $found = [];
        foreach ($matches as $key => $ranks) {
            $found[$key] = ['ids' => array_keys($this->getBest($ranks, $limit)), 'total' => $totals[$key]];
        }

        return $found;
    }

    /**
     * @param string[] $words
     */
    private function hasAllWords(string $name, array $words): bool
    {
        foreach ($words as $word) {
            if (!str_contains($name, $word)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Lower is better: names that start with the words, then names with the words together, then short names.
     *
     * @return array{int, int, string}
     */
    private function rank(string $name, string $term): array
    {
        $position = strpos($name, $term);

        return [$position === 0 ? 0 : ($position === false ? 2 : 1), mb_strlen($name), $name];
    }

    /**
     * @param array<int, array{int, int, string}> $ranks By product ID
     * @return array<int, array{int, int, string}>
     */
    private function getBest(array $ranks, int $limit): array
    {
        uasort($ranks, static fn (array $first, array $second): int => $first <=> $second);

        return array_slice($ranks, 0, $limit, true);
    }

    /**
     * Only products that a customer can open on this website.
     */
    private function createCollection(): Collection
    {
        $storeId = (int) $this->storeManager->getStore()->getId();
        $collection = $this->collectionFactory->create();
        $collection->setStoreId($storeId)
            ->addStoreFilter($storeId)
            ->addAttributeToFilter('status', Status::STATUS_ENABLED)
            ->setVisibility($this->visibility->getVisibleInCatalogIds());

        return $collection;
    }

    /**
     * The prefix keeps numeric SKUs as text keys.
     */
    private function toKey(string $value): string
    {
        return 't:' . mb_strtolower(trim($value));
    }

    /**
     * Small letters without accents, because the database compares names that way too.
     */
    private function simplify(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $split = \Normalizer::normalize($value, \Normalizer::FORM_D);

        return $split === false ? $value : (string) preg_replace('/\p{Mn}+/u', '', $split);
    }
}
