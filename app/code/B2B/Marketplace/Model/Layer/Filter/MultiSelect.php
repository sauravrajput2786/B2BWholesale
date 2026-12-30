<?php

declare(strict_types=1);

namespace B2B\Marketplace\Model\Layer\Filter;

use Magento\Catalog\Model\Layer;
use Magento\Catalog\Model\Layer\Filter\Item\DataBuilder;
use Magento\Catalog\Model\Layer\Filter\ItemFactory;
use Magento\CatalogSearch\Model\Layer\Filter\Attribute;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Filter\StripTags;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Attribute filter that accepts several options at once, for example "brand=212,216" (Dell or Acer).
 */
class MultiSelect extends Attribute implements MultiValueFilterInterface
{
    public const SEPARATOR = ',';

    /**
     * @var string[]
     */
    private array $selectedValues = [];

    /**
     * @var string[]|null
     */
    private ?array $optionLabels = null;

    public function __construct(
        ItemFactory $filterItemFactory,
        StoreManagerInterface $storeManager,
        Layer $layer,
        DataBuilder $itemDataBuilder,
        private readonly StripTags $stripTags,
        private readonly OptionCounter $optionCounter,
        array $data = []
    ) {
        parent::__construct($filterItemFactory, $storeManager, $layer, $itemDataBuilder, $stripTags, $data);
    }

    /**
     * @return string[]
     */
    public function getSelectedValues(): array
    {
        return $this->selectedValues;
    }

    /**
     * @inheritdoc
     */
    public function getSearchField(): string
    {
        return $this->getRequestVar();
    }

    /**
     * @return int[]|string[] Selected values in the type of the search index
     */
    public function getSearchValues(): array
    {
        return $this->getAttributeModel()->getBackendType() === 'int'
            ? array_map('intval', $this->selectedValues)
            : $this->selectedValues;
    }

    /**
     * @inheritdoc
     */
    public function apply(RequestInterface $request)
    {
        $param = $request->getParam($this->getRequestVar());
        if (!is_scalar($param) || (string) $param === '') {
            return $this;
        }

        $labels = $this->getOptionLabels();
        $requested = array_unique(explode(self::SEPARATOR, (string) $param));
        $this->selectedValues = array_values(
            array_filter($requested, static fn (string $value): bool => isset($labels[$value]))
        );
        if (!$this->selectedValues) {
            return $this;
        }

        $this->getLayer()->getProductCollection()->addFieldToFilter($this->getRequestVar(), $this->getSearchValues());
        foreach ($this->selectedValues as $value) {
            $this->getLayer()->getState()->addFilter($this->_createItem($labels[$value], $value));
        }

        return $this;
    }

    /**
     * @inheritdoc
     */
    protected function _getItemsData()
    {
        $attribute = $this->getAttributeModel();
        $counts = $this->selectedValues
            ? $this->optionCounter->getCounts($this->getLayer(), $this)
            : array_column(
                $this->getLayer()->getProductCollection()->getFacetedData($attribute->getAttributeCode()),
                'count',
                'value'
            );
        $onlyWithResults = $this->getAttributeIsFilterable($attribute) === self::ATTRIBUTE_OPTIONS_ONLY_WITH_RESULTS;
        if (!$counts && !$onlyWithResults && !$this->selectedValues) {
            return [];
        }

        foreach ($this->getOptionLabels() as $value => $label) {
            $value = (string) $value;
            $count = (int) ($counts[$value] ?? 0);
            // A ticked option always stays, so it can be unticked.
            if ($count || !$onlyWithResults || in_array($value, $this->selectedValues, true)) {
                $this->itemDataBuilder->addItemData($label, $value, $count);
            }
        }

        return $this->itemDataBuilder->build();
    }

    /**
     * @return string[] Option value => label
     */
    private function getOptionLabels(): array
    {
        if ($this->optionLabels === null) {
            $this->optionLabels = [];
            foreach ($this->getAttributeModel()->getFrontend()->getSelectOptions() as $option) {
                $value = $option['value'] ?? '';
                if (is_scalar($value) && (string) $value !== '') {
                    $this->optionLabels[(string) $value] = $this->stripTags->filter((string) $option['label']);
                }
            }
        }

        return $this->optionLabels;
    }
}
