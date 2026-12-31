<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Controller\Request;

use B2B\BulkOrder\Model\Access;
use B2B\QuoteManagement\Model\RequestChecker;
use B2B\QuoteManagement\Model\RequestParser;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Data\Form\FormKey\Validator;

/**
 * Checks the rows of the page, plus a pasted list. Changes nothing.
 */
class Check implements HttpPostActionInterface
{
    public function __construct(
        private readonly RequestInterface $request,
        private readonly JsonFactory $jsonFactory,
        private readonly Validator $formKeyValidator,
        private readonly Access $access,
        private readonly RequestParser $requestParser,
        private readonly RequestChecker $requestChecker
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
        $text = $this->request->getParam('text');
        $rows = $this->requestParser->parse(
            is_string($json) ? $json : '',
            is_string($text) ? $text : '',
            $this->requestChecker->getMinQty()
        );
        $skipped = max(0, count($rows) - RequestParser::MAX_ROWS);
        $checked = $this->requestChecker->check(array_slice($rows, 0, RequestParser::MAX_ROWS));

        return $result->setData([
            'rows' => $checked,
            'summary' => $this->requestChecker->summarize($checked),
            'message' => $skipped
                ? (string) __('A quote can have %1 products. %2 lines were left out.', RequestParser::MAX_ROWS, $skipped)
                : '',
        ]);
    }
}
