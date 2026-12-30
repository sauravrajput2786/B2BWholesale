<?php

declare(strict_types=1);

namespace B2B\Marketplace\Controller\Product;

use B2B\Marketplace\Model\CardProducts;
use Magento\Catalog\Block\Product\ListProduct;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\View\Result\Layout;

/**
 * Content of the "Quick view" popup: one product with its current price and stock.
 */
class Quickview implements HttpGetActionInterface
{
    public function __construct(
        private readonly RequestInterface $request,
        private readonly ResultFactory $resultFactory,
        private readonly CardProducts $cardProducts
    ) {
    }

    public function execute(): ResultInterface
    {
        $productId = (int) $this->request->getParam('id');
        $products = $productId > 0
            ? $this->cardProducts->get([$productId], ['image', 'short_description'])
            : null;
        $product = $products?->getItemById($productId);
        if (!$product) {
            return $this->resultFactory->create(ResultFactory::TYPE_RAW)->setHttpResponseCode(404)->setContents('');
        }

        /** @var Layout $result */
        $result = $this->resultFactory->create(ResultFactory::TYPE_LAYOUT);
        $list = $result->getLayout()->getBlock('b2b.marketplace.quick.view.list');
        if ($list instanceof ListProduct) {
            $list->setCollection($products);
        }
        $result->getLayout()->getBlock('b2b.marketplace.quick.view')?->setData('product', $product);

        // Price and stock must be the current ones.
        return $result->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0', true)
            ->setHeader('Pragma', 'no-cache', true);
    }
}
