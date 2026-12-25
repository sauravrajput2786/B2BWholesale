<?php

declare(strict_types=1);

namespace B2B\WholesaleCustomer\Setup\Patch\Data;

use Magento\Customer\Model\Customer;
use Magento\Customer\Model\ResourceModel\Attribute as AttributeResource;
use Magento\Customer\Setup\CustomerSetup;
use Magento\Customer\Setup\CustomerSetupFactory;
use Magento\Eav\Model\Entity\Attribute\SetFactory as AttributeSetFactory;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

class AddProfilePhotoAttribute implements DataPatchInterface
{
    private const CODE = 'profile_photo';
    private const MAX_FILE_SIZE = 2097152;

    public function __construct(
        private readonly ModuleDataSetupInterface $moduleDataSetup,
        private readonly CustomerSetupFactory $customerSetupFactory,
        private readonly AttributeSetFactory $attributeSetFactory,
        private readonly AttributeResource $attributeResource,
        private readonly Json $json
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

        if (!$customerSetup->getAttributeId(Customer::ENTITY, self::CODE)) {
            $customerEntity = $customerSetup->getEavConfig()->getEntityType(Customer::ENTITY);
            $attributeSetId = $customerEntity->getDefaultAttributeSetId();
            $attributeGroupId = $this->attributeSetFactory->create()->getDefaultGroupId($attributeSetId);

            $customerSetup->addAttribute(Customer::ENTITY, self::CODE, [
                'type' => 'varchar',
                'label' => 'Profile Photo',
                'input' => 'image',
                'required' => false,
                'visible' => true,
                'user_defined' => true,
                'system' => false,
                'position' => 240,
                'is_used_in_grid' => false,
                'is_visible_in_grid' => false,
                'is_filterable_in_grid' => false,
                'is_searchable_in_grid' => false,
            ]);

            $attribute = $customerSetup->getEavConfig()->getAttribute(Customer::ENTITY, self::CODE);
            $attribute->addData([
                'attribute_set_id' => $attributeSetId,
                'attribute_group_id' => $attributeGroupId,
                'used_in_forms' => ['adminhtml_customer', 'customer_account_edit'],
                'validate_rules' => $this->json->serialize([
                    'max_file_size' => self::MAX_FILE_SIZE,
                    'file_extensions' => 'jpg,jpeg,png',
                ]),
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
