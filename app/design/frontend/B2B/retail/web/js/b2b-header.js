define([
    'jquery',
    'Magento_Customer/js/customer-data',
    'mage/translate',
    'mage/cookies'
], function ($, customerData, $t) {
    'use strict';

    return function (config, element) {
        var $root = $(element),
            $location = $root.find('.b2b-loc'),
            phone = window.matchMedia('(max-width: 767px)'),
            customer = customerData.get('customer'),
            wishlist = customerData.get('wishlist');

        // On phones the location picker lives in the slide-out menu, under the Home link.
        function placeLocation() {
            if (phone.matches) {
                $('.b2b-mobile-home').after($location);
            } else {
                $root.prepend($location);
            }
        }

        function closeAll(except) {
            $root.find('.b2b-menu').add($location).not(except).removeClass('is-open')
                .find('[data-b2b-toggle]').attr('aria-expanded', 'false');
        }

        function renderAddresses(addresses) {
            var $list = $location.find('[data-b2b-addresses]').empty();

            if (!addresses || !addresses.length) {
                $list.append($('<li class="b2b-loc__empty">').text($t('No saved address yet.')));
                return;
            }
            addresses.forEach(function (address) {
                $list.append(
                    $('<li>').append(
                        $('<button type="button" class="b2b-loc__item">')
                            .toggleClass('is-selected', !!address.selected)
                            .attr('data-id', address.id)
                            .text(address.label)
                    )
                );
            });
        }

        function render(data) {
            var loggedIn = !!(data && data.fullname);

            $root.find('[data-b2b-user]').add('.b2b-mobile-home [data-b2b-user]').add($location).prop('hidden', !loggedIn);
            $root.find('[data-b2b-guest]').prop('hidden', loggedIn);
            if (!loggedIn) {
                return;
            }
            $root.find('[data-b2b-name]').text(data.firstname || data.fullname);
            $location.find('[data-b2b-city]').text(data.b2b_city ? $t('Deliver to') + ' ' + data.b2b_city : $t('Add location'));
            renderAddresses(data.b2b_addresses);
        }

        // Magento sends the count as text: "1 item", "2 items" or nothing.
        function renderWishCount(data) {
            var count = Number.parseInt(data && data.counter, 10) || 0;

            $root.find('[data-b2b-wish-count]').text(count).prop('hidden', !count);
        }

        // Bound on both, because the location picker can sit outside the header.
        $root.add($location).on('click', '[data-b2b-toggle]', function (event) {
            var $menu = $(this).closest('.b2b-menu'),
                open = !$menu.hasClass('is-open');

            event.stopPropagation();
            closeAll($menu);
            $menu.toggleClass('is-open', open);
            $(this).attr('aria-expanded', String(open));
        });

        $location.on('click', '.b2b-loc__item', function () {
            $.ajax({
                url: config.selectUrl,
                type: 'POST',
                dataType: 'json',
                data: {id: $(this).data('id'), form_key: $.mage.cookies.get('form_key')}
            }).done(function () {
                customerData.invalidate(['customer']);
                customerData.reload(['customer'], true);
                closeAll();
            });
        });

        $(document).on('click', function () {
            closeAll();
        }).on('keydown', function (event) {
            if (event.key === 'Escape') {
                closeAll();
            }
        });

        // The browser keeps an old copy of the cart, so a product can sell out unnoticed: ask the server
        // once per page, when the cart dropdown is opened for the first time.
        $('[data-block="minicart"]').one('dropdowndialogopen', function () {
            if ((customerData.get('cart')().items || []).length) {
                customerData.reload(['cart'], false);
            }
        });

        placeLocation();
        phone.addEventListener('change', placeLocation);
        render(customer());
        customer.subscribe(render);
        renderWishCount(wishlist());
        wishlist.subscribe(renderWishCount);
    };
});
