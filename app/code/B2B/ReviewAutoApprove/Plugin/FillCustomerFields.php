<?php

declare(strict_types=1);

namespace B2B\ReviewAutoApprove\Plugin;

use Magento\Customer\Model\Session;
use Magento\Review\Controller\Product\Post;

/**
 * The simple review form only asks for stars and text. Nickname and summary are filled here,
 * on the server, so a logged-in customer cannot post under another name.
 */
class FillCustomerFields
{
    private const TITLE_LENGTH = 60;

    public function __construct(private readonly Session $customerSession)
    {
    }

    public function beforeExecute(Post $subject): void
    {
        if (!$this->customerSession->isLoggedIn()) {
            return;
        }

        $request = $subject->getRequest();
        $detail = trim((string)$request->getPostValue('detail'));
        $request->setPostValue('nickname', (string)$this->customerSession->getCustomer()->getFirstname());
        $request->setPostValue('title', mb_strimwidth($detail, 0, self::TITLE_LENGTH, '…'));
    }
}
