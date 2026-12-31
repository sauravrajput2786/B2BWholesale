define([], function () {
    'use strict';

    /**
     * Quoted line in the cart: its quantity cannot be typed. The server sets the agreed quantity in any case.
     */
    return function (config, element) {
        var line = element.closest('.cart.item'),
            input = line && line.querySelector('[data-role="cart-item-qty"]');

        if (input) {
            line.classList.add('b2b-cart-line-fixed');
            input.readOnly = true;
        }
    };
});
