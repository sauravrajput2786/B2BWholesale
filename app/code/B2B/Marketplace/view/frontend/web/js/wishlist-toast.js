define([
    'jquery',
    'Magento_Customer/js/customer-data',
    'B2B_Marketplace/js/toast',
    'mage/translate',
    'mage/cookies'
], function ($, customerData, toast, $t) {
    'use strict';

    /**
     * Signed-in customers: the heart adds or removes the product without leaving the page.
     * Guests are handled by add-to-cart-guard.
     */
    return function (config, element) {
        var customer = customerData.get('customer'),
            wishlist = customerData.get('wishlist'),
            saving = {}, // product ID => true while adding, false while removing
            clickedAgain = {}, // product ID => true when clicked again while adding
            queue = Promise.resolve();

        function getParams(link) {
            return JSON.parse(link.dataset.post);
        }

        function getItems() {
            return customer().firstname && wishlist().b2b_items || {};
        }

        function isAdded(productId) {
            return productId in saving ? saving[productId] : !!getItems()[productId];
        }

        function render() {
            element.querySelectorAll('[data-action="add-to-wishlist"]').forEach(function (link) {
                var added = isAdded(getParams(link).data.product),
                    label = added ? $t('Remove from Wish List') : $t('Add to Wish List');

                link.classList.toggle('is-added', added);
                link.setAttribute('aria-pressed', String(added));
                link.setAttribute('aria-label', label);
                link.title = label;
            });
        }

        function post(url, data) {
            data['form_key'] = $.mage.cookies.get('form_key');

            // "manual": Magento answers a removal with a redirect to this page, which is not needed.
            return window.fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                redirect: 'manual',
                headers: {'X-Requested-With': 'XMLHttpRequest'},
                body: new URLSearchParams(data)
            });
        }

        function save(params, name, add) {
            var productId = params.data.product,
                itemId = getItems()[productId];

            return (add ?
                post(params.action, $.extend({}, params.data)) :
                post(params.action.replace('/index/add', '/index/remove'), {item: itemId})
            ).then(function () {
                return customerData.reload(['wishlist', 'messages'], true);
            }).then(function (sections) {
                // The toast replaces Magento's own message bar.
                customerData.set('messages', {messages: []});
                $.mage.cookies.set('mage-messages', '', {expires: new Date(0)});

                // The new list is the proof: Magento answers the same way on success and failure.
                if (!!(sections.wishlist.b2b_items || {})[productId] !== add) {
                    throw new Error('Wish List was not changed');
                }
                toast.show((add ? $t('%1 was added to your Wish List') : $t('%1 was removed from your Wish List'))
                    .replace('%1', function () {
                        return name;
                    }));
                // Shown after "added", never before it.
                if (clickedAgain[productId]) {
                    toast.showNext($t('This product is already in your Wish List'));
                }
            }).catch(function () {
                toast.show($t('We could not update your Wish List. Please reload the page and try again.'), true);
            }).then(function () {
                delete saving[productId];
                delete clickedAgain[productId];
                render();
            });
        }

        function toggle(link) {
            var params = getParams(link),
                productId = params.data.product,
                name = link.closest('.product-item').querySelector('.product-item-link').textContent.trim(),
                add;

            if (productId in saving) {
                clickedAgain[productId] = saving[productId];

                return;
            }
            toast.hide();
            add = !isAdded(productId);
            saving[productId] = add;
            render();
            // One request at a time, so an older answer never overwrites a newer one.
            queue = queue.then(function () {
                return save(params, name, add);
            });
        }

        // Capture phase: runs before Magento's own handler, which opens the Wish List page.
        element.addEventListener('click', function (event) {
            var link = event.target.closest('[data-action="add-to-wishlist"]');

            if (!link || !customer().firstname) {
                return;
            }
            event.preventDefault();
            event.stopPropagation();
            toggle(link);
        }, true);

        customer.subscribe(render);
        wishlist.subscribe(render);
        render();

        // Data saved in the browser before this feature existed has no full list yet.
        if (customer().firstname && !wishlist().b2b_items) {
            customerData.reload(['wishlist'], false);
        }
    };
});
