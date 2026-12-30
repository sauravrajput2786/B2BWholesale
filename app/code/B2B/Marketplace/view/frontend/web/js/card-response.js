define([
    'jquery',
    'mage/cookies'
], function ($) {
    'use strict';

    /**
     * Reads product cards that were made for another address and makes them ready for this page.
     *
     * @param {String} html
     * @param {String} selector The part of the answer to use
     * @return {Element|null}
     */
    return function (html, selector) {
        var part = new DOMParser().parseFromString(html, 'text/html').querySelector(selector),
            formKey = $.mage.cookies.get('form_key');

        if (!part) {
            return null;
        }
        part = document.importNode(part, true);
        // "Add to Cart" must come back to this page after a problem.
        part.querySelectorAll('form[data-role="tocart-form"]').forEach(function (form) {
            var returnField = form.querySelector('input[name="uenc"]');

            // Without this value Magento uses the page the customer is on.
            form.setAttribute('action', form.getAttribute('action').replace(/\/uenc\/[^\/]+/, ''));
            if (returnField) {
                returnField.remove();
            }
        });
        part.querySelectorAll('input[name="form_key"]').forEach(function (input) {
            input.value = formKey || input.value;
        });
        // The same product can already be on the page.
        part.querySelectorAll('.product-item-info[id]').forEach(function (card) {
            card.removeAttribute('id');
        });

        return part;
    };
});
