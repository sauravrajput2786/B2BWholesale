<?php

declare(strict_types=1);

namespace B2B\Marketplace\Plugin;

use B2B\Marketplace\Model\Layer\FlagList;
use Magento\Catalog\Model\Config;

/**
 * Offers the creation date as a sorting option in the shop.
 */
class AddNewestSorting
{
    /**
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterGetAttributeUsedForSortByArray(Config $subject, array $result): array
    {
        $result[FlagList::FIELD_CREATED_AT] = __('Newest');

        return $result;
    }
}
