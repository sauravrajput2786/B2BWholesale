<?php

declare(strict_types=1);

namespace B2B\WholesalePricing\Plugin;

use B2B\WholesalePricing\Model\AlertEmailState;
use Magento\ProductAlert\Model\Mailing\Consumer;

/**
 * Tells WholesalePriceInAlertEmail when alert emails are being sent.
 * An around plugin, because the state must also go off when sending fails.
 */
class MarkAlertEmailSending
{
    public function __construct(
        private readonly AlertEmailState $alertEmailState
    ) {
    }

    /**
     * @param Consumer $subject
     * @param callable $proceed
     * @param mixed ...$args
     * @return mixed
     */
    public function aroundProcess(Consumer $subject, callable $proceed, ...$args)
    {
        $this->alertEmailState->setActive(true);
        try {
            return $proceed(...$args);
        } finally {
            $this->alertEmailState->setActive(false);
        }
    }
}
