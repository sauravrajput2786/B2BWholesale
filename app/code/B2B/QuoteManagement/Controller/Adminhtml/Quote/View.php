<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Controller\Adminhtml\Quote;

use B2B\QuoteManagement\Model\AdminQuotes;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;

/**
 * One quote, with the form to answer it.
 */
class View extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'B2B_QuoteManagement::view';

    public function __construct(
        Context $context,
        private readonly AdminQuotes $adminQuotes
    ) {
        parent::__construct($context);
    }

    /**
     * @inheritDoc
     */
    public function execute()
    {
        $quote = $this->adminQuotes->get((int) $this->getRequest()->getParam('id'));
        if (!$quote) {
            $this->messageManager->addErrorMessage(__('This quote does not exist.'));

            return $this->resultFactory->create(ResultFactory::TYPE_REDIRECT)->setPath('*/*/');
        }
        if ($this->_authorization->isAllowed(Answer::ADMIN_RESOURCE)) {
            $this->adminQuotes->startReview($quote);
        }

        $page = $this->resultFactory->create(ResultFactory::TYPE_PAGE);
        $page->setActiveMenu('B2B_QuoteManagement::quotes');
        $page->getConfig()->getTitle()->prepend(__('Quotes'));
        $page->getConfig()->getTitle()->prepend(__('Quote %1', $quote->getNumber()));
        foreach (['b2b.quote.view', 'b2b.quote.actions'] as $name) {
            $page->getLayout()->getBlock($name)->setData('quote', $quote);
        }

        return $page;
    }
}
