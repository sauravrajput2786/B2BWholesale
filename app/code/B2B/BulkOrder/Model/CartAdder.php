<?php

declare(strict_types=1);

namespace B2B\BulkOrder\Model;

use Magento\Checkout\Model\Cart;
use Magento\Framework\Exception\LocalizedException;

/**
 * Adds checked rows with Magento's own cart, so prices, messages and shipping rules stay the same.
 */
class CartAdder
{
    public function __construct(
        private readonly Cart $cart
    ) {
    }

    /**
     * The cart is saved only when every row went in: Magento keeps a refused product in the open cart.
     *
     * @param array<int, array<string, mixed>> $rows Rows without errors, from RowChecker
     * @return array<int, string> Error by row key; empty when everything was added
     */
    public function add(array $rows): array
    {
        $errors = [];
        foreach ($rows as $key => $row) {
            try {
                $this->cart->addProduct((int) $row['id'], ['product' => (int) $row['id'], 'qty' => (int) $row['qty']]);
            } catch (LocalizedException $e) {
                $errors[$key] = $e->getMessage();
            }
        }
        if (!$errors && $rows) {
            $this->cart->save();
        }

        return $errors;
    }
}
