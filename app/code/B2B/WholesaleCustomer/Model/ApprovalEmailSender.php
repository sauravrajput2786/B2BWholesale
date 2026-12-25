<?php

declare(strict_types=1);

namespace B2B\WholesaleCustomer\Model;

use B2B\WholesaleCustomer\Model\Config\Source\ApprovalStatus;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\App\Area;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

class ApprovalEmailSender
{
    private const XML_PATH_SENDER = 'customer/b2b_wholesale/email_identity';
    private const XML_PATH_TEMPLATE = [
        ApprovalStatus::APPROVED => 'customer/b2b_wholesale/approved_template',
        ApprovalStatus::REJECTED => 'customer/b2b_wholesale/rejected_template',
    ];

    public function __construct(
        private readonly TransportBuilder $transportBuilder,
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly StoreManagerInterface $storeManager,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Send the approved or rejected email. A mail failure is logged and never blocks the customer save.
     */
    public function send(CustomerInterface $customer, string $status): void
    {
        if (!isset(self::XML_PATH_TEMPLATE[$status])) {
            return;
        }

        $storeId = (int) $customer->getStoreId()
            ?: (int) $this->storeManager->getWebsite($customer->getWebsiteId())->getDefaultStore()->getId();

        try {
            $this->transportBuilder
                ->setTemplateIdentifier($this->getConfig(self::XML_PATH_TEMPLATE[$status], $storeId))
                ->setTemplateOptions(['area' => Area::AREA_FRONTEND, 'store' => $storeId])
                ->setTemplateVars(['customer_name' => $customer->getFirstname() . ' ' . $customer->getLastname()])
                ->setFromByScope($this->getConfig(self::XML_PATH_SENDER, $storeId), $storeId)
                ->addTo($customer->getEmail(), $customer->getFirstname() . ' ' . $customer->getLastname())
                ->getTransport()
                ->sendMessage();
        } catch (LocalizedException $e) {
            $this->logger->error(
                'B2B_WholesaleCustomer: could not send "' . $status . '" email for customer ID '
                . $customer->getId() . ': ' . $e->getMessage()
            );
        }
    }

    private function getConfig(string $path, int $storeId): string
    {
        return (string) $this->scopeConfig->getValue($path, ScopeInterface::SCOPE_STORE, $storeId);
    }
}
