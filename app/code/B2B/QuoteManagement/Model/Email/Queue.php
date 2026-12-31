<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Model\Email;

use Magento\Framework\MessageQueue\PublisherInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Psr\Log\LoggerInterface;

/**
 * Puts the emails of a quote step in the queue. The emails are sent later by Consumer.
 */
class Queue
{
    private const TOPIC = 'b2b.quote.email';

    public function __construct(
        private readonly PublisherInterface $publisher,
        private readonly Json $json,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Call it after the step is saved. A queue problem is logged and never undoes the step.
     *
     * @param int $quoteId
     * @param string $status The status the quote just got
     */
    public function add(int $quoteId, string $status): void
    {
        try {
            $this->publisher->publish(
                self::TOPIC,
                $this->json->serialize(['quote_id' => $quoteId, 'status' => $status])
            );
        } catch (\Exception $e) {
            $this->logger->error(
                'B2B_QuoteManagement: could not queue the "' . $status . '" email of quote ID ' . $quoteId,
                ['exception' => $e]
            );
        }
    }
}
