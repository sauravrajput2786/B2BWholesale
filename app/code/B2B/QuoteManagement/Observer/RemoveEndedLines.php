<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Observer;

use B2B\QuoteManagement\Model\QuotedCart;
use Magento\Checkout\Model\Cart;
use Magento\Checkout\Model\Session;
use Magento\Framework\App\ActionFlag;
use Magento\Framework\App\ActionInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\UrlInterface;

/**
 * Opening the cart or the checkout removes lines whose offer has ended and tells the customer.
 */
class RemoveEndedLines implements ObserverInterface
{
    private const CART_ACTION = 'checkout_cart_index';

    public function __construct(
        private readonly Session $checkoutSession,
        private readonly Cart $cart,
        private readonly QuotedCart $quotedCart,
        private readonly ManagerInterface $messageManager,
        private readonly ActionFlag $actionFlag,
        private readonly UrlInterface $urlBuilder
    ) {
    }

    public function execute(Observer $observer): void
    {
        if (!$this->checkoutSession->getQuoteId()) {
            return;
        }
        $ended = $this->quotedCart->getEndedItems($this->checkoutSession->getQuote());
        if (!$ended) {
            return;
        }

        $names = [];
        foreach ($ended as $item) {
            $names[] = (string) $item->getName();
            $this->cart->removeItem($item->getId());
        }
        $this->quotedCart->forgetTotals($this->cart->getQuote());
        $this->cart->save();
        $this->messageManager->addNoticeMessage(
            __('We removed these products from your cart, because their quote has ended: %1.', implode(', ', $names))
        );

        if ($observer->getEvent()->getData('request')->getFullActionName() !== self::CART_ACTION) {
            // At checkout the total would change without a word, so show the cart first.
            $this->actionFlag->set('', ActionInterface::FLAG_NO_DISPATCH, true);
            $observer->getEvent()->getData('controller_action')->getResponse()
                ->setRedirect($this->urlBuilder->getUrl('checkout/cart'));
        }
    }
}
