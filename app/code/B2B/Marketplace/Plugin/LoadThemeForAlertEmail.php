<?php

declare(strict_types=1);

namespace B2B\Marketplace\Plugin;

use B2B\WholesalePricing\Model\AlertEmailState;
use Magento\Framework\App\Area;
use Magento\Store\Model\App\Emulation;

/**
 * Magento skips the store and theme setup when the email is for the store that is already current.
 * In the background that is the default store, so its emails had no theme and no product photo.
 */
class LoadThemeForAlertEmail
{
    public function __construct(
        private readonly AlertEmailState $alertEmailState
    ) {
    }

    /**
     * @param Emulation $subject
     * @param int|string $storeId
     * @param string $area
     * @param bool $force
     * @return array|null Null keeps the original arguments
     */
    public function beforeStartEnvironmentEmulation(
        Emulation $subject,
        $storeId,
        $area = Area::AREA_FRONTEND,
        $force = false
    ): ?array {
        return $this->alertEmailState->isActive() ? [$storeId, $area, true] : null;
    }
}
