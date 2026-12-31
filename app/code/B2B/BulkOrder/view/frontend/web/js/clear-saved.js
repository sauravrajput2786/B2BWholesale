define([], function () {
    'use strict';

    /**
     * Forgets the bulk order rows and the typed list of this browser tab (keys of bulk-order.js).
     */
    return function () {
        try {
            window.sessionStorage.removeItem('b2b-bulk-rows');
            window.sessionStorage.removeItem('b2b-bulk-list');
        } catch (e) {
            // Without storage nothing was saved.
        }
    };
});
