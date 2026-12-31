<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\ViewModel\Adminhtml;

use B2B\QuoteManagement\Controller\Adminhtml\Quote\Answer;
use B2B\QuoteManagement\Model\AdminQuotes;
use B2B\QuoteManagement\Model\Quote;
use B2B\QuoteManagement\Model\ResourceModel\Quote as QuoteResource;
use B2B\QuoteManagement\Model\Status;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\InventorySalesApi\Api\GetProductSalableQtyInterface;
use Magento\InventorySalesApi\Model\StockByWebsiteIdResolverInterface;
use Magento\Sales\Model\ResourceModel\Order\CollectionFactory as OrderCollectionFactory;

/**
 * Texts, amounts and form values for the admin quote page.
 */
class QuoteAnswer implements ArgumentInterface
{
    /** @var array<string, mixed>|null */
    private ?array $formValues = null;

    public function __construct(
        private readonly Status $status,
        private readonly AdminQuotes $adminQuotes,
        private readonly QuoteResource $quoteResource,
        private readonly AuthorizationInterface $authorization,
        private readonly DataPersistorInterface $dataPersistor,
        private readonly CustomerRepositoryInterface $customerRepository,
        private readonly GroupRepositoryInterface $groupRepository,
        private readonly OrderCollectionFactory $orderCollectionFactory,
        private readonly PriceCurrencyInterface $priceCurrency,
        private readonly TimezoneInterface $timezone,
        private readonly StockByWebsiteIdResolverInterface $stockByWebsiteIdResolver,
        private readonly GetProductSalableQtyInterface $getProductSalableQty
    ) {
    }

    public function canAnswer(Quote $quote): bool
    {
        return in_array($quote->getStatus(), Status::OPEN, true)
            && $this->authorization->isAllowed(Answer::ADMIN_RESOURCE);
    }

    public function getStatusLabel(Quote $quote): string
    {
        return $this->status->getAdminLabel($quote->getStatusOn($this->adminQuotes->getToday($quote)));
    }

    /**
     * @return array<string, string> Label by answer
     */
    public function getAnswerOptions(): array
    {
        return [
            '' => (string) __('Choose an answer'),
            Status::ANSWER_AGREED => (string) __('Agree'),
            Status::ANSWER_NEW_PRICE => (string) __('Offer another price'),
            Status::ANSWER_REJECTED => (string) __('Reject'),
        ];
    }

    /**
     * Products with the values for the form: what was typed before an error, or else empty.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getItems(Quote $quote): array
    {
        $canAnswer = $this->canAnswer($quote);
        $form = $this->getFormValues($quote);
        $items = [];
        foreach ($this->quoteResource->getItems((int) $quote->getId()) as $item) {
            $id = $item['item_id'];
            $wholesale = (float) $item['wholesale_price'];
            $answer = $canAnswer ? $form['answer'][$id] ?? '' : (string) $item['answer'];
            $price = $canAnswer ? $form['price'][$id] ?? '' : (string) $item['offered_price'];
            $items[] = $item + [
                // One stock request per product; a quote has 100 at most.
                'stock' => $canAnswer ? $this->getStock($item, (int) $quote->getData('website_id')) : '',
                'asked_percent' => $wholesale > 0
                    ? (int) round(($wholesale - (float) $item['asked_price']) / $wholesale * 100)
                    : 0,
                'form_answer' => is_string($answer) ? $answer : '',
                'form_price' => is_string($price) ? $price : '',
                'answer_label' => $this->status->getAnswerLabel((string) $item['answer']),
            ];
        }

        return $items;
    }

    public function getExpiryDate(Quote $quote): string
    {
        return $this->getFormValues($quote)['expires_at'] ?? $this->adminQuotes->getDefaultExpiryDate($quote);
    }

    public function getToday(Quote $quote): string
    {
        return $this->adminQuotes->getToday($quote);
    }

    public function getComment(Quote $quote): string
    {
        return $this->getFormValues($quote)['comment'] ?? '';
    }

    /**
     * @return array<int, array{title: string, comment: string}>
     */
    public function getHistory(Quote $quote): array
    {
        $authors = [
            Status::AUTHOR_CUSTOMER => (string) __('Customer'),
            Status::AUTHOR_ADMIN => (string) __('Admin'),
            Status::AUTHOR_SYSTEM => (string) __('System'),
        ];
        $history = [];
        foreach ($this->quoteResource->getHistory((int) $quote->getId()) as $entry) {
            $date = $this->timezone->formatDateTime(
                (string) $entry['created_at'],
                \IntlDateFormatter::MEDIUM,
                \IntlDateFormatter::SHORT
            );
            $history[] = [
                'title' => implode(', ', [
                    $authors[$entry['author']] ?? (string) $entry['author'],
                    $date,
                    $this->status->getAdminLabel((string) $entry['status']),
                ]),
                'comment' => (string) $entry['comment'],
            ];
        }

        return $history;
    }

    /**
     * @return array<string, string> Value by label
     */
    public function getCustomerDetails(Quote $quote): array
    {
        $customerId = (int) $quote->getData('customer_id');
        try {
            $customer = $this->customerRepository->getById($customerId);
            $group = $this->groupRepository->getById((int) $customer->getGroupId())->getCode();
        } catch (LocalizedException $e) {
            return [];
        }
        $company = $customer->getCustomAttribute('company_name');
        $orders = $this->orderCollectionFactory->create()->addFieldToFilter('customer_id', $customerId);

        return array_filter([
            (string) __('Company') => $company ? (string) $company->getValue() : '',
            (string) __('Name') => $customer->getFirstname() . ' ' . $customer->getLastname(),
            (string) __('Email') => (string) $customer->getEmail(),
            (string) __('Group') => (string) $group,
            (string) __('Orders placed') => (string) $orders->getSize(),
        ], static fn (string $value): bool => $value !== '');
    }

    public function formatPrice(Quote $quote, mixed $amount): string
    {
        return $amount === null ? '–' : $this->priceCurrency->format(
            (float) $amount,
            false,
            PriceCurrencyInterface::DEFAULT_PRECISION,
            null,
            (string) $quote->getData('currency_code')
        );
    }

    /**
     * A plain day has no time zone, so it must not move to the day before or after.
     */
    public function formatDay(string $day): string
    {
        return $day === '' ? '–' : $this->timezone->formatDateTime(
            new \DateTime($day, new \DateTimeZone('UTC')),
            \IntlDateFormatter::MEDIUM,
            \IntlDateFormatter::NONE,
            null,
            'UTC'
        );
    }

    /**
     * @param array<string, string|null> $item
     */
    private function getStock(array $item, int $websiteId): string
    {
        if ($item['product_id'] === null) {
            return (string) __('Deleted');
        }
        try {
            $stockId = (int) $this->stockByWebsiteIdResolver->execute($websiteId)->getStockId();

            return (string) max(0.0, $this->getProductSalableQty->execute((string) $item['sku'], $stockId));
        } catch (LocalizedException $e) {
            // The product has no stock on this website any more.
            return '0';
        }
    }

    /**
     * Read once: the values of a failed try are for one page view only.
     *
     * @return array<string, mixed>
     */
    private function getFormValues(Quote $quote): array
    {
        if ($this->formValues === null) {
            $values = $this->dataPersistor->get(Answer::FORM_KEY);
            $this->dataPersistor->clear(Answer::FORM_KEY);
            $this->formValues = is_array($values) && ($values['quote_id'] ?? 0) === (int) $quote->getId()
                ? $values
                : [];
        }

        return $this->formValues;
    }
}
