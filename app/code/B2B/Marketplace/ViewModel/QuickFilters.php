<?php

declare(strict_types=1);

namespace B2B\Marketplace\ViewModel;

use B2B\Marketplace\Model\Layer\FlagChecker;
use B2B\Marketplace\Model\Layer\FlagList;
use Magento\Catalog\Model\Product\ProductList\Toolbar;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * Quick filter chips above the products. A second click on an active chip removes it.
 */
class QuickFilters implements ArgumentInterface
{
    public function __construct(
        private readonly FlagList $flagList,
        private readonly FlagChecker $flagChecker,
        private readonly RequestInterface $request,
        private readonly UrlInterface $urlBuilder
    ) {
    }

    /**
     * @return array<int, array{label: mixed, url: string, active: bool}>
     */
    public function getChips(): array
    {
        $chips = [];
        foreach ($this->flagList->getFlags() as $code => $flag) {
            if (!$flag['chip']) {
                continue;
            }
            $value = $flag['chip']['value'];
            $isActive = $this->request->getParam($code) === $value;
            // A chip must not lead to an empty page.
            if (!$isActive && !$this->flagChecker->hasProducts($flag['field'], $flag['options'][$value]['from'])) {
                continue;
            }
            $chips[] = [
                'label' => $flag['chip']['label'],
                'active' => $isActive,
                'url' => $this->urlBuilder->getUrl('*/*/*', [
                    '_current' => true,
                    '_use_rewrite' => true,
                    '_query' => [$code => $isActive ? null : $value, Toolbar::PAGE_PARM_NAME => null],
                ]),
            ];
        }

        return $chips;
    }
}
