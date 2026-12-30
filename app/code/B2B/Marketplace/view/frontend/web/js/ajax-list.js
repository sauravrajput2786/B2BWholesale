define([
    'B2B_Marketplace/js/list-loader'
], function (loader) {
    'use strict';

    var LINKS = '#layered-filter-block a, .b2b-quick a, [data-role="b2b-list"] .pages a',
        isStarted = false;

    /**
     * Address of the page now with another value; always starts at page 1.
     */
    function getUrlWith(name, value) {
        var url = new URL(window.location.href);

        url.searchParams.set(name, value);
        url.searchParams.delete('p');

        return url.href;
    }

    /**
     * Magento writes the search page as "/result/" and as "/result/index/".
     */
    function getPath(address) {
        return address.pathname.replace(/\/(index\/?)?$/, '');
    }

    function onClick(event) {
        var mode = event.target.closest('[data-role="b2b-list"] [data-role="mode-switcher"]'),
            link = event.target.closest(LINKS),
            url;

        // New tab, new window or another mouse button: leave it to the browser.
        if (event.defaultPrevented || event.button || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
            return;
        }
        if (mode) {
            url = getUrlWith('product_list_mode', mode.dataset.value);
        } else if (link && link.origin === window.location.origin && getPath(link) === getPath(window.location)) {
            url = link.href;
        } else {
            return;
        }
        event.preventDefault();
        event.stopPropagation();
        loader.open(url);
    }

    function onChange(event) {
        if (event.target.matches('[data-role="b2b-list"] [data-role="limiter"]')) {
            event.stopPropagation();
            loader.open(getUrlWith('product_list_limit', event.target.value));
        }
    }

    /**
     * Filters, chips, sorting and page numbers without a page reload. Runs again with every new list,
     * but listens only once.
     */
    return function () {
        if (isStarted) {
            return;
        }
        isStarted = true;

        // Capture phase: runs before Magento's own toolbar script, which reloads the page.
        document.addEventListener('click', onClick, true);
        document.addEventListener('change', onChange, true);
        window.addEventListener('popstate', function () {
            // Also fired for "#" links, which show the same products.
            if (window.location.href.split('#')[0] !== loader.getShownUrl()) {
                loader.open(window.location.href, true);
            }
        });
    };
});
