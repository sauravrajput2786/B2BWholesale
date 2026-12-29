<?php

declare(strict_types=1);

namespace B2B\Marketplace\ViewModel;

use Magento\Catalog\Model\Layer\Resolver;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * The category being viewed, to highlight its chip.
 */
class CurrentCategory implements ArgumentInterface
{
    public function __construct(
        private readonly Resolver $layerResolver
    ) {
    }

    public function getId(): int
    {
        return (int) $this->layerResolver->get()->getCurrentCategory()->getId();
    }
}
