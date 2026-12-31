<?php

declare(strict_types=1);

namespace B2B\BulkOrder\Controller\Order;

use B2B\BulkOrder\Model\Access;
use B2B\BulkOrder\Model\ListParser;
use B2B\BulkOrder\Model\RowChecker;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Data\Form\FormKey\Validator;

/**
 * Product, price and stock of the rows in the table, plus a typed or pasted list. Changes nothing.
 */
class Check implements HttpPostActionInterface
{
    public function __construct(
        private readonly RequestInterface $request,
        private readonly JsonFactory $jsonFactory,
        private readonly Validator $formKeyValidator,
        private readonly Access $access,
        private readonly ListParser $listParser,
        private readonly RowChecker $rowChecker
    ) {
    }

    public function execute(): ResultInterface
    {
        $result = $this->jsonFactory->create();
        if (!$this->formKeyValidator->validate($this->request)) {
            return $result->setHttpResponseCode(403)->setData(['success' => false]);
        }
        if (!$this->access->isAllowed()) {
            return $result->setHttpResponseCode(401)->setData(['success' => false]);
        }

        $json = $this->request->getParam('rows');
        $text = $this->request->getParam('text');
        $rows = array_merge(
            $this->listParser->parseRows(is_string($json) ? $json : ''),
            $this->listParser->parseText(is_string($text) ? $text : '', $this->rowChecker->getMinQty())
        );
        $skipped = max(0, count($rows) - ListParser::MAX_ROWS);
        $checked = $this->rowChecker->check(array_slice($rows, 0, ListParser::MAX_ROWS));

        return $result->setData([
            'success' => true,
            'rows' => $checked,
            'summary' => $this->rowChecker->summarize($checked),
            'message' => $skipped
                ? (string) __('Only %1 rows fit at once. %2 lines were left out.', ListParser::MAX_ROWS, $skipped)
                : '',
        ]);
    }
}
