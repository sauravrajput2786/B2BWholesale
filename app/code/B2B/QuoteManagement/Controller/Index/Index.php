<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Controller\Index;

use B2B\QuoteManagement\Model\PageGuard;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;

/**
 * My Quotes.
 */
class Index implements HttpGetActionInterface
{
    public function __construct(
        private readonly ResultFactory $resultFactory,
        private readonly PageGuard $pageGuard
    ) {
    }

    public function execute(): ResultInterface
    {
        $refusal = $this->pageGuard->getRefusal();
        if ($refusal) {
            return $refusal;
        }

        $page = $this->resultFactory->create(ResultFactory::TYPE_PAGE);
        $page->getConfig()->getTitle()->set(__('My Quotes'));

        return $page;
    }
}
