<?php

declare(strict_types=1);

namespace B2B\WholesaleCustomer\ViewModel;

use Magento\Customer\Helper\Session\CurrentCustomer;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;

class ProfilePhoto implements ArgumentInterface
{
    public const ATTRIBUTE_CODE = 'profile_photo';

    public function __construct(
        private readonly UrlInterface $urlBuilder,
        private readonly CurrentCustomer $currentCustomer
    ) {
    }

    /**
     * Public address of the photo (served by Controller\View\Index). The short hash changes with the file,
     * so a new upload is not hidden by the browser cache.
     */
    public function getCurrentUrl(): ?string
    {
        $customer = $this->currentCustomer->getCustomer();
        $attribute = $customer->getCustomAttribute(self::ATTRIBUTE_CODE);
        $value = $attribute ? (string)$attribute->getValue() : '';
        if ($value === '') {
            return null;
        }

        return $this->urlBuilder->getUrl(
            'b2bphoto/view/index',
            ['id' => (int)$customer->getId(), 'v' => substr(md5($value), 0, 8)]
        );
    }
}
