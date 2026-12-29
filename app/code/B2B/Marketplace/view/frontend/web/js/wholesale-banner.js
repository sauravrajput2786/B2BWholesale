define([
    'Magento_Customer/js/customer-data'
], function (customerData) {
    'use strict';

    /**
     * The home page is in the Full Page Cache, so the promo banner is changed in the browser
     * when a wholesale customer is signed in.
     */
    return function (config) {
        var customer = customerData.get('customer'),
            wrapper = document.querySelector('a[href*="customer/account/create"] .pagebuilder-banner-wrapper'),
            link = wrapper && wrapper.closest('a');

        function setText(selector, text) {
            var node = wrapper.querySelector(selector);

            if (node) {
                node.textContent = text;
            }
        }

        function render(data) {
            if (!data || !data.firstname) {
                return;
            }
            link.href = config.url;
            setText('[data-element="content"] p:first-child strong', config.label);
            setText('[data-element="content"] h2', config.heading);
            setText('[data-element="content"] h2 + p', config.text);
            setText('[data-element="button"]', config.button);
        }

        if (!link) {
            return;
        }
        render(customer());
        customer.subscribe(render);
    };
});
