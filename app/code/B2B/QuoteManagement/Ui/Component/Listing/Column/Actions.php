<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Ui\Component\Listing\Column;

use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;

/**
 * "Open" link of a quote.
 */
class Actions extends Column
{
    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        private readonly UrlInterface $urlBuilder,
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
        foreach ($dataSource['data']['items'] ?? [] as $key => $item) {
            $dataSource['data']['items'][$key][$this->getData('name')] = [
                'open' => [
                    'href' => $this->urlBuilder->getUrl('b2b_quotes/quote/view', ['id' => (int) $item['quote_id']]),
                    'label' => __('Open'),
                ],
            ];
        }

        return $dataSource;
    }
}
