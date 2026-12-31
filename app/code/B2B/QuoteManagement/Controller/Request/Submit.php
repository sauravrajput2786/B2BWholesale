<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Controller\Request;

use B2B\BulkOrder\Model\Access;
use B2B\QuoteManagement\Model\CustomerQuotes;
use B2B\QuoteManagement\Model\RequestChecker;
use B2B\QuoteManagement\Model\RequestParser;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Data\Form\FormKey\Validator;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\UrlInterface;

/**
 * Sends the quote. The rows are checked again, because prices and stock may have changed.
 */
class Submit implements HttpPostActionInterface
{
    private const MAX_NOTE_LENGTH = 1000;

    public function __construct(
        private readonly RequestInterface $request,
        private readonly JsonFactory $jsonFactory,
        private readonly Validator $formKeyValidator,
        private readonly Access $access,
        private readonly Session $customerSession,
        private readonly RequestParser $requestParser,
        private readonly RequestChecker $requestChecker,
        private readonly CustomerQuotes $customerQuotes,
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

        $json = $this->request->getParam('rows');
        $note = $this->request->getParam('note');
        $rows = $this->requestParser->parse(is_string($json) ? $json : '', '', $this->requestChecker->getMinQty());
        $checked = $this->requestChecker->check(array_slice($rows, 0, RequestParser::MAX_ROWS));
        $summary = $this->requestChecker->summarize($checked);
        if (!$summary['canSend'] || count($rows) > RequestParser::MAX_ROWS) {
            return $result->setData([
                'rows' => $checked,
                'summary' => $summary,
                'message' => (string) __('The quote was not sent. Please check the marked rows.'),
            ]);
        }

        $quote = $this->customerQuotes->create(
            (int) $this->customerSession->getCustomerId(),
            $checked,
            is_string($note) ? mb_substr(trim($note), 0, self::MAX_NOTE_LENGTH) : ''
        );
        $this->messageManager->addSuccessMessage(__('Your quote %1 was sent.', $quote->getNumber()));

        return $result->setData(['redirect' => $this->urlBuilder->getUrl('quotes')]);
    }
}
