<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\ViewModel;

use B2B\BulkOrder\Model\Access;
use B2B\QuoteManagement\Model\CartLineMark;
use B2B\QuoteManagement\Model\MinQuoteQty;
use B2B\QuoteManagement\Model\RequestParser;
use Magento\Catalog\Helper\Data as CatalogHelper;
use Magento\Catalog\Model\Product\Type;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\Serialize\Serializer\JsonHexTag;
use Magento\Framework\Url\EncoderInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * Links and settings for the "Request a Quote" page and its buttons on the product page and in the cart.
 */
class QuoteRequest implements ArgumentInterface
{
    public function __construct(
        private readonly UrlInterface $urlBuilder,
        private readonly MinQuoteQty $minQuoteQty,
        private readonly JsonHexTag $json,
        private readonly EncoderInterface $urlEncoder,
        private readonly CatalogHelper $catalogHelper,
        private readonly CheckoutSession $checkoutSession,
        private readonly Access $access,
        private readonly CartLineMark $cartLineMark
    ) {
    }

    public function getPageUrl(): string
    {
        return $this->urlBuilder->getUrl('quotes/request');
    }

    public function getMinQty(): int
    {
        return $this->minQuoteQty->get();
    }

    public function getPageConfig(): string
    {
        return $this->serialize('B2B_QuoteManagement/js/quote-request', [
            'suggestUrl' => $this->urlBuilder->getUrl('bulkorder/product/suggest'),
            'checkUrl' => $this->urlBuilder->getUrl('quotes/request/check'),
            'submitUrl' => $this->urlBuilder->getUrl('quotes/request/submit'),
            'loginUrl' => $this->urlBuilder->getUrl('customer/account/login', [
                'referer' => $this->urlEncoder->encode($this->getPageUrl()),
            ]),
            'minQty' => $this->getMinQty(),
            'maxRows' => RequestParser::MAX_ROWS,
        ]);
    }

    /**
     * Only products that need no choice on the product page. The page is cached, so nothing personal here.
     */
    public function canQuoteProduct(): bool
    {
        $product = $this->catalogHelper->getProduct();

        return $product
            && in_array($product->getTypeId(), [Type::TYPE_SIMPLE, Type::TYPE_VIRTUAL], true)
            && !$product->getData('required_options')
            && $product->isSaleable();
    }

    public function getProductConfig(): string
    {
        return $this->serialize('B2B_QuoteManagement/js/quote-add', [
            'items' => [['id' => (int) $this->catalogHelper->getProduct()->getId(), 'qty' => $this->getMinQty()]],
            'qtyInput' => '#product_addtocart_form [name="qty"]',
            'minQty' => $this->getMinQty(),
        ]);
    }

    public function canQuoteCart(): bool
    {
        return $this->access->isAllowed() && $this->getCartItems();
    }

    public function getCartConfig(): string
    {
        return $this->serialize('B2B_QuoteManagement/js/quote-add', [
            'items' => $this->getCartItems(),
            'minQty' => $this->getMinQty(),
        ]);
    }

    /**
     * @return array<int, array{id: int, qty: int}>
     */
    private function getCartItems(): array
    {
        $items = [];
        foreach ($this->checkoutSession->getQuote()->getAllVisibleItems() as $item) {
            if (in_array($item->getProductType(), [Type::TYPE_SIMPLE, Type::TYPE_VIRTUAL], true)
                && !$this->cartLineMark->getQuoteItemId($item)
            ) {
                $items[] = ['id' => (int) $item->getProductId(), 'qty' => (int) $item->getQty()];
            }
        }

        return $items;
    }

    /**
     * @param array<string, mixed> $config
     */
    private function serialize(string $component, array $config): string
    {
        return (string) $this->json->serialize([$component => $config]);
    }
}
