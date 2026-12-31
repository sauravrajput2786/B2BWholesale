define([], function () {
    'use strict';

    var KEY = 'b2b-quote-draft';

    /**
     * The unsent quote of this browser tab: {rows: [{id, term, qty, price}], note: ''}.
     */
    return {
        read: function () {
            var draft;

            try {
                draft = JSON.parse(window.sessionStorage.getItem(KEY));
            } catch (e) {
                draft = null;
            }

            return {
                rows: draft && Array.isArray(draft.rows) ? draft.rows : [],
                note: draft && typeof draft.note === 'string' ? draft.note : ''
            };
        },

        write: function (draft) {
            try {
                window.sessionStorage.setItem(KEY, JSON.stringify(draft));
            } catch (e) {
                // Without storage the page works, only a reload empties it.
            }
        },

        clear: function () {
            try {
                window.sessionStorage.removeItem(KEY);
            } catch (e) {
                // Without storage nothing was saved.
            }
        }
    };
});
