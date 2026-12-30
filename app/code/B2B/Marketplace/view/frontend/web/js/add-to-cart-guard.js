define([
    'Magento_Customer/js/customer-data',
    'Magento_Ui/js/modal/confirm',
    'mage/translate'
], function (customerData, confirm, $t) {
    'use strict';

    /**
     * Guests who press "Add to Cart", "Notify me" or the wishlist heart are asked to sign in. Same popup as the Featured Products slider.
     */
    return function (config, element) {
        function askForAccount() {
            confirm({
                title: $t('Account required'),
                content: $t('Please sign in or create an account to start shopping.'),
                actions: {
                    confirm: function () {
                        window.location.href = element.dataset.registerUrl;
                    }
                },
                buttons: [{
                    text: $t('Sign In'),
                    class: 'action-secondary',
                    click: function () {
                        window.location.href = element.dataset.loginUrl;
                    }
                }, {
                    text: $t('Not now'),
                    class: 'action-secondary action-dismiss',
                    click: function (event) {
                        this.closeModal(event);
                    }
                }, {
                    text: $t('Create Account'),
                    class: 'action-primary action-accept',
                    click: function (event) {
                        this.closeModal(event, true);
                    }
                }]
            });
        }

        function stopGuest(event, selector) {
            if (!event.target.closest(selector) || customerData.get('customer')().firstname) {
                return;
            }
            event.preventDefault();
            event.stopPropagation();
            askForAccount();
        }

        // Capture phase: runs before Magento's own handlers.
        element.addEventListener('submit', function (event) {
            stopGuest(event, '[data-role="tocart-form"]');
        }, true);
        element.addEventListener('click', function (event) {
            stopGuest(event, '[data-action="add-to-wishlist"], [data-role="notify-me"]');
        }, true);
    };
});
