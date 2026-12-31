define([
    'jquery',
    'mage/translate',
    'Magento_Ui/js/modal/modal'
], function ($, $t) {
    'use strict';

    // Read by bulk-order.js.
    var LIST_KEY = 'b2b-bulk-list';

    /**
     * "Bulk Search" on All Products: keeps the typed list in this browser tab and opens the bulk order page.
     * A guest signs in there first; the list waits.
     */
    return function (config, element) {
        var form = $(element).find('[data-role="form"]'),
            list = form.find('[data-role="list"]');

        form.modal({
            type: 'popup',
            title: $t('Bulk Search'),
            modalClass: 'b2b-bulk-modal',
            buttons: [],
            opened: function () {
                list.trigger('focus');
            }
        });
        form.prop('hidden', false);

        $(element).on('click', '[data-role="open"]', function () {
            form.modal('openModal');
        });

        form.on('submit', function (event) {
            event.preventDefault();
            if (!list.val().trim()) {
                list.trigger('focus');

                return;
            }
            window.sessionStorage.setItem(LIST_KEY, list.val());
            window.location.assign(element.dataset.pageUrl);
        });
    };
});
