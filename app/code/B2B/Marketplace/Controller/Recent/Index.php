<?php

declare(strict_types=1);

namespace B2B\Marketplace\Controller\Recent;

use Magento\Catalog\Block\Product\ListProduct;
use Magento\Catalog\Model\Config;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Model\ResourceModel\Product\Collection;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\View\Result\Layout;
use Magento\Review\Model\ResourceModel\Review\SummaryFactory;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Cards of the products a visitor looked at. The browser sends only product IDs,
 * so prices and stock are always the current ones.
 */
class Index implements HttpGetActionInterface
{
    private const MAX_PRODUCTS = 10;

    public function __construct(
        private readonly RequestInterface $request,
        private readonly ResultFactory $resultFactory,
        private readonly CollectionFactory $collectionFactory,
        private readonly Config $catalogConfig,
        private readonly Visibility $visibility,
        private readonly SummaryFactory $summaryFactory,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    public function execute(): ResultInterface
    {
        $ids = $this->getProductIds();
        if (!$ids) {
            return $this->resultFactory->create(ResultFactory::TYPE_RAW)->setContents('');
        }

        /** @var Layout $result */
        $result = $this->resultFactory->create(ResultFactory::TYPE_LAYOUT);
        $list = $result->getLayout()->getBlock('b2b.marketplace.recent.list');
        if ($list instanceof ListProduct) {
            $list->setCollection($this->getProducts($ids));
        }

        // Every visitor has another list, so these answers must not fill the page cache.
        return $result->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0', true)
            ->setHeader('Pragma', 'no-cache', true);
    }

    /**
     * @return int[]
     */
    private function getProductIds(): array
    {
        $param = $this->request->getParam('ids');
        if (!is_string($param)) {
            return [];
        }
        $ids = array_filter(
            array_map('intval', explode(',', $param, self::MAX_PRODUCTS + 1)),
            static fn (int $id): bool => $id > 0
        );

        return array_slice(array_values(array_unique($ids)), 0, self::MAX_PRODUCTS);
    }

    /**
     * @param int[] $ids
     */
    private function getProducts(array $ids): Collection
    {
        $storeId = (int) $this->storeManager->getStore()->getId();
        $collection = $this->collectionFactory->create();
        $collection->setStoreId($storeId)
            ->addStoreFilter($storeId)
            ->addAttributeToSelect($this->catalogConfig->getProductAttributes())
            ->addAttributeToFilter('status', Status::STATUS_ENABLED)
            ->setVisibility($this->visibility->getVisibleInCatalogIds())
            ->addIdFilter($ids)
            ->addMinimalPrice()
            ->addFinalPrice()
            ->addTaxPercents()
            ->addUrlRewrite();
        $this->summaryFactory->create()->appendSummaryFieldsToCollection($collection, $storeId, 'product');
        // Same order as the browser sent: newest first. The IDs are integers.
        $collection->getSelect()->order(new \Zend_Db_Expr('FIELD(e.entity_id, ' . implode(',', $ids) . ')'));

        return $collection;
    }
}
