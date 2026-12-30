<?php

declare(strict_types=1);

namespace B2B\Marketplace\Model\Layer\Filter;

/**
 * A filter that accepts several values at once, for example "rating=4,5".
 */
interface MultiValueFilterInterface
{
    /**
     * @return string[]
     */
    public function getSelectedValues(): array;

    /**
     * Field of the search index
     */
    public function getSearchField(): string;

    /**
     * @return int[]|string[] Selected values in the type of the search index
     */
    public function getSearchValues(): array;
}
