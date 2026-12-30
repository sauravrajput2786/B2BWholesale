define([
    'jquery',
    'B2B_Marketplace/js/recent-storage',
    'B2B_Marketplace/js/card-response'
], function ($, storage, readCards) {
    'use strict';

    var MAX_PRODUCTS = 10,
        MIN_PRODUCTS = 2;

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
            var cards = readCards(html, '.b2b-mp'),
                place = element.querySelector('[data-role="cards"]'),
                track;

            if (!cards || cards.querySelectorAll('.product-item').length < MIN_PRODUCTS) {
                return;
            }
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
