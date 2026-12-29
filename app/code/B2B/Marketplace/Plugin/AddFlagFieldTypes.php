<?php

declare(strict_types=1);

namespace B2B\Marketplace\Plugin;

use B2B\Marketplace\Model\Layer\FlagList;
use Magento\Elasticsearch\Elasticsearch5\Model\Adapter\FieldMapper\ProductFieldMapper;

/**
 * Declares the Marketplace fields in the search index.
 */
class AddFlagFieldTypes
{
    /**
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterGetAllAttributesTypes(ProductFieldMapper $subject, array $result): array
    {
        foreach (FlagList::INDEX_FIELDS as $field) {
            $result[$field] = ['type' => 'integer'];
        }

        return $result;
    }
}
