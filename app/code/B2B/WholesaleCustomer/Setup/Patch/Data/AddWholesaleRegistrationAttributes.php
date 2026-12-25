<?php

declare(strict_types=1);

namespace B2B\WholesaleCustomer\Setup\Patch\Data;

use B2B\WholesaleCustomer\Model\Config\Source\BusinessType;
use Magento\Customer\Model\Customer;
use Magento\Customer\Model\ResourceModel\Attribute as AttributeResource;
use Magento\Customer\Setup\CustomerSetup;
use Magento\Customer\Setup\CustomerSetupFactory;
use Magento\Eav\Model\Entity\Attribute\SetFactory as AttributeSetFactory;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

class AddWholesaleRegistrationAttributes implements DataPatchInterface
{
    private const ATTRIBUTES = [
        'company_name' => [
            'type' => 'varchar',
            'label' => 'Company Name',
            'input' => 'text',
            'position' => 210,
        ],
        'business_phone' => [
            'type' => 'varchar',
            'label' => 'Business Phone',
            'input' => 'text',
            'position' => 220,
        ],
        'business_type' => [
            'type' => 'varchar',
            'label' => 'Business Type',
            'input' => 'select',
            'source' => BusinessType::class,
            'position' => 230,
        ],
    ];

    public function __construct(
        private readonly ModuleDataSetupInterface $moduleDataSetup,
        private readonly CustomerSetupFactory $customerSetupFactory,
        private readonly AttributeSetFactory $attributeSetFactory,
        private readonly AttributeResource $attributeResource
    ) {
    }

    /**
     * @inheritDoc
     */
    public function apply(): self
    {
        $this->moduleDataSetup->getConnection()->startSetup();

        /** @var CustomerSetup $customerSetup */
        $customerSetup = $this->customerSetupFactory->create(['setup' => $this->moduleDataSetup]);

        $customerEntity = $customerSetup->getEavConfig()->getEntityType(Customer::ENTITY);
        $attributeSetId = $customerEntity->getDefaultAttributeSetId();
        $attributeGroupId = $this->attributeSetFactory->create()->getDefaultGroupId($attributeSetId);

        foreach (self::ATTRIBUTES as $code => $definition) {
            if ($customerSetup->getAttributeId(Customer::ENTITY, $code)) {
                continue;
            }

            $customerSetup->addAttribute(Customer::ENTITY, $code, $definition + [
                'required' => false,
                'visible' => true,
                'user_defined' => true,
                'system' => false,
                'is_used_in_grid' => true,
                'is_visible_in_grid' => true,
                'is_filterable_in_grid' => true,
                'is_searchable_in_grid' => false,
            ]);

            $attribute = $customerSetup->getEavConfig()->getAttribute(Customer::ENTITY, $code);
            $attribute->addData([
                'attribute_set_id' => $attributeSetId,
                'attribute_group_id' => $attributeGroupId,
                'used_in_forms' => ['adminhtml_customer'],
            ]);
            $this->attributeResource->save($attribute);
        }

        $this->moduleDataSetup->getConnection()->endSetup();

        return $this;
    }

    /**
     * @inheritDoc
     */
    public static function getDependencies(): array
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    public function getAliases(): array
    {
        return [];
    }
}
