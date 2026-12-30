<?php

declare(strict_types=1);

namespace B2B\Marketplace\Model\Layer;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * The simple filters of the Marketplace: in stock, rating, new, on offer and best seller.
 * Each option means "the search field has at least this value".
 */
class FlagList
{
    public const FIELD_CREATED_AT = 'b2b_created_at';
    public const FIELD_RATING = 'b2b_rating';
    public const FIELD_STARS = 'b2b_stars';
    public const FIELD_ON_OFFER = 'b2b_on_offer';
    public const FIELD_BEST_SELLER = 'b2b_best_seller';

    public const INDEX_FIELDS = [
        self::FIELD_CREATED_AT,
        self::FIELD_RATING,
        self::FIELD_STARS,
        self::FIELD_ON_OFFER,
        self::FIELD_BEST_SELLER,
    ];

    public const RATING = 'rating';

    /**
     * Written by Magento_InventoryElasticsearch. In spite of its name, 1 means "can be bought".
     */
    private const FIELD_IN_STOCK = 'is_out_of_stock';

    private const XML_PATH_SHOW_OUT_OF_STOCK = 'cataloginventory/options/show_out_of_stock';
    private const XML_PATH_REQUIRE_APPROVAL = 'customer/b2b_wholesale/require_approval';
    private const XML_PATH_NEW_DAYS = 'catalog/b2b_marketplace/new_days';

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig
    ) {
    }

    /**
     * Keys: request parameter. "sidebar": offered in the filter column.
     * "chip": the option offered as a quick filter chip, if any.
     *
     * @return array<string, array{field: string, name: mixed, options: array, sidebar: bool, chip: array{value: string, label: mixed}|null}>
     */
    public function getFlags(): array
    {
        $flags = [];
        // Without this setting Magento hides sold-out products, so there is nothing to filter.
        if ($this->scopeConfig->isSetFlag(self::XML_PATH_SHOW_OUT_OF_STOCK)) {
            $flags['in_stock'] = $this->flag(self::FIELD_IN_STOCK, __('Availability'), __('In stock'), 1, true);
        }

        $newDays = (int) $this->scopeConfig->getValue(self::XML_PATH_NEW_DAYS, ScopeInterface::SCOPE_WEBSITE);
        if ($newDays > 0) {
            $from = (int) strtotime('today UTC') - $newDays * 86400;
            // Not "new": that is a product attribute code in this shop.
            $flags['new_arrival'] = $this->flag(self::FIELD_CREATED_AT, __('Show'), __('New'), $from);
        }

        // Every product of the Wholesale website has the wholesale discount, so "On offer" would show all of them.
        if (!$this->scopeConfig->isSetFlag(self::XML_PATH_REQUIRE_APPROVAL, ScopeInterface::SCOPE_WEBSITE)) {
            $flags['on_offer'] = $this->flag(self::FIELD_ON_OFFER, __('Show'), __('On offer'), 1);
        }

        $flags['best_seller'] = $this->flag(self::FIELD_BEST_SELLER, __('Show'), __('Best seller'), 1);
        // The filter column has one checkbox per star (Filter\Rating); the chip ticks 4 and 5 stars.
        $flags[self::RATING] = [
            'field' => self::FIELD_RATING,
            'name' => __('Rating'),
            'options' => [
                '4,5' => ['label' => __('Top rated'), 'from' => 80],
            ],
            'sidebar' => true,
            'chip' => ['value' => '4,5', 'label' => __('Top rated')],
        ];

        return $flags;
    }

    /**
     * @param string $field
     * @param mixed $name
     * @param mixed $label
     * @param int $from
     * @param bool $sidebar
     * @return array
     */
    private function flag(string $field, $name, $label, int $from, bool $sidebar = false): array
    {
        return [
            'field' => $field,
            'name' => $name,
            'options' => ['1' => ['label' => $label, 'from' => $from]],
            'sidebar' => $sidebar,
            'chip' => ['value' => '1', 'label' => $label],
        ];
    }
}
