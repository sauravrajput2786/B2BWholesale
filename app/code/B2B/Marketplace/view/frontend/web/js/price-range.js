define(['B2B_Marketplace/js/list-loader'], function (loader) {
    'use strict';

    /**
     * Opens the page with the chosen price range. The address keeps the other filters and the sorting.
     */
    return function (config, form) {
        function read(name) {
            var value = Number.parseFloat(form.elements[name].value);

            return value > 0 ? value : 0;
        }

        form.addEventListener('submit', function (event) {
            var url = new URL(config.url),
                min = read('min'),
                max = read('max'),
                swap;

            event.preventDefault();
            if (max && min > max) {
                swap = min;
                min = max;
                max = swap;
            }
            if (min || max) {
                url.searchParams.set('price', (min || '') + '-' + (max ? (max + config.maxStep).toFixed(2) : ''));
            }
            loader.open(url.toString());
        });
    };
});
