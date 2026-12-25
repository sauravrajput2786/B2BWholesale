<?php

declare(strict_types=1);

namespace B2B\WholesaleCustomer\Controller\Location;

use Magento\Customer\Api\AddressRepositoryInterface;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Psr\Log\LoggerInterface;

/**
 * Header "Deliver to" picker: makes one of the customer's own saved addresses the default shipping address.
 */
class Select implements HttpPostActionInterface
{
    public function __construct(
        private readonly RequestInterface $request,
        private readonly JsonFactory $jsonFactory,
        private readonly Session $customerSession,
        private readonly AddressRepositoryInterface $addressRepository,
        private readonly LoggerInterface $logger
    ) {
    }

    public function execute(): ResultInterface
    {
        $result = $this->jsonFactory->create();

        if (!$this->customerSession->isLoggedIn()) {
            return $result->setHttpResponseCode(401)->setData(['success' => false]);
        }

        try {
            $address = $this->addressRepository->getById((int)$this->request->getParam('id'));
            if ((int)$address->getCustomerId() !== (int)$this->customerSession->getCustomerId()) {
                return $result->setHttpResponseCode(403)->setData(['success' => false]);
            }

            $address->setIsDefaultShipping(true);
            $this->addressRepository->save($address);
        } catch (NoSuchEntityException) {
            return $result->setHttpResponseCode(404)->setData(['success' => false]);
        } catch (LocalizedException $e) {
            $this->logger->error('Header delivery location could not be saved.', ['exception' => $e]);
            return $result->setHttpResponseCode(500)->setData(['success' => false]);
        }

        return $result->setData(['success' => true]);
    }
}
