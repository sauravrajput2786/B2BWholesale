<?php

declare(strict_types=1);

namespace B2B\Marketplace\Model\Layer\Filter;

use Magento\Catalog\Model\Layer\Filter\Item;

/**
 * One option of a multi-select filter. Its links add or remove only this option.
 */
class MultiSelectItem extends Item implements SelectableItemInterface
{
    public function isSelected(): bool
    {
        return in_array((string) $this->getValue(), $this->getFilter()->getSelectedValues(), true);
    }

    /**
     * @inheritdoc
     */
    public function getUrl()
    {
        $value = (string) $this->getValue();
        $values = $this->getFilter()->getSelectedValues();

        return $this->buildUrl($this->isSelected() ? array_diff($values, [$value]) : [...$values, $value]);
    }

    /**
     * @inheritdoc
     */
    public function getRemoveUrl()
    {
        return $this->buildUrl(array_diff($this->getFilter()->getSelectedValues(), [(string) $this->getValue()]));
    }

    /**
     * @param string[] $values
     */
    private function buildUrl(array $values): string
    {
        // Same order every time, so the page cache keeps one page per selection.
        sort($values);

        return $this->_url->getUrl('*/*/*', [
            '_current' => true,
            '_use_rewrite' => true,
            '_query' => [
                $this->getFilter()->getRequestVar() => $values ? implode(MultiSelect::SEPARATOR, $values) : null,
                $this->_htmlPagerBlock->getPageVarName() => null,
            ],
        ]);
    }
}
