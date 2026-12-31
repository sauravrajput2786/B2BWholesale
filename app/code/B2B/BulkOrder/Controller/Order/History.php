<?php

declare(strict_types=1);

namespace B2B\BulkOrder\Controller\Order;

use B2B\BulkOrder\Model\Access;
use B2B\BulkOrder\Model\OrderHistory;
use B2B\BulkOrder\Model\RowChecker;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;

/**
 * "Order again": products from the signed-in customer's own orders.
 */
class History implements HttpGetActionInterface
{
    private const MAX_PRODUCTS = 8;

    public function __construct(
        private readonly JsonFactory $jsonFactory,
        private readonly Access $access,
        private readonly Session $customerSession,
        private readonly OrderHistory $orderHistory,
        private readonly RowChecker $rowChecker,
        private readonly TimezoneInterface $timezone
    ) {
    }

    public function execute(): ResultInterface
    {
        $result = $this->jsonFactory->create()
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0', true);
        if (!$this->access->isAllowed()) {
            return $result->setHttpResponseCode(401)->setData(['products' => []]);
        }

        $history = $this->orderHistory->getLastProducts(
            (int) $this->customerSession->getCustomerId(),
            self::MAX_PRODUCTS
        );
        $products = [];
        foreach ($this->rowChecker->describeProducts(array_keys($history)) as $product) {
            $last = $history[$product['id']];
            $products[] = $product + [
                'qty' => $last['qty'],
                'date' => $this->timezone->formatDate(new \DateTime($last['date']), \IntlDateFormatter::MEDIUM),
            ];
        }

        return $result->setData(['products' => $products]);
    }
}
