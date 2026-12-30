<?php

declare(strict_types=1);

namespace B2B\Marketplace\Controller\Alert;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Data\Form\FormKey\Validator;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\ProductAlert\Model\Observer;
use Magento\ProductAlert\Model\ResourceModel\Stock as StockAlertResource;
use Magento\ProductAlert\Model\StockFactory;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * "Notify me" on a sold-out product card: saves or cancels Magento's own back in stock alert.
 */
class Toggle implements HttpPostActionInterface
{
    public function __construct(
        private readonly RequestInterface $request,
        private readonly JsonFactory $jsonFactory,
        private readonly Validator $formKeyValidator,
        private readonly Session $customerSession,
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly StoreManagerInterface $storeManager,
        private readonly ProductRepositoryInterface $productRepository,
        private readonly StockFactory $alertFactory,
        private readonly StockAlertResource $alertResource,
        private readonly LoggerInterface $logger
    ) {
    }

    public function execute(): ResultInterface
    {
        if (!$this->formKeyValidator->validate($this->request)
            || !$this->scopeConfig->isSetFlag(Observer::XML_PATH_STOCK_ALLOW, ScopeInterface::SCOPE_STORE)
        ) {
            return $this->fail(403);
        }
        if (!$this->customerSession->isLoggedIn()) {
            return $this->fail(401);
        }

        $productId = (int) $this->request->getParam('product');
        $subscribe = (bool) (int) $this->request->getParam('subscribe');
        try {
            // 409: the product was restocked while the customer was looking at an older page.
            if ($subscribe && $this->getProduct($productId)->isSalable()) {
                return $this->fail(409);
            }
            $this->save($productId, $subscribe);
        } catch (NoSuchEntityException) {
            return $this->fail(404);
        } catch (\Exception $e) {
            $this->logger->error('Back in stock alert could not be saved.', [
                'product_id' => $productId,
                'exception' => $e,
            ]);

            return $this->fail(500);
        }

        return $this->jsonFactory->create()->setData(['success' => true, 'subscribed' => $subscribe]);
    }

    /**
     * @throws NoSuchEntityException
     */
    private function getProduct(int $productId): Product
    {
        $store = $this->storeManager->getStore();
        /** @var Product $product */
        $product = $this->productRepository->getById($productId, false, (int) $store->getId());
        if (!$product->isVisibleInCatalog()
            || !in_array((int) $store->getWebsiteId(), array_map('intval', $product->getWebsiteIds()), true)
        ) {
            throw NoSuchEntityException::singleField('id', $productId);
        }

        return $product;
    }

    /**
     * @throws \Exception
     */
    private function save(int $productId, bool $subscribe): void
    {
        $store = $this->storeManager->getStore();
        $alert = $this->alertFactory->create();
        $alert->setCustomerId((int) $this->customerSession->getCustomerId())
            ->setProductId($productId)
            ->setWebsiteId((int) $store->getWebsiteId())
            ->setStoreId((int) $store->getId());

        if ($subscribe) {
            // Magento reuses an existing row and sets it back to "not sent".
            $this->alertResource->save($alert);

            return;
        }

        $this->alertResource->loadByParam($alert);
        if ($alert->getId()) {
            $this->alertResource->delete($alert);
        }
    }

    private function fail(int $code): ResultInterface
    {
        return $this->jsonFactory->create()->setHttpResponseCode($code)->setData(['success' => false]);
    }
}
