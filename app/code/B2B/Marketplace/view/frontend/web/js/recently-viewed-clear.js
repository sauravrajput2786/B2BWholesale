define([
    'B2B_Marketplace/js/recent-storage'
], function (storage) {
    'use strict';

    return function (config) {
        storage.clear(config.websiteId);
    };
});
