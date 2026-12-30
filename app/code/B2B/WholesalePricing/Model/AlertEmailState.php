<?php

declare(strict_types=1);

namespace B2B\WholesalePricing\Model;

/**
 * On only while Magento builds the price and stock alert emails; off everywhere else.
 */
class AlertEmailState
{
    private bool $active = false;

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): void
    {
        $this->active = $active;
    }
}
