define([], function () {
    'use strict';

    /**
     * Opens the address of the chosen sorting. The address keeps the active filters.
     */
    return function (config, element) {
        element.addEventListener('change', function () {
            window.location.assign(element.options[element.selectedIndex].dataset.url);
        });
    };
});
