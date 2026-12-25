<?php

declare(strict_types=1);

namespace B2B\HomeWidgets\Block\Widget;

use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory;
use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Widget\Block\BlockInterface;

class CategoryTiles extends Template implements BlockInterface, IdentityInterface
{
    private const DEFAULT_TILE_COUNT = 6;
    private const MAX_TILE_COUNT = 24;
    private const DEFAULT_COLUMNS = 6;

    /**
     * @var string
     */
    protected $_template = 'B2B_HomeWidgets::widget/category-tiles.phtml';

    /**
     * @var Category[]|null
     */
    private ?array $categories = null;

    public function __construct(
        Context $context,
        private readonly CollectionFactory $collectionFactory,
        private readonly StoreManagerInterface $storeManager,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Active child categories of the chosen parent, in category position order.
     *
     * @return Category[]
     */
    public function getCategories(): array
    {
        if ($this->categories === null) {
            $collection = $this->collectionFactory->create();
            $collection->setStoreId((int)$this->storeManager->getStore()->getId())
                ->addAttributeToSelect(['name', 'image'])
                ->addAttributeToFilter('is_active', 1)
                ->addFieldToFilter('parent_id', $this->getParentCategoryId())
                ->addUrlRewriteToResult()
                ->addAttributeToSort('position', 'ASC')
                ->setPageSize($this->getTileCount());
            $this->categories = $collection->getItems();
        }

        return $this->categories;
    }

    public function getHeading(): string
    {
        return trim((string)$this->getData('title'));
    }

    public function getColumns(): int
    {
        $columns = (int)$this->getData('columns');

        return $columns >= 3 && $columns <= 6 ? $columns : self::DEFAULT_COLUMNS;
    }

    /**
     * @return string|null
     */
    public function getImageUrl(Category $category): ?string
    {
        $url = $category->getImageUrl();

        return $url ?: null;
    }

    /**
     * @inheritdoc
     */
    public function getIdentities(): array
    {
        $tags = [Category::CACHE_TAG, Category::CACHE_TAG . '_' . $this->getParentCategoryId()];
        foreach ($this->getCategories() as $category) {
            $tags[] = Category::CACHE_TAG . '_' . $category->getId();
        }

        return $tags;
    }

    private function getTileCount(): int
    {
        $count = (int)$this->getData('tile_count');

        return $count > 0 ? min($count, self::MAX_TILE_COUNT) : self::DEFAULT_TILE_COUNT;
    }

    /**
     * The chooser saves "category/<id>". Without a choice, the current store's root category is used,
     * so Retail and Wholesale each show their own tiles.
     */
    private function getParentCategoryId(): int
    {
        $parts = explode('/', (string)$this->getData('parent_category'));
        if (($parts[0] ?? '') === 'category' && isset($parts[1]) && ctype_digit($parts[1])) {
            return (int)$parts[1];
        }

        return (int)$this->storeManager->getStore()->getRootCategoryId();
    }
}
