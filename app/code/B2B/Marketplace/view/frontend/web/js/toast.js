define([], function () {
    'use strict';

    var SHOW_MS = 3500,
        NEXT_MS = 1800,
        timer,
        nextTimer;

    /**
     * Short message under the header, shared by the wishlist hearts and "Add to Cart".
     */
    return {
        show: function (text, isError) {
            var toast = document.querySelector('.b2b-toast');

            if (!toast) {
                toast = document.createElement('div');
                toast.className = 'b2b-toast';
                toast.setAttribute('role', 'status');
                document.body.appendChild(toast);
            }
            toast.textContent = text;
            toast.classList.toggle('b2b-toast--error', !!isError);
            toast.classList.add('is-visible');
            window.clearTimeout(timer);
            window.clearTimeout(nextTimer);
            timer = window.setTimeout(function () {
                toast.classList.remove('is-visible');
            }, SHOW_MS);
        },

        /**
         * Shows a second message after the current one has been readable for a moment.
         */
        showNext: function (text) {
            nextTimer = window.setTimeout(this.show.bind(this, text), NEXT_MS);
        },

        hide: function () {
            var toast = document.querySelector('.b2b-toast');

            window.clearTimeout(nextTimer);
            if (toast) {
                toast.classList.remove('is-visible');
            }
        }
    };
});
