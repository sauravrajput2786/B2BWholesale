define([
    'jquery',
    'mage/cookies'
], function ($) {
    'use strict';

    // The parts of the page that depend on the filters, the sorting and the page number.
    var REGIONS = ['[data-role="b2b-list"]', '#layered-filter-block', '.b2b-quick'],
        LIST = REGIONS[0],
        PANEL = REGIONS[1],
        request = null,
        shownUrl = withoutHash(window.location.href);

    function withoutHash(url) {
        return url.split('#')[0];
    }

    function setLoading(isLoading) {
        var list = document.querySelector(LIST);

        if (list) {
            list.classList.toggle('is-loading', isLoading);
            list.setAttribute('aria-busy', String(isLoading));
        }
    }

    /**
     * Pairs of old and new page parts, or null when the new page is built in another way.
     */
    function getPairs(page) {
        var pairs = REGIONS.map(function (selector) {
            return [document.querySelector(selector), page.querySelector(selector)];
        });

        if (!pairs[0][0] || pairs.some(function (pair) {
            return Boolean(pair[0]) !== Boolean(pair[1]);
        })) {
            return null;
        }

        return pairs.filter(function (pair) {
            return pair[0];
        });
    }

    function show(page, pairs) {
        var panel = document.querySelector(PANEL),
            panelScroll = panel ? panel.scrollTop : 0,
            formKey = $.mage.cookies.get('form_key');

        pairs.forEach(function (pair) {
            var fresh = document.importNode(pair[1], true);

            // The page can come from the page cache, with the form key of another visitor.
            fresh.querySelectorAll('input[name="form_key"]').forEach(function (input) {
                input.value = formKey || input.value;
            });
            $(pair[0]).replaceWith(fresh);
        });
        document.title = page.title;
        // Phones: the "Shop By" panel closes, as after a normal page load.
        document.body.classList.remove('filter-active');
        // Magento starts the scripts of the new parts.
        $(document.querySelector(LIST)).trigger('contentUpdated');
        panel = document.querySelector(PANEL);
        if (panel) {
            panel.scrollTop = panelScroll;
        }
    }

    function goToList() {
        var list = document.querySelector(LIST),
            isCalm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        // The clicked link is gone, so keyboard users continue at the products.
        list.focus({preventScroll: true});
        if (list.getBoundingClientRect().top < 0) {
            list.scrollIntoView({behavior: isCalm ? 'auto' : 'smooth', block: 'start'});
        }
    }

    return {
        /**
         * Shows another filter, sorting or page of this product list without a page reload.
         * On any problem the browser opens the address in the normal way.
         *
         * @param {String} address
         * @param {Boolean} [isHistory] Back or Forward button: the address and the scroll position are already right
         */
        open: function (address, isHistory) {
            var url = withoutHash(new URL(address, window.location.href).href),
                current;

            if (!document.querySelector(LIST) || !window.fetch || !window.AbortController) {
                window.location.assign(url);

                return;
            }
            // Only the last click counts.
            if (request) {
                request.abort();
            }
            current = request = new AbortController();
            setLoading(true);

            window.fetch(url, {credentials: 'same-origin', signal: current.signal}).then(function (response) {
                if (!response.ok || response.redirected) {
                    throw new Error('Unexpected answer');
                }

                return response.text();
            }).then(function (html) {
                var page = new DOMParser().parseFromString(html, 'text/html'),
                    pairs = getPairs(page);

                if (current !== request) {
                    return;
                }
                if (!pairs) {
                    throw new Error('Other page layout');
                }
                if (!isHistory) {
                    window.history.pushState({}, '', url);
                }
                shownUrl = url;
                request = null;
                show(page, pairs);
                if (!isHistory) {
                    goToList();
                }
            }).catch(function () {
                // A newer click has taken over.
                if (current !== request && request) {
                    return;
                }
                if (isHistory) {
                    window.location.reload();
                } else {
                    window.location.assign(url);
                }
            });
        },

        /**
         * Address of the products on the page now
         */
        getShownUrl: function () {
            return shownUrl;
        }
    };
});
