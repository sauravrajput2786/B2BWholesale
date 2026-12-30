<?php

declare(strict_types=1);

namespace B2B\Marketplace\Controller\Recent;

use B2B\Marketplace\Model\CardProducts;
use Magento\Catalog\Block\Product\ListProduct;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\View\Result\Layout;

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
        private readonly CardProducts $cardProducts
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
            $list->setCollection($this->cardProducts->get($ids));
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
}
