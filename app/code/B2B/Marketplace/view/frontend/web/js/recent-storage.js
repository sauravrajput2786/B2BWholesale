define([], function () {
    'use strict';

    // One more than the row shows, because the product being viewed is left out.
    var MAX_ITEMS = 11,
        MAX_AGE = 30 * 24 * 60 * 60 * 1000; // 30 days

    function getKey(websiteId) {
        return 'b2b-recently-viewed-' + websiteId;
    }

    /**
     * Items like {id: 2045, at: 1767090000000}, newest first
     */
    function read(websiteId) {
        var items;

        try {
            items = JSON.parse(window.localStorage.getItem(getKey(websiteId)));
        } catch (e) {
            items = null; // storage is blocked or the text is damaged
        }

        return (Array.isArray(items) ? items : []).filter(function (item) {
            return item && Number.isInteger(item.id) && item.id > 0 && Date.now() - item.at < MAX_AGE;
        });
    }

    return {
        getIds: function (websiteId) {
            return read(websiteId).map(function (item) {
                return item.id;
            });
        },

        add: function (websiteId, productId) {
            var items = read(websiteId).filter(function (item) {
                return item.id !== productId;
            });

            items.unshift({id: productId, at: Date.now()});
            try {
                window.localStorage.setItem(getKey(websiteId), JSON.stringify(items.slice(0, MAX_ITEMS)));
            } catch (e) {
                // Storage is blocked or full: the shop works without the row.
            }
        },

        clear: function (websiteId) {
            try {
                window.localStorage.removeItem(getKey(websiteId));
            } catch (e) {
                // Storage is blocked: nothing was saved.
            }
        }
    };
});
