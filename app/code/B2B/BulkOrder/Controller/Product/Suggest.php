<?php

declare(strict_types=1);

namespace B2B\BulkOrder\Controller\Product;

use B2B\BulkOrder\Model\Access;
use B2B\BulkOrder\Model\ProductFinder;
use B2B\BulkOrder\Model\RowChecker;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Controller\ResultInterface;

/**
 * Products for the "Add a product by name" field.
 */
class Suggest implements HttpGetActionInterface
{
    private const MAX_PRODUCTS = 8;
    private const MAX_LENGTH = 100;

    public function __construct(
        private readonly RequestInterface $request,
        private readonly JsonFactory $jsonFactory,
        private readonly Access $access,
        private readonly ProductFinder $productFinder,
        private readonly RowChecker $rowChecker
    ) {
    }

    public function execute(): ResultInterface
    {
        // The answer has the prices of this customer group, so it must not be cached.
        $result = $this->jsonFactory->create()
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0', true);
        if (!$this->access->isAllowed()) {
            return $result->setHttpResponseCode(401)->setData(['products' => []]);
        }

        $term = $this->request->getParam('q');
        $term = is_string($term) ? mb_substr(trim($term), 0, self::MAX_LENGTH) : '';
        $ids = $term === '' ? [] : $this->productFinder->suggest($term, self::MAX_PRODUCTS);

        return $result->setData(['products' => $this->rowChecker->describeProducts($ids)]);
    }
}
