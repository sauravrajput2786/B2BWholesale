<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Block;

use B2B\QuoteManagement\Model\ResourceModel\Quote\Collection;
use B2B\QuoteManagement\Model\ResourceModel\Quote\CollectionFactory;
use Magento\Customer\Model\Session;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Theme\Block\Html\Pager;

/**
 * Quotes of the signed-in customer, newest first, with page links.
 */
class QuoteList extends Template
{
    private ?Collection $quotes = null;

    public function __construct(
        Context $context,
        private readonly CollectionFactory $collectionFactory,
        private readonly Session $customerSession,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function getQuotes(): Collection
    {
        if ($this->quotes === null) {
            $this->quotes = $this->collectionFactory->create();
            $this->quotes->addFieldToFilter('customer_id', (int) $this->customerSession->getCustomerId())
                ->setOrder('quote_id', Collection::SORT_ORDER_DESC);
        }

        return $this->quotes;
    }

    protected function _prepareLayout()
    {
        parent::_prepareLayout();
        $pager = $this->getLayout()->createBlock(Pager::class, 'b2b.quote.list.pager');
        $pager->setCollection($this->getQuotes());
        $this->setChild('pager', $pager);

        return $this;
    }
}
