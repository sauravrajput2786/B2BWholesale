<?php

declare(strict_types=1);

namespace B2B\Marketplace\ViewModel;

use Magento\Catalog\Helper\Data as CatalogHelper;
use Magento\Catalog\Model\Layer\Resolver;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Where the "Recently viewed" row is shown. The products come from the browser, so the page stays in the Full Page Cache.
 */
class RecentlyViewed implements ArgumentInterface
{
    public function __construct(
        private readonly CatalogHelper $catalogHelper,
        private readonly Resolver $layerResolver,
        private readonly WholesaleBanner $marketplaceLink,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    /**
     * The product being viewed, 0 on other pages.
     */
    public function getProductId(): int
    {
        return (int) $this->catalogHelper->getProduct()?->getId();
    }

    /**
     * Product pages and "All Products", not the other categories.
     */
    public function isVisible(): bool
    {
        return $this->getProductId() > 0 || $this->isAllProductsPage();
    }

    /**
     * Each website has its own list.
     */
    public function getWebsiteId(): int
    {
        return (int) $this->storeManager->getStore()->getWebsiteId();
    }

    private function isAllProductsPage(): bool
    {
        $categoryUrl = (string) $this->layerResolver->get()->getCurrentCategory()->getUrl();

        return $this->getPath($categoryUrl) === $this->getPath($this->marketplaceLink->getAllProductsUrl());
    }

    private function getPath(string $url): string
    {
        return rtrim(explode('?', $url, 2)[0], '/');
    }
}
