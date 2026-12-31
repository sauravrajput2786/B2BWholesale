<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Ui\Component\Listing;

use B2B\QuoteManagement\Model\ResourceModel\Quote\Grid\Collection as QuoteCollection;
use Magento\Framework\Api\Filter;
use Magento\Framework\Data\Collection;
use Magento\Framework\View\Element\UiComponent\DataProvider\FilterApplierInterface;

/**
 * The search box of the admin quote list. Magento's own search needs a full text index on the table.
 */
class SearchFilter implements FilterApplierInterface
{
    /**
     * @inheritDoc
     */
    public function apply(Collection $collection, Filter $filter)
    {
        $text = trim((string) $filter->getValue());
        if ($collection instanceof QuoteCollection && $text !== '') {
            $collection->addSearch($text);
        }
    }
}
