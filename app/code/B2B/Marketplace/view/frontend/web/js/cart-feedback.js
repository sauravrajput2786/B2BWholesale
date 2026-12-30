define([
    'jquery',
    'Magento_Customer/js/customer-data',
    'B2B_Marketplace/js/toast',
    'mage/translate'
], function ($, customerData, toast, $t) {
    'use strict';

    /**
     * After "Add to Cart" on a product card: a short message, and the real cart quantity on the card.
     */
    return function (config, element) {
        var cart = customerData.get('cart'),
            messages = customerData.get('messages'),
            hideSuccess = false;

        function renderQuantities() {
            var quantities = {};

            // The same product can be in the cart more than once, for example with other options.
            (cart().items || []).forEach(function (item) {
                quantities[item['product_id']] = (quantities[item['product_id']] || 0) + Number(item.qty);
            });
            element.querySelectorAll('[data-b2b-in-cart]').forEach(function (label) {
                var qty = quantities[label.dataset.b2bInCart] || 0,
                    isSoldOut = !!label.closest('.b2b-mp__item--out'),
                    text = isSoldOut ? $t('%1 in cart, now out of stock') : '\u2713 ' + $t('%1 in cart');

                label.hidden = !qty;
                label.classList.toggle('b2b-mp__incart--out', isSoldOut);
                label.textContent = qty ? text.replace('%1', qty) : '';
            });
        }

        $(document).on('ajax:addToCart', function (event, data) {
            var form = data.form && data.form[0],
                name;

            // On a problem Magento sends "backUrl" and opens the product page with the reason.
            if (!form || !element.contains(form) || data.response && data.response.backUrl) {
                return;
            }
            name = form.closest('.product-item').querySelector('.product-item-link').textContent.trim();
            hideSuccess = true;
            toast.show($t('%1 was added to your cart').replace('%1', function () {
                return name;
            }));
        });

        // The toast replaces Magento's own "You added..." bar. Notices and errors stay in the bar.
        messages.subscribe(function (data) {
            var list = data && data.messages || [];

            if (!hideSuccess || !list.length) {
                return;
            }
            hideSuccess = false;
            customerData.set('messages', {
                messages: list.filter(function (message) {
                    return message.type !== 'success';
                })
            });
        });

        cart.subscribe(renderQuantities);
        renderQuantities();
    };
});
