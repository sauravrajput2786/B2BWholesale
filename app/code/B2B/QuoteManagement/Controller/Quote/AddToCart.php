<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Controller\Quote;

use B2B\BulkOrder\Model\Access;
use B2B\QuoteManagement\Model\CustomerQuotes;
use B2B\QuoteManagement\Model\QuoteToCart;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Data\Form\FormKey\Validator;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\UrlInterface;

/**
 * Adds an accepted quote to the cart. When the cart has the same products, it asks the customer first.
 */
class AddToCart implements HttpPostActionInterface
{
    public function __construct(
        private readonly RequestInterface $request,
        private readonly JsonFactory $jsonFactory,
        private readonly Validator $formKeyValidator,
        private readonly Access $access,
        private readonly Session $customerSession,
        private readonly CustomerQuotes $customerQuotes,
        private readonly QuoteToCart $quoteToCart,
        private readonly ManagerInterface $messageManager,
        private readonly UrlInterface $urlBuilder
    ) {
    }

    public function execute(): ResultInterface
    {
        $result = $this->jsonFactory->create();
        if (!$this->formKeyValidator->validate($this->request)) {
            return $result->setHttpResponseCode(403)->setData([]);
        }
        if (!$this->access->isAllowed()) {
            return $result->setHttpResponseCode(401)->setData([]);
        }
        $quote = $this->customerQuotes->get(
            (int) $this->request->getParam('id'),
            (int) $this->customerSession->getCustomerId()
        );
        if (!$quote) {
            return $result->setHttpResponseCode(404)->setData([]);
        }

        $choice = $this->request->getParam('choice');
        $hasChoice = in_array($choice, [QuoteToCart::CHOICE_REPLACE, QuoteToCart::CHOICE_KEEP], true);
        try {
            $same = $hasChoice ? [] : $this->quoteToCart->getSameProducts($quote);
            if ($same) {
                return $result->setData(['same' => $same]);
            }
            if ($this->quoteToCart->add($quote, $hasChoice ? $choice : QuoteToCart::CHOICE_KEEP)) {
                $this->messageManager->addSuccessMessage(
                    __('The products of quote %1 are in your cart.', $quote->getNumber())
                );
            } else {
                $this->messageManager->addNoticeMessage(__('This quote is already in your cart.'));
            }
        } catch (LocalizedException $e) {
            return $result->setData(['message' => $e->getMessage()]);
        }

        return $result->setData(['redirect' => $this->urlBuilder->getUrl('checkout/cart')]);
    }
}
