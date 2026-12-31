<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Controller\Quote;

use B2B\QuoteManagement\Model\CustomerQuotes;
use B2B\QuoteManagement\Model\PageGuard;
use B2B\QuoteManagement\Model\Status;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Data\Form\FormKey\Validator;
use Magento\Framework\Message\ManagerInterface;

/**
 * The customer accepts or declines an offer.
 */
class Answer implements HttpPostActionInterface
{
    private const STATUS_BY_ANSWER = ['accept' => Status::ACCEPTED, 'decline' => Status::DECLINED];

    public function __construct(
        private readonly RequestInterface $request,
        private readonly ResultFactory $resultFactory,
        private readonly Validator $formKeyValidator,
        private readonly PageGuard $pageGuard,
        private readonly Session $customerSession,
        private readonly CustomerQuotes $customerQuotes,
        private readonly ManagerInterface $messageManager
    ) {
    }

    public function execute(): ResultInterface
    {
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
        if (!$this->formKeyValidator->validate($this->request)) {
            return $redirect->setPath('quotes');
        }
        $refusal = $this->pageGuard->getRefusal();
        if ($refusal) {
            // After sign in open the list: this address only takes a form.
            $this->customerSession->unsBeforeAuthUrl();

            return $refusal;
        }

        $quoteId = (int) $this->request->getParam('id');
        $answer = $this->request->getParam('answer');
        $status = is_string($answer) ? self::STATUS_BY_ANSWER[$answer] ?? null : null;
        $customerId = (int) $this->customerSession->getCustomerId();
        if ($status !== null && $this->customerQuotes->answer($quoteId, $customerId, $status)) {
            $this->messageManager->addSuccessMessage(
                $status === Status::ACCEPTED ? __('You accepted the offer.') : __('You declined the offer.')
            );
        } else {
            $this->messageManager->addErrorMessage(__('This offer can no longer be answered.'));
        }

        return $redirect->setPath('quotes/quote/view', ['id' => $quoteId]);
    }
}
