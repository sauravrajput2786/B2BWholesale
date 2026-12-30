define(['B2B_Marketplace/js/list-loader'], function (loader) {
    'use strict';

    /**
     * Opens the address of the chosen sorting. The address keeps the active filters.
     */
    return function (config, element) {
        element.addEventListener('change', function () {
            loader.open(element.options[element.selectedIndex].dataset.url);
        });
    };
});
