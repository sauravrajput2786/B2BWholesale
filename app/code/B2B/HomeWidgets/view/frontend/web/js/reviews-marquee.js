define([], function () {
    'use strict';

    var PIXELS_PER_SECOND = 35;

    return function (config, element) {
        var track = element.querySelector('[data-role="track"]'),
            originals = Array.prototype.slice.call(track.children);

        function build() {
            var setWidth,
                needed,
                copy;

            // Remove the clones of an earlier run, so a resize rebuilds cleanly.
            while (track.children.length > originals.length) {
                track.removeChild(track.lastChild);
            }
            track.style.animation = 'none';
            element.classList.remove('b2b-reviews--static');

            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                return;
            }

            // One set = distance from the first card to the first clone of it.
            track.appendChild(originals[0].cloneNode(true));
            setWidth = track.lastChild.offsetLeft - originals[0].offsetLeft;
            track.removeChild(track.lastChild);

            // Few reviews that already fit on the screen stay still instead of repeating.
            element.classList.toggle('b2b-reviews--static', setWidth <= element.clientWidth);
            if (setWidth <= element.clientWidth) {
                return;
            }

            // Enough copies to always fill the screen while one set slides away.
            needed = Math.ceil(element.clientWidth / setWidth) + 1;
            while (needed-- > 0) {
                originals.forEach(function (item) {
                    copy = item.cloneNode(true);
                    copy.setAttribute('aria-hidden', 'true');
                    track.appendChild(copy);
                });
            }

            track.style.setProperty('--b2b-shift', '-' + setWidth + 'px');
            track.style.setProperty('--b2b-duration', Math.round(setWidth / PIXELS_PER_SECOND) + 's');
            track.style.animation = '';
        }

        build();
        window.addEventListener('load', build);
        if (window.ResizeObserver) {
            new window.ResizeObserver(build).observe(element);
        }
    };
});
