<?php

declare(strict_types=1);

namespace B2B\Marketplace\Model\Layer\Filter;

use B2B\Marketplace\Model\Layer\FlagList;
use Magento\Catalog\Model\Layer;
use Magento\Catalog\Model\Layer\Filter\AbstractFilter;
use Magento\Catalog\Model\Layer\Filter\Item\DataBuilder;
use Magento\Catalog\Model\Layer\Filter\ItemFactory;
use Magento\Framework\App\RequestInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Rating filter with one checkbox per star. "3 stars" means an average of 3.0 to 3.9.
 */
class Rating extends AbstractFilter implements MultiValueFilterInterface
{
    private const STARS = ['5', '4', '3', '2', '1'];

    /**
     * @var string[]
     */
    private array $selectedValues = [];

    public function __construct(
        ItemFactory $filterItemFactory,
        StoreManagerInterface $storeManager,
        Layer $layer,
        DataBuilder $itemDataBuilder,
        private readonly OptionCounter $optionCounter,
        string $code,
        array $data = []
    ) {
        parent::__construct($filterItemFactory, $storeManager, $layer, $itemDataBuilder, $data);
        $this->setRequestVar($code);
    }

    /**
     * @inheritdoc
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
        return FlagList::FIELD_STARS;
    }

    /**
     * @inheritdoc
     */
    public function getSearchValues(): array
    {
        return array_map('intval', $this->selectedValues);
    }

    /**
     * @inheritdoc
     */
    public function getName()
    {
        return __('Rating');
    }

    /**
     * @inheritdoc
     */
    public function apply(RequestInterface $request)
    {
        $param = $request->getParam($this->getRequestVar());
        if (!is_string($param)) {
            return $this;
        }

        $this->selectedValues = array_values(
            array_intersect(self::STARS, explode(MultiSelect::SEPARATOR, $param))
        );
        if (!$this->selectedValues) {
            return $this;
        }

        $this->getLayer()->getProductCollection()->addFieldToFilter($this->getSearchField(), $this->getSearchValues());
        foreach ($this->selectedValues as $value) {
            $this->getLayer()->getState()->addFilter($this->_createItem($this->getStarLabel($value), $value));
        }

        return $this;
    }

    /**
     * @inheritdoc
     */
    protected function _getItemsData()
    {
        $counts = $this->selectedValues
            ? $this->optionCounter->getCounts($this->getLayer(), $this)
            : array_column(
                $this->getLayer()->getProductCollection()->getFacetedData($this->getSearchField()),
                'count',
                'value'
            );

        // Without any rated product the filter is left out.
        if (!array_intersect(self::STARS, array_keys(array_filter($counts))) && !$this->selectedValues) {
            return [];
        }

        // All five stars are always listed; the theme greys out the ones without products.
        foreach (self::STARS as $value) {
            $this->itemDataBuilder->addItemData(
                (string) $this->getStarLabel($value),
                $value,
                (int) ($counts[$value] ?? 0)
            );
        }

        return $this->itemDataBuilder->build();
    }

    /**
     * @param string $value
     * @return \Magento\Framework\Phrase
     */
    private function getStarLabel(string $value)
    {
        return $value === '1' ? __('1 star') : __('%1 stars', $value);
    }
}
