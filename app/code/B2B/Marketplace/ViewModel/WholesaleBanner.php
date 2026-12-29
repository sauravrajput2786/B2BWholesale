<?php

declare(strict_types=1);

namespace B2B\Marketplace\ViewModel;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Link of the home page banner for signed-in wholesale customers.
 */
class WholesaleBanner implements ArgumentInterface
{
    private const XML_PATH_ALL_PRODUCTS_PATH = 'catalog/b2b_marketplace/all_products_path';

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly UrlInterface $urlBuilder
    ) {
    }

    public function getAllProductsUrl(): string
    {
        $path = (string) $this->scopeConfig->getValue(self::XML_PATH_ALL_PRODUCTS_PATH, ScopeInterface::SCOPE_WEBSITE);

        return $this->urlBuilder->getUrl('', ['_direct' => ltrim(trim($path), '/')]);
    }
}
