<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Controller\Adminhtml\Quote;

use B2B\QuoteManagement\Model\AdminQuotes;
use B2B\QuoteManagement\Model\Quote;
use B2B\QuoteManagement\Model\Status;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\LocalizedException;

/**
 * Sends the answer of the admin: agree, new price or rejected for each product.
 */
class Answer extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'B2B_QuoteManagement::answer';
    public const FORM_KEY = 'b2b_quote_answer';

    private const MAX_COMMENT_LENGTH = 1000;

    public function __construct(
        Context $context,
        private readonly AdminQuotes $adminQuotes,
        private readonly DataPersistorInterface $dataPersistor
    ) {
        parent::__construct($context);
    }

    /**
     * @inheritDoc
     */
    public function execute()
    {
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
        $quote = $this->adminQuotes->get((int) $this->getRequest()->getParam('id'));
        if (!$quote) {
            $this->messageManager->addErrorMessage(__('This quote does not exist.'));

            return $redirect->setPath('*/*/');
        }

        $input = [
            'quote_id' => (int) $quote->getId(),
            'answer' => $this->getList('answer'),
            'price' => $this->getList('price'),
            'expires_at' => $this->getText('expires_at'),
            'comment' => mb_substr($this->getText('comment'), 0, self::MAX_COMMENT_LENGTH),
        ];
        try {
            $status = $this->send($quote, $input);
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
            // Shown again in the form, so nothing has to be typed twice.
            $this->dataPersistor->set(self::FORM_KEY, $input);

            return $redirect->setPath('*/*/view', ['id' => $quote->getId()]);
        }
        $this->messageManager->addSuccessMessage(
            $status === Status::REJECTED
                ? __('Quote %1 was rejected.', $quote->getNumber())
                : __('The offer for quote %1 was sent.', $quote->getNumber())
        );

        return $redirect->setPath('*/*/');
    }

    /**
     * @param Quote $quote
     * @param array<string, mixed> $input
     * @return string The new status
     * @throws LocalizedException
     */
    private function send(Quote $quote, array $input): string
    {
        $answers = $input['answer'];
        if ($this->getRequest()->getParam('reject_all')) {
            $answers = array_fill_keys(array_keys($answers), Status::ANSWER_REJECTED);
        }

        return $this->adminQuotes->answer(
            $quote,
            $answers,
            $input['price'],
            $input['expires_at'],
            $input['comment']
        );
    }

    /**
     * @return array<int|string, mixed>
     */
    private function getList(string $name): array
    {
        $value = $this->getRequest()->getParam($name);

        return is_array($value) ? $value : [];
    }

    private function getText(string $name): string
    {
        $value = $this->getRequest()->getParam($name);

        return is_string($value) ? trim($value) : '';
    }
}
