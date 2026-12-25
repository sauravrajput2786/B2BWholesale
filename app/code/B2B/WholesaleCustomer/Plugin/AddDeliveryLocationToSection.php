<?php

declare(strict_types=1);

namespace B2B\WholesaleCustomer\Plugin;

use Magento\Customer\CustomerData\Customer as CustomerSection;
use Magento\Customer\Helper\Session\CurrentCustomer;

/**
 * Adds the delivery location (default shipping address) to the existing "customer" section,
 * so the header can show it without making the page uncacheable.
 */
class AddDeliveryLocationToSection
{
    public function __construct(private readonly CurrentCustomer $currentCustomer)
    {
    }

    public function afterGetSectionData(CustomerSection $subject, array $result): array
    {
        if (!$result) {
            return $result;
        }

        $customer = $this->currentCustomer->getCustomer();
        $defaultShippingId = (int)$customer->getDefaultShipping();
        $result['b2b_city'] = '';
        $result['b2b_addresses'] = [];

        foreach ($customer->getAddresses() ?? [] as $address) {
            $id = (int)$address->getId();
            $isSelected = $id === $defaultShippingId;
            $result['b2b_addresses'][] = [
                'id' => $id,
                'label' => implode(', ', array_filter([
                    implode(', ', (array)$address->getStreet()),
                    $address->getCity(),
                    $address->getRegion()?->getRegion(),
                    $address->getPostcode(),
                ])),
                'selected' => $isSelected,
            ];
            if ($isSelected) {
                $result['b2b_city'] = (string)$address->getCity();
            }
        }

        return $result;
    }
}
