<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Model\Email;

use B2B\QuoteManagement\Model\Quote;
use B2B\QuoteManagement\Model\QuoteFactory;
use B2B\QuoteManagement\Model\ResourceModel\Quote as QuoteResource;
use B2B\QuoteManagement\Model\Status;
use Magento\Customer\Model\Customer;
use Magento\Customer\Model\CustomerRegistry;
use Magento\Framework\App\Area;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Store\Model\App\Emulation;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Sends the emails that belong to a step of a quote, to the customer and to the sales team.
 */
class Sender
{
    private const CUSTOMER_TEMPLATES = [
        Status::SUBMITTED => 'b2b_quote_customer_received',
        Status::APPROVED => 'b2b_quote_customer_offer',
        Status::COUNTERED => 'b2b_quote_customer_offer',
        Status::REJECTED => 'b2b_quote_customer_rejected',
        Status::EXPIRED => 'b2b_quote_customer_ended',
    ];
    private const SALES_TEMPLATES = [
        Status::SUBMITTED => 'b2b_quote_sales_new',
        Status::ACCEPTED => 'b2b_quote_sales_answered',
        Status::DECLINED => 'b2b_quote_sales_answered',
    ];

    private const XML_PATH_SALES_EMAIL = 'customer/b2b_quotes/sales_email';
    private const XML_PATH_STORE_SALES_EMAIL = 'trans_email/ident_sales/email';
    private const SENDER = 'sales';

    public function __construct(
        private readonly QuoteFactory $quoteFactory,
        private readonly QuoteResource $quoteResource,
        private readonly Status $status,
        private readonly CustomerRegistry $customerRegistry,
        private readonly TransportBuilder $transportBuilder,
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly StoreManagerInterface $storeManager,
        private readonly Emulation $emulation,
        private readonly PriceCurrencyInterface $priceCurrency,
        private readonly TimezoneInterface $timezone,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @param int $quoteId
     * @param string $status The step to write about; the quote itself can be further already
     */
    public function send(int $quoteId, string $status): void
    {
        $quote = $this->quoteFactory->create();
        $this->quoteResource->load($quote, $quoteId);
        if (!$quote->getId()) {
            return;
        }

        $customerId = (int) $quote->getData('customer_id');
        // The queue process runs for a long time, so the customer it remembers can be old.
        $this->customerRegistry->remove($customerId);
        try {
            $customer = $this->customerRegistry->retrieve($customerId);
        } catch (NoSuchEntityException) {
            return;
        }

        $storeId = $this->getStoreId($quote);
        $vars = $this->getVars($quote, $customer, $status, $storeId);
        if (isset(self::CUSTOMER_TEMPLATES[$status])) {
            $template = self::CUSTOMER_TEMPLATES[$status];
            $this->sendOne($template, $vars, $storeId, (string) $customer->getEmail(), $vars['customer_name']);
        }
        if (isset(self::SALES_TEMPLATES[$status])) {
            $this->sendOne(self::SALES_TEMPLATES[$status], $vars, $storeId, $this->getSalesEmail($storeId));
        }
    }

    /**
     * A failed email is logged, so the other email of the same step is still sent.
     *
     * @param array<string, mixed> $vars
     */
    private function sendOne(string $template, array $vars, int $storeId, string $email, string $name = ''): void
    {
        try {
            $this->transportBuilder
                ->setTemplateIdentifier($template)
                ->setTemplateOptions(['area' => Area::AREA_FRONTEND, 'store' => $storeId])
                ->setTemplateVars($vars)
                ->setFromByScope(self::SENDER, $storeId)
                ->addTo($email, $name)
                ->getTransport()
                ->sendMessage();
        } catch (LocalizedException $e) {
            $this->logger->error(
                'B2B_QuoteManagement: could not send "' . $template . '" for quote ID ' . $vars['quote_id']
                . ': ' . $e->getMessage()
            );
        }
    }

    /**
     * Texts for the templates, in the language of the customer's store.
     *
     * @return array<string, mixed>
     */
    private function getVars(Quote $quote, Customer $customer, string $status, int $storeId): array
    {
        $this->emulation->startEnvironmentEmulation($storeId, Area::AREA_FRONTEND, true);
        try {
            return [
                'quote_id' => (int) $quote->getId(),
                'quote_number' => $quote->getNumber(),
                'status_label' => $this->status->getCustomerLabel($status),
                'customer_name' => $this->withoutDirectives((string) $customer->getName()),
                'customer_email' => (string) $customer->getEmail(),
                'item_count' => (int) $quote->getData('item_count'),
                'wholesale_total' => $this->formatPrice($quote, $quote->getData('wholesale_total'), $storeId),
                'asked_total' => $this->formatPrice($quote, $quote->getData('asked_total'), $storeId),
                'offered_total' => $this->formatPrice($quote, $quote->getData('offered_total'), $storeId),
                'valid_until' => $this->formatDay((string) $quote->getData('expires_at')),
                'comment' => $this->withoutDirectives($this->getComment((int) $quote->getId(), $status)),
                'items' => $this->getItems($quote, $status, $storeId),
            ];
        } finally {
            $this->emulation->stopEnvironmentEmulation();
        }
    }

    /**
     * Magento can run template code such as {{var ...}} inside a typed text, so the brackets are split.
     */
    private function withoutDirectives(string $text): string
    {
        return (string) preg_replace('/\{(?=\{)/', '{ ', $text);
    }

    private function getComment(int $quoteId, string $status): string
    {
        foreach ($this->quoteResource->getHistory($quoteId) as $entry) {
            if ($entry['status'] === $status) {
                return (string) $entry['comment'];
            }
        }

        return '';
    }

    /**
     * Rows of the product table. Offer prices are left out of the emails about a new request.
     *
     * @return array<int, array<string, string|int>>
     */
    private function getItems(Quote $quote, string $status, int $storeId): array
    {
        $rows = [];
        foreach ($this->quoteResource->getItems((int) $quote->getId()) as $item) {
            $row = [
                'name' => $this->withoutDirectives((string) $item['name']),
                'sku' => $this->withoutDirectives((string) $item['sku']),
                'qty' => (int) $item['qty'],
                'wholesale' => $this->formatPrice($quote, $item['wholesale_price'], $storeId),
                'asked' => $this->formatPrice($quote, $item['asked_price'], $storeId),
            ];
            if ($status !== Status::SUBMITTED) {
                $row['offer'] = $this->formatPrice($quote, $item['offered_price'], $storeId)
                    ?: $this->status->getAnswerLabel(Status::ANSWER_REJECTED);
            }
            $rows[] = $row;
        }

        return $rows;
    }

    private function formatPrice(Quote $quote, ?string $amount, int $storeId): string
    {
        return $amount === null ? '' : $this->priceCurrency->format(
            (float) $amount,
            false,
            PriceCurrencyInterface::DEFAULT_PRECISION,
            $storeId,
            (string) $quote->getData('currency_code')
        );
    }

    /**
     * A plain day has no time zone, so it must not move to the day before or after.
     */
    private function formatDay(string $day): string
    {
        return $day === '' ? '' : $this->timezone->formatDateTime(
            new \DateTime($day, new \DateTimeZone('UTC')),
            \IntlDateFormatter::MEDIUM,
            \IntlDateFormatter::NONE,
            null,
            'UTC'
        );
    }

    private function getStoreId(Quote $quote): int
    {
        return (int) $quote->getData('store_id')
            ?: (int) $this->storeManager->getWebsite($quote->getData('website_id'))->getDefaultStore()->getId();
    }

    private function getSalesEmail(int $storeId): string
    {
        return $this->getConfig(self::XML_PATH_SALES_EMAIL, $storeId)
            ?: $this->getConfig(self::XML_PATH_STORE_SALES_EMAIL, $storeId);
    }

    private function getConfig(string $path, int $storeId): string
    {
        return trim((string) $this->scopeConfig->getValue($path, ScopeInterface::SCOPE_STORE, $storeId));
    }
}
