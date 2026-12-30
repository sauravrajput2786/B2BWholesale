<?php

declare(strict_types=1);

namespace B2B\Marketplace\Model\Layer\Filter;

/**
 * A filter option that is shown as a checkbox.
 */
interface SelectableItemInterface
{
    public function isSelected(): bool;
}
