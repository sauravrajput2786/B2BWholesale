<?php

declare(strict_types=1);

namespace B2B\BulkOrder\Controller\Index;

use B2B\BulkOrder\Model\Access;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\UrlInterface;

/**
 * The bulk order page. The Full Page Cache keeps one copy per customer group, without any personal data.
 */
class Index implements HttpGetActionInterface
{
    public function __construct(
        private readonly ResultFactory $resultFactory,
        private readonly Access $access,
        private readonly Session $customerSession,
        private readonly UrlInterface $urlBuilder,
        private readonly ManagerInterface $messageManager
    ) {
    }

    public function execute(): ResultInterface
    {
        if (!$this->access->isWholesaleWebsite()) {
            return $this->resultFactory->create(ResultFactory::TYPE_FORWARD)->forward('noroute');
        }
        if (!$this->customerSession->isLoggedIn()) {
            $this->customerSession->setBeforeAuthUrl($this->urlBuilder->getUrl('bulkorder'));
            $this->messageManager->addNoticeMessage(
                __('Please sign in to continue your bulk order. Your list is saved.')
            );

            return $this->resultFactory->create(ResultFactory::TYPE_REDIRECT)->setPath('customer/account/login');
        }
        if (!$this->access->isAllowed()) {
            $this->messageManager->addErrorMessage(__('Bulk Order is only for approved wholesale customers.'));

            return $this->resultFactory->create(ResultFactory::TYPE_REDIRECT)->setPath('customer/account');
        }

        $page = $this->resultFactory->create(ResultFactory::TYPE_PAGE);
        $page->getConfig()->getTitle()->set(__('Bulk Order'));

        return $page;
    }
}
