<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Model\Email;

use Magento\Framework\Serialize\Serializer\Json;

/**
 * Takes one quote step from the queue and sends its emails.
 */
class Consumer
{
    public function __construct(
        private readonly Json $json,
        private readonly Sender $sender
    ) {
    }

    public function process(string $message): void
    {
        $step = $this->json->unserialize($message);
        $this->sender->send((int) $step['quote_id'], (string) $step['status']);
    }
}
