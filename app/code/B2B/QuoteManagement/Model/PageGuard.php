<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Model;

use B2B\BulkOrder\Model\Access;
use Magento\Customer\Model\Session;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\UrlInterface;

/**
 * Who may open the quote pages: the same customers as the bulk order page.
 */
class PageGuard
{
    public function __construct(
        private readonly Access $access,
        private readonly Session $customerSession,
        private readonly ResultFactory $resultFactory,
        private readonly ManagerInterface $messageManager,
        private readonly UrlInterface $urlBuilder
    ) {
    }

    /**
     * @return ResultInterface|null Where to send this visitor instead, or null when the page may open
     */
    public function getRefusal(): ?ResultInterface
    {
        if (!$this->access->isWholesaleWebsite()) {
            return $this->resultFactory->create(ResultFactory::TYPE_FORWARD)->forward('noroute');
        }
        if (!$this->customerSession->isLoggedIn()) {
            $this->customerSession->setBeforeAuthUrl($this->urlBuilder->getCurrentUrl());
            $this->messageManager->addNoticeMessage(__('Please sign in to use quotes.'));

            return $this->resultFactory->create(ResultFactory::TYPE_REDIRECT)->setPath('customer/account/login');
        }
        if (!$this->access->isAllowed()) {
            $this->messageManager->addErrorMessage(__('Quotes are only for approved wholesale customers.'));

            return $this->resultFactory->create(ResultFactory::TYPE_REDIRECT)->setPath('customer/account');
        }

        return null;
    }
}
