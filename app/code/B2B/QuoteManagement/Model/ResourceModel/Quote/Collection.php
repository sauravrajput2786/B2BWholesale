<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Model\ResourceModel\Quote;

use B2B\QuoteManagement\Model\Quote;
use B2B\QuoteManagement\Model\ResourceModel\Quote as QuoteResource;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

class Collection extends AbstractCollection
{
    protected $_idFieldName = 'quote_id';

    protected function _construct()
    {
        $this->_init(Quote::class, QuoteResource::class);
    }
}
