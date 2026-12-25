define([
    'jquery',
    'Magento_Customer/js/customer-data',
    'Magento_Ui/js/modal/confirm',
    'mage/translate',
    'mage/cookies'
], function ($, customerData, confirm, $t) {
    'use strict';

    return function (config, element) {
        var track = element.querySelector('[data-role="track"]'),
            prev = element.querySelector('[data-role="prev"]'),
            next = element.querySelector('[data-role="next"]'),
            timer;

        var originals = Array.prototype.slice.call(track.children),
            setWidth = 0,
            looping = false,
            interacted = false,
            settleTimer;

        function cardStep() {
            return originals.length > 1 ? originals[1].offsetLeft - originals[0].offsetLeft : track.clientWidth;
        }

        function visibleCount() {
            return Math.max(1, Math.round(track.clientWidth / cardStep()));
        }

        function measure() {
            var first = track.children[originals.length];

            setWidth = first.offsetLeft - track.children[0].offsetLeft;
        }

        function buildLoop() {
            var before = document.createDocumentFragment(),
                after = document.createDocumentFragment();

            if (originals.length <= visibleCount()) {
                return;
            }
            originals.forEach(function (item) {
                var copyBefore = item.cloneNode(true),
                    copyAfter = item.cloneNode(true);

                copyBefore.setAttribute('aria-hidden', 'true');
                copyAfter.setAttribute('aria-hidden', 'true');
                before.appendChild(copyBefore);
                after.appendChild(copyAfter);
            });
            track.insertBefore(before, track.firstChild);
            track.appendChild(after);
            looping = true;
            measure();
            track.style.scrollSnapType = 'none';
            track.scrollLeft = setWidth;
        }

        // Once scrolling stops inside a copy, jump (without animation) to the same card in the middle set.
        function settle() {
            if (!looping) {
                return;
            }
            if (track.scrollLeft >= setWidth * 2) {
                track.scrollLeft -= setWidth;
            } else if (track.scrollLeft < setWidth) {
                track.scrollLeft += setWidth;
            }
        }

        function scroll(direction) {
            var pageSize = visibleCount();

            if (!looping) {
                var atEnd = track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;

                if (direction > 0 && atEnd) {
                    track.scrollTo({left: 0, behavior: 'smooth'});

                    return;
                }
            }
            track.scrollBy({left: direction * pageSize * cardStep(), behavior: 'smooth'});
        }

        track.addEventListener('scroll', function () {
            window.clearTimeout(settleTimer);
            settleTimer = window.setTimeout(settle, 150);
        });
        // Card widths are a % of the track, so re-measure whenever the track width changes and keep the position.
        function realign() {
            var ratio = setWidth ? track.scrollLeft / setWidth : 1;

            measure();
            track.scrollLeft = (interacted ? ratio : 1) * setWidth;
        }

        window.addEventListener('load', function () {
            if (looping) {
                realign();
            }
        });
        if (window.ResizeObserver) {
            new window.ResizeObserver(function () {
                if (looping) {
                    realign();
                }
            }).observe(track);
        }
        buildLoop();

        function start() {
            window.clearInterval(timer);
            timer = window.setInterval(function () {
                interacted = true;
                scroll(1);
            }, 10000);
        }

        function stop() {
            window.clearInterval(timer);
        }

        function isLoggedIn() {
            return !!customerData.get('customer')().firstname;
        }

        function submitAdd(url) {
            $('<form method="post"></form>')
                .attr('action', url)
                .append($('<input type="hidden" name="form_key">').val($.mage.cookies.get('form_key')))
                .appendTo('body')
                .trigger('submit');
        }

        function askForAccount() {
            confirm({
                title: $t('Account required'),
                content: $t('Please sign in or create an account to start shopping.'),
                actions: {
                    confirm: function () {
                        window.location.href = element.dataset.registerUrl;
                    }
                },
                buttons: [{
                    text: $t('Sign In'),
                    class: 'action-secondary',
                    click: function () {
                        window.location.href = element.dataset.loginUrl;
                    }
                }, {
                    text: $t('Not now'),
                    class: 'action-secondary action-dismiss',
                    click: function (event) {
                        this.closeModal(event);
                    }
                }, {
                    text: $t('Create Account'),
                    class: 'action-primary action-accept',
                    click: function (event) {
                        this.closeModal(event, true);
                    }
                }]
            });
        }

        $(element).on('click', '[data-role="add-to-cart"]', function () {
            if (!isLoggedIn()) {
                askForAccount();

                return;
            }
            submitAdd(this.dataset.url);
        });

        prev.addEventListener('click', function () {
            interacted = true;
            stop();
            scroll(-1);
        });
        next.addEventListener('click', function () {
            interacted = true;
            stop();
            scroll(1);
        });
        element.addEventListener('mouseenter', stop);
        element.addEventListener('mouseleave', start);
        start();
    };
});
