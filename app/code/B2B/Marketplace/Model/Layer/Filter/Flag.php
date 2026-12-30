<?php

declare(strict_types=1);

namespace B2B\Marketplace\Model\Layer\Filter;

use Magento\Catalog\Model\Layer;
use Magento\Catalog\Model\Layer\Filter\AbstractFilter;
use Magento\Catalog\Model\Layer\Filter\Item\DataBuilder;
use Magento\Catalog\Model\Layer\Filter\ItemFactory;
use Magento\Framework\App\RequestInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Simple filter "the search field has at least this value", see FlagList.
 */
class Flag extends AbstractFilter
{
    private ?string $selectedValue = null;

    public function __construct(
        ItemFactory $filterItemFactory,
        StoreManagerInterface $storeManager,
        Layer $layer,
        DataBuilder $itemDataBuilder,
        string $code,
        private readonly array $definition,
        array $data = []
    ) {
        parent::__construct($filterItemFactory, $storeManager, $layer, $itemDataBuilder, $data);
        $this->setRequestVar($code);
    }

    public function getSelectedValue(): ?string
    {
        return $this->selectedValue;
    }

    public function getSearchField(): string
    {
        return $this->definition['field'];
    }

    /**
     * Lowest field value for the chosen option, null when nothing is chosen.
     */
    public function getSearchFrom(): ?int
    {
        return $this->selectedValue === null ? null : $this->definition['options'][$this->selectedValue]['from'];
    }

    /**
     * @inheritdoc
     */
    public function getName()
    {
        return $this->definition['name'];
    }

    /**
     * @inheritdoc
     */
    public function apply(RequestInterface $request)
    {
        $value = $request->getParam($this->getRequestVar());
        if (!is_string($value) || !isset($this->definition['options'][$value])) {
            return $this;
        }

        $this->selectedValue = $value;
        $this->getLayer()->getProductCollection()->addFieldToFilter(
            $this->getSearchField(),
            ['from' => $this->getSearchFrom()]
        );
        $this->getLayer()->getState()->addFilter(
            $this->_createItem($this->definition['options'][$value]['label'], $value)
        );

        return $this;
    }

    /**
     * @inheritdoc
     */
    protected function _initItems()
    {
        $this->_items = [];
        if ($this->definition['sidebar']) {
            foreach ($this->definition['options'] as $value => $option) {
                // No count: it would need one more search per filter.
                $this->_items[] = $this->_createItem($option['label'], (string) $value, null);
            }
        }

        return $this;
    }
}
