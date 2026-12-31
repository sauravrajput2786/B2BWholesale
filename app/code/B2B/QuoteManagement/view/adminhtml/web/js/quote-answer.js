define(['mage/translate'], function ($t) {
    'use strict';

    /**
     * Shows the totals while the admin fills the answer. The server calculates them again.
     */
    return function (config, form) {
        var money = new Intl.NumberFormat(document.documentElement.lang || 'en', {
            style: 'currency',
            currency: form.dataset.currency
        });

        function role(root, name) {
            return root.querySelector('[data-role="' + name + '"]');
        }

        function readPrice(input) {
            var value = input.value.replace(/,/g, '').trim();

            return /^\d+(\.\d+)?$/.test(value) ? Number.parseFloat(value) : 0;
        }

        function getOfferNote(offer, wholesale, isTooHigh) {
            if (isTooHigh) {
                return $t('An offer price is higher than the wholesale price.');
            }

            return offer
                ? $t('%1% less than the wholesale price of these products')
                    .replace('%1', Math.round((wholesale - offer) / wholesale * 100))
                : '';
        }

        function showTotals() {
            var offer = 0,
                wholesale = 0,
                isTooHigh = false;

            form.querySelectorAll('[data-role="item"]').forEach(function (item) {
                var qty = Number.parseInt(item.dataset.qty, 10),
                    price = readPrice(role(item, 'price')),
                    wholesalePrice = Number.parseFloat(item.dataset.wholesale);

                role(item, 'total').textContent = price ? money.format(price * qty) : '\u2013';
                if (price) {
                    offer += price * qty;
                    wholesale += wholesalePrice * qty;
                    isTooHigh = isTooHigh || price > wholesalePrice;
                }
            });
            role(form, 'offer').textContent = offer ? money.format(offer) : '\u2013';
            role(form, 'offer-discount').textContent = getOfferNote(offer, wholesale, isTooHigh);
        }

        /**
         * Only "Offer another price" has a free price field.
         */
        function applyAnswer(item, isChange) {
            var answer = role(item, 'answer').value,
                price = role(item, 'price');

            price.readOnly = answer !== 'new_price';
            price.required = answer === 'new_price';
            if (answer === 'agreed') {
                price.value = item.dataset.asked;
            } else if (answer !== 'new_price') {
                price.value = '';
            } else if (isChange) {
                price.focus();
                price.select();
            }
        }

        form.querySelectorAll('[data-role="item"]').forEach(function (item) {
            applyAnswer(item, false);
            role(item, 'answer').addEventListener('change', function () {
                applyAnswer(item, true);
                showTotals();
            });
            role(item, 'price').addEventListener('input', showTotals);
        });
        showTotals();

        form.addEventListener('submit', function (event) {
            var isRejectAll = event.submitter && event.submitter.dataset.role === 'reject-all';

            if (form.dataset.sent || isRejectAll && !window.confirm($t('Reject all products of this quote?'))) {
                event.preventDefault();

                return;
            }
            form.dataset.sent = '1';
        });
    };
});
