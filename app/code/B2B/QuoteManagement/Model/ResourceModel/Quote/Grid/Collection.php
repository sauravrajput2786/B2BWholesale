<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Model\ResourceModel\Quote\Grid;

use Magento\Customer\Model\Customer;
use Magento\Eav\Model\Config as EavConfig;
use Magento\Framework\Data\Collection\Db\FetchStrategyInterface;
use Magento\Framework\Data\Collection\EntityFactoryInterface;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\View\Element\UiComponent\DataProvider\SearchResult;
use Psr\Log\LoggerInterface;

/**
 * Quotes with customer and company, for the admin list.
 */
class Collection extends SearchResult
{
    private const NUMBER = "CONCAT('Q-', LPAD(main_table.quote_id, 6, '0'))";
    private const CUSTOMER = "CONCAT(customer.firstname, ' ', customer.lastname)";
    private const DISCOUNT = "CONCAT(ROUND((main_table.wholesale_total - main_table.asked_total)"
        . " / NULLIF(main_table.wholesale_total, 0) * 100), '%')";

    private EavConfig $eavConfig;

    public function __construct(
        EntityFactoryInterface $entityFactory,
        LoggerInterface $logger,
        FetchStrategyInterface $fetchStrategy,
        ManagerInterface $eventManager,
        EavConfig $eavConfig,
        string $mainTable,
        ?string $resourceModel = null,
        ?string $identifierName = null,
        ?string $connectionName = null
    ) {
        // The parent constructor already builds the query.
        $this->eavConfig = $eavConfig;
        parent::__construct(
            $entityFactory,
            $logger,
            $fetchStrategy,
            $eventManager,
            $mainTable,
            $resourceModel,
            $identifierName,
            $connectionName
        );
    }

    /**
     * One text in number, customer name, email or company.
     */
    public function addSearch(string $text): void
    {
        $condition = ['like' => '%' . addcslashes($text, '%_\\') . '%'];
        $fields = ['number', 'customer_name', 'customer_email', 'company'];
        $this->addFieldToFilter($fields, array_fill(0, count($fields), $condition));
    }

    protected function _initSelect()
    {
        parent::_initSelect();

        $companyId = (int) $this->eavConfig->getAttribute(Customer::ENTITY, 'company_name')->getAttributeId();
        $this->getSelect()
            ->columns([
                'number' => new \Zend_Db_Expr(self::NUMBER),
                // Not "created_at": Magento_Sales filters that name without the table, and customers have it too.
                'sent_at' => 'main_table.created_at',
                'asked_discount' => new \Zend_Db_Expr(self::DISCOUNT),
            ])
            ->join(
                ['customer' => $this->getTable('customer_entity')],
                'customer.entity_id = main_table.customer_id',
                ['customer_name' => new \Zend_Db_Expr(self::CUSTOMER), 'customer_email' => 'email']
            )
            ->joinLeft(
                ['company' => $this->getTable('customer_entity_varchar')],
                'company.entity_id = main_table.customer_id AND company.attribute_id = ' . $companyId,
                ['company' => 'value']
            );

        // Columns that the joined tables have too, and columns that only exist in this query.
        foreach (['quote_id', 'website_id', 'store_id', 'updated_at'] as $field) {
            $this->addFilterToMap($field, 'main_table.' . $field);
        }
        $this->addFilterToMap('sent_at', 'main_table.created_at');
        $this->addFilterToMap('number', new \Zend_Db_Expr(self::NUMBER));
        $this->addFilterToMap('customer_name', new \Zend_Db_Expr(self::CUSTOMER));
        $this->addFilterToMap('customer_email', 'customer.email');
        $this->addFilterToMap('company', 'company.value');

        return $this;
    }
}
