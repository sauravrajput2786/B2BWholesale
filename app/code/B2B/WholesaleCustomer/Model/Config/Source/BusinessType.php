<?php

declare(strict_types=1);

namespace B2B\WholesaleCustomer\Model\Config\Source;

use Magento\Eav\Model\Entity\Attribute\Source\AbstractSource;

class BusinessType extends AbstractSource
{
    public const RETAILER = 'retailer';
    public const RESELLER = 'reseller';
    public const DISTRIBUTOR = 'distributor';
    public const OTHER = 'other';

    /**
     * @inheritDoc
     */
    public function getAllOptions(): array
    {
        if ($this->_options === null) {
            $this->_options = [
                ['value' => '', 'label' => __('Please select')],
                ['value' => self::RETAILER, 'label' => __('Retailer')],
                ['value' => self::RESELLER, 'label' => __('Reseller')],
                ['value' => self::DISTRIBUTOR, 'label' => __('Distributor')],
                ['value' => self::OTHER, 'label' => __('Other')],
            ];
        }

        return $this->_options;
    }
}
