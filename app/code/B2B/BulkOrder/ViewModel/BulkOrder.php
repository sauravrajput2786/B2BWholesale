<?php

declare(strict_types=1);

namespace B2B\BulkOrder\ViewModel;

use B2B\BulkOrder\Model\ListParser;
use B2B\Marketplace\ViewModel\ProductCard;
use B2B\Marketplace\ViewModel\RecentlyViewed;
use Magento\Framework\Serialize\Serializer\JsonHexTag;
use Magento\Framework\Url\EncoderInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * Links and settings only: rows, prices and past orders are loaded after the page, so the page can be cached.
 */
class BulkOrder implements ArgumentInterface
{
    public function __construct(
        private readonly UrlInterface $urlBuilder,
        private readonly ProductCard $productCard,
        private readonly RecentlyViewed $marketplacePage,
        private readonly JsonHexTag $json,
        private readonly EncoderInterface $urlEncoder
    ) {
    }

    public function getPageUrl(): string
    {
        return $this->urlBuilder->getUrl('bulkorder');
    }

    public function getMinQty(): int
    {
        return $this->productCard->getStartQty();
    }

    /**
     * On a category page this is true only for "All Products".
     */
    public function isAllProductsPage(): bool
    {
        return $this->marketplacePage->isVisible();
    }

    public function getJsConfig(): string
    {
        return (string) $this->json->serialize([
            'B2B_BulkOrder/js/bulk-order' => [
                'suggestUrl' => $this->urlBuilder->getUrl('bulkorder/product/suggest'),
                'checkUrl' => $this->urlBuilder->getUrl('bulkorder/order/check'),
                'addUrl' => $this->urlBuilder->getUrl('bulkorder/order/add'),
                'historyUrl' => $this->urlBuilder->getUrl('bulkorder/order/history'),
                'loginUrl' => $this->urlBuilder->getUrl('customer/account/login', [
                    'referer' => $this->urlEncoder->encode($this->getPageUrl()),
                ]),
                'minQty' => $this->getMinQty(),
                'maxRows' => ListParser::MAX_ROWS,
            ],
        ]);
    }
}
