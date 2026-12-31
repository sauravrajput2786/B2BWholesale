<?php

declare(strict_types=1);

namespace B2B\BulkOrder\Controller\Order;

use B2B\BulkOrder\Model\Access;
use B2B\BulkOrder\Model\CartAdder;
use B2B\BulkOrder\Model\ListParser;
use B2B\BulkOrder\Model\RowChecker;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Data\Form\FormKey\Validator;
use Psr\Log\LoggerInterface;

/**
 * Adds the good rows to the cart and sends the rows with a problem back.
 */
class Add implements HttpPostActionInterface
{
    public function __construct(
        private readonly RequestInterface $request,
        private readonly JsonFactory $jsonFactory,
        private readonly Validator $formKeyValidator,
        private readonly Access $access,
        private readonly ListParser $listParser,
        private readonly RowChecker $rowChecker,
        private readonly CartAdder $cartAdder,
        private readonly LoggerInterface $logger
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
        $rows = array_slice($this->listParser->parseRows(is_string($json) ? $json : ''), 0, ListParser::MAX_ROWS);
        try {
            // Checked again: price and stock may have changed since the page showed them.
            $rows = $this->rowChecker->check($rows);
            $good = array_filter(
                $rows,
                static fn (array $row): bool => $row['status'] !== RowChecker::STATUS_ERROR
            );
            $errors = $this->cartAdder->add($good);
        } catch (\Exception $e) {
            $this->logger->error('Bulk order could not be added to the cart.', ['exception' => $e]);

            return $result->setHttpResponseCode(500)->setData(['success' => false]);
        }

        foreach ($errors as $key => $message) {
            $rows[$key]['status'] = RowChecker::STATUS_ERROR;
            $rows[$key]['message'] = $message;
        }
        $added = $errors ? 0 : count($good);
        // Without errors from the cart the good rows are in it, so only the problem rows stay.
        $left = $errors ? $rows : array_values(array_diff_key($rows, $good));

        return $result->setData([
            'success' => true,
            'added' => $added,
            'rows' => $left,
            'summary' => $this->rowChecker->summarize($left),
        ]);
    }
}
