<?php

declare(strict_types=1);

namespace B2B\Marketplace\Plugin;

use B2B\Marketplace\Model\Layer\Filter\Flag;
use B2B\Marketplace\Model\Layer\Filter\FlagFactory;
use B2B\Marketplace\Model\Layer\FlagList;
use Magento\Catalog\Model\Layer;
use Magento\Catalog\Model\Layer\FilterList;

/**
 * Adds the simple Marketplace filters after Magento's own filters.
 */
class AddFlagFilters
{
    /**
     * @var \WeakMap<FilterList, Flag[]>
     */
    private \WeakMap $filters;

    public function __construct(
        private readonly FlagList $flagList,
        private readonly FlagFactory $flagFactory
    ) {
        $this->filters = new \WeakMap();
    }

    public function afterGetFilters(FilterList $subject, array $result, Layer $layer): array
    {
        // Magento asks for the list several times and expects the same objects.
        if (!isset($this->filters[$subject])) {
            $filters = [];
            foreach ($this->flagList->getFlags() as $code => $definition) {
                $filters[] = $this->flagFactory->create(
                    ['layer' => $layer, 'code' => $code, 'definition' => $definition]
                );
            }
            $this->filters[$subject] = $filters;
        }

        return array_merge($result, $this->filters[$subject]);
    }
}
