<?php

declare(strict_types=1);

namespace B2B\Marketplace\ViewModel;

use Magento\Catalog\Model\Product\ProductList\Toolbar;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * Data for the Min / Max price boxes. Magento reads the range from the address as "price=min-max".
 */
class PriceRange implements ArgumentInterface
{
    public const REQUEST_VAR = 'price';

    /**
     * Magento leaves out products at exactly the upper price, so one paisa is added to the customer's maximum.
     */
    private const MAX_STEP = 0.01;

    public function __construct(
        private readonly RequestInterface $request,
        private readonly UrlInterface $urlBuilder,
        private readonly PriceCurrencyInterface $priceCurrency
    ) {
    }

    public function getMin(): string
    {
        $min = $this->getRange()[0];

        return (float) $min > 0 ? $this->format((float) $min) : '';
    }

    public function getMax(): string
    {
        $max = $this->getRange()[1];

        return $max === '' ? '' : $this->format((float) $max - self::MAX_STEP);
    }

    public function getMaxStep(): float
    {
        return self::MAX_STEP;
    }

    public function getCurrencySymbol(): string
    {
        return (string) $this->priceCurrency->getCurrencySymbol();
    }

    /**
     * This page with its other filters and sorting, without the price and from the first page.
     */
    public function getUrlWithoutPrice(): string
    {
        return $this->urlBuilder->getUrl('*/*/*', [
            '_current' => true,
            '_use_rewrite' => true,
            '_query' => [self::REQUEST_VAR => null, Toolbar::PAGE_PARM_NAME => null],
        ]);
    }

    /**
     * @return string[] Minimum and maximum, empty when not set
     */
    private function getRange(): array
    {
        $value = $this->request->getParam(self::REQUEST_VAR);
        if (!is_string($value) || !preg_match('/^(\d*\.?\d*)-(\d*\.?\d*)$/', $value, $parts)) {
            return ['', ''];
        }

        return [$parts[1], $parts[2]];
    }

    private function format(float $price): string
    {
        return (string) round(max(0.0, $price), 2);
    }
}
