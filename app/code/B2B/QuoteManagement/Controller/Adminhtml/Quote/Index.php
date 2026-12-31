<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Controller\Adminhtml\Quote;

use Magento\Backend\App\Action;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;

/**
 * Sales > Quotes.
 */
class Index extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'B2B_QuoteManagement::view';

    /**
     * @inheritDoc
     */
    public function execute()
    {
        $page = $this->resultFactory->create(ResultFactory::TYPE_PAGE);
        $page->setActiveMenu('B2B_QuoteManagement::quotes');
        $page->getConfig()->getTitle()->prepend(__('Quotes'));

        return $page;
    }
}
