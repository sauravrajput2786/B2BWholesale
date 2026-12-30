define([
    'jquery',
    'B2B_Marketplace/js/card-response',
    'mage/translate',
    'Magento_Ui/js/modal/modal'
], function ($, readCards, $t) {
    'use strict';

    var isLoading = false;

    function open(content, opener) {
        var details = content.querySelector('.product-item-details'),
            description = content.querySelector('.product-item-description'),
            name = content.querySelector('.product-item-link').textContent.trim(),
            popup = $('<div></div>').append(content);

        if (description && !description.textContent.trim()) {
            description.remove();
        }
        details.appendChild(content.querySelector('.b2b-qv__link'));

        popup.modal({
            type: 'popup',
            modalClass: 'b2b-qv-modal',
            buttons: [],
            closed: function () {
                popup.modal('destroy');
                popup.closest('.b2b-qv-modal').remove();
                popup.remove();
                if (opener.isConnected) {
                    opener.focus({preventScroll: true});
                }
            }
        });
        // Not the "title" option: Magento does not escape it.
        popup.closest('.b2b-qv-modal').attr('aria-label', $t('Quick view') + ': ' + name);
        popup.modal('openModal');
        // Magento starts the scripts of the card.
        popup.trigger('contentUpdated');
    }

    /**
     * "Quick view" on a product card. On any problem the normal product page opens.
     */
    return function (config, element) {
        element.addEventListener('click', function (event) {
            var button = event.target.closest('[data-role="quick-view"]'),
                productUrl;

            if (!button || isLoading) {
                return;
            }
            isLoading = true;
            button.classList.add('is-loading');
            productUrl = button.closest('.product-item').querySelector('.product-item-link').href;

            $.ajax({
                url: element.dataset.quickViewUrl,
                data: {id: button.dataset.productId},
                dataType: 'html'
            }).done(function (html) {
                var content = readCards(html, '.b2b-qv');

                if (content && content.querySelector('.product-item')) {
                    open(content, button);
                } else {
                    window.location.assign(productUrl);
                }
            }).fail(function () {
                window.location.assign(productUrl);
            }).always(function () {
                isLoading = false;
                button.classList.remove('is-loading');
            });
        });
    };
});
