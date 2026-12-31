<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Controller\Quote;

use B2B\QuoteManagement\Model\CustomerQuotes;
use B2B\QuoteManagement\Model\PageGuard;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;

/**
 * One quote of the signed-in customer. A quote of someone else looks like a page that does not exist.
 */
class View implements HttpGetActionInterface
{
    public function __construct(
        private readonly RequestInterface $request,
        private readonly ResultFactory $resultFactory,
        private readonly PageGuard $pageGuard,
        private readonly Session $customerSession,
        private readonly CustomerQuotes $customerQuotes
    ) {
    }

    public function execute(): ResultInterface
    {
        $refusal = $this->pageGuard->getRefusal();
        if ($refusal) {
            return $refusal;
        }

        $quote = $this->customerQuotes->get(
            (int) $this->request->getParam('id'),
            (int) $this->customerSession->getCustomerId()
        );
        if (!$quote) {
            return $this->resultFactory->create(ResultFactory::TYPE_FORWARD)->forward('noroute');
        }

        $page = $this->resultFactory->create(ResultFactory::TYPE_PAGE);
        $page->getConfig()->getTitle()->set(__('Quote %1', $quote->getNumber()));
        $page->getLayout()->getBlock('b2b.quote.view')->setData('quote', $quote);

        return $page;
    }
}
