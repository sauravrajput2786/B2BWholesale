<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Ui\Component\Listing\Column;

use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;

/**
 * An amount in the currency of its quote.
 */
class Amount extends Column
{
    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        private readonly PriceCurrencyInterface $priceCurrency,
        array $components = [],
        array $data = []
    ) {
        parent::__construct($context, $uiComponentFactory, $components, $data);
    }

    /**
     * @inheritDoc
     */
    public function prepareDataSource(array $dataSource)
    {
        $name = $this->getData('name');
        foreach ($dataSource['data']['items'] ?? [] as $key => $item) {
            $dataSource['data']['items'][$key][$name] = isset($item[$name])
                ? $this->priceCurrency->format(
                    (float) $item[$name],
                    false,
                    PriceCurrencyInterface::DEFAULT_PRECISION,
                    null,
                    $item['currency_code']
                )
                : '–';
        }

        return $dataSource;
    }
}
