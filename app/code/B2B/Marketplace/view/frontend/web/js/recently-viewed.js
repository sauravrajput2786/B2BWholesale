define([
    'jquery',
    'B2B_Marketplace/js/recent-storage',
    'mage/cookies'
], function ($, storage) {
    'use strict';

    var MAX_PRODUCTS = 10,
        MIN_PRODUCTS = 2;

    /**
     * The cards were made for another address: "Add to Cart" must come back to this page after a problem.
     */
    function prepareCards(cards) {
        var formKey = $.mage.cookies.get('form_key');

        cards.querySelectorAll('form[data-role="tocart-form"]').forEach(function (form) {
            var returnField = form.querySelector('input[name="uenc"]');

            // Without this value Magento uses the page the customer is on.
            form.setAttribute('action', form.getAttribute('action').replace(/\/uenc\/[^\/]+/, ''));
            if (returnField) {
                returnField.remove();
            }
        });
        cards.querySelectorAll('input[name="form_key"]').forEach(function (input) {
            input.value = formKey || input.value;
        });
        // The same product can also be in the list above.
        cards.querySelectorAll('.product-item-info[id]').forEach(function (card) {
            card.removeAttribute('id');
        });
    }

    function startSlider(element, track) {
        var prev = element.querySelector('[data-role="prev"]'),
            next = element.querySelector('[data-role="next"]');

        function update() {
            var end = track.scrollWidth - track.clientWidth;

            prev.hidden = next.hidden = end <= 4;
            prev.disabled = track.scrollLeft <= 4;
            next.disabled = track.scrollLeft >= end - 4;
        }

        function scroll(direction) {
            var step = track.children[1].offsetLeft - track.children[0].offsetLeft,
                isCalm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            track.scrollBy({
                left: direction * Math.max(1, Math.round(track.clientWidth / step)) * step,
                behavior: isCalm ? 'auto' : 'smooth'
            });
        }

        prev.addEventListener('click', function () {
            scroll(-1);
        });
        next.addEventListener('click', function () {
            scroll(1);
        });
        track.addEventListener('scroll', update, {passive: true});
        window.addEventListener('resize', update);
        update();
    }

    /**
     * Remembers the product being viewed and shows the ones before it. On any problem the row stays hidden.
     */
    return function (config, element) {
        var websiteId = Number(element.dataset.websiteId),
            productId = Number(element.dataset.productId),
            ids = storage.getIds(websiteId).filter(function (id) {
                return id !== productId;
            }).slice(0, MAX_PRODUCTS);

        function show(html) {
            var page = new DOMParser().parseFromString(html, 'text/html'),
                cards = page.querySelector('.b2b-mp'),
                place = element.querySelector('[data-role="cards"]'),
                track;

            if (!cards || cards.querySelectorAll('.product-item').length < MIN_PRODUCTS) {
                return;
            }
            cards = document.importNode(cards, true);
            prepareCards(cards);
            track = cards.querySelector('.product-items');
            place.appendChild(cards);
            element.hidden = false;
            // Magento starts the scripts of the cards.
            $(place).trigger('contentUpdated');
            startSlider(element, track);
        }

        function load() {
            $.ajax({url: element.dataset.url, data: {ids: ids.join(',')}, dataType: 'html'}).done(show);
        }

        if (productId) {
            storage.add(websiteId, productId);
        }
        if (ids.length < MIN_PRODUCTS) {
            return;
        }
        // The page itself comes first.
        if (document.readyState === 'complete') {
            load();
        } else {
            window.addEventListener('load', load);
        }
    };
});
