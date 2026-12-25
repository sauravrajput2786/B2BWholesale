<?php

declare(strict_types=1);

namespace B2B\WholesalePricing\Plugin;

use Magento\OfflineShipping\Model\Carrier\Flatrate;
use Magento\Shipping\Model\Rate\Result;

/**
 * When the flat rate is free (cart price rule), say so in the method title shown at checkout.
 */
class FreeShippingLabel
{
    /**
     * @param Flatrate $subject
     * @param Result|bool $result
     * @return Result|bool
     */
    public function afterCollectRates(Flatrate $subject, $result)
    {
        if (!$result instanceof Result) {
            return $result;
        }

        foreach ($result->getAllRates() as $rate) {
            if ((float) $rate->getPrice() === 0.0) {
                $rate->setMethodTitle(__('Free Shipping - offer applied'));
            }
        }

        return $result;
    }
}
