<?php

declare(strict_types=1);

namespace B2B\Marketplace\Model\Layer\Filter;

use Magento\Catalog\Model\Layer\Filter\Item;

/**
 * One option of a simple filter. A second click on the chosen option removes it.
 */
class FlagItem extends Item implements SelectableItemInterface
{
    public function isSelected(): bool
    {
        return (string) $this->getValue() === $this->getFilter()->getSelectedValue();
    }

    /**
     * @inheritdoc
     */
    public function getUrl()
    {
        return $this->isSelected() ? $this->getRemoveUrl() : parent::getUrl();
    }
}
