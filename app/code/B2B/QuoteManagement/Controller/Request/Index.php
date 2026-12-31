<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Controller\Request;

use B2B\QuoteManagement\Model\PageGuard;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;

/**
 * The "Request a Quote" page. The Full Page Cache keeps one copy per customer group, without personal data.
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
        $page->getConfig()->getTitle()->set(__('Request a Quote'));

        return $page;
    }
}
