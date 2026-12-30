define([
    'jquery',
    'Magento_Customer/js/customer-data',
    'B2B_Marketplace/js/toast',
    'mage/translate',
    'mage/cookies'
], function ($, customerData, toast, $t) {
    'use strict';

    /**
     * "Notify me" on sold-out cards. A second click cancels the alert.
     * Guests are handled by add-to-cart-guard.
     */
    return function (config, element) {
        var customer = customerData.get('customer'),
            alerts = customerData.get('b2b-stock-alerts'),
            saving = {}; // product ID => true while the request runs

        function getProducts() {
            return customer().firstname && alerts().products || [];
        }

        function isWaiting(productId) {
            return getProducts().indexOf(productId) !== -1;
        }

        function render() {
            element.querySelectorAll('[data-role="notify-me"]').forEach(function (button) {
                var productId = Number(button.dataset.productId),
                    waiting = isWaiting(productId);

                button.disabled = !!saving[productId];
                button.classList.toggle('is-waiting', waiting);
                button.title = waiting ? $t('Click to cancel the email') : '';
                button.firstElementChild.textContent = waiting ? '\u2713 ' + $t('We\'ll email you') : $t('Notify me');
            });
        }

        function getError(status) {
            if (status === 401) {
                return $t('Please sign in again.');
            }
            if (status === 409) {
                return $t('This product is available again. Please reload the page.');
            }

            return $t('We could not save this. Please reload the page and try again.');
        }

        function toggle(button) {
            var productId = Number(button.dataset.productId),
                name = button.closest('.product-item').querySelector('.product-item-link').textContent.trim(),
                subscribe = !isWaiting(productId);

            saving[productId] = true;
            render();
            $.ajax({
                url: element.dataset.notifyUrl,
                type: 'POST',
                dataType: 'json',
                data: {
                    'form_key': $.mage.cookies.get('form_key'),
                    product: productId,
                    subscribe: subscribe ? 1 : 0
                }
            }).done(function () {
                var products = getProducts().filter(function (id) {
                    return id !== productId;
                });

                customerData.set('b2b-stock-alerts', $.extend({}, alerts(), {
                    products: subscribe ? products.concat(productId) : products
                }));
                toast.show((subscribe ? $t('We\'ll email you when %1 is back in stock') : $t('Email for %1 cancelled'))
                    .replace('%1', function () {
                        return name;
                    }));
            }).fail(function (xhr) {
                toast.show(getError(xhr.status), true);
            }).always(function () {
                delete saving[productId];
                render();
            });
        }

        element.addEventListener('click', function (event) {
            var button = event.target.closest('[data-role="notify-me"]');

            if (button && customer().firstname) {
                toggle(button);
            }
        });

        customer.subscribe(render);
        alerts.subscribe(render);
        render();

        // Emails are sent in the background, so a "waiting" button may be out of date: ask the server once.
        // Data saved in the browser before this feature existed has no list yet.
        if (customer().firstname && (!alerts().products || element.querySelector('.b2b-mp__notify.is-waiting'))) {
            customerData.reload(['b2b-stock-alerts'], false);
        }
    };
});
