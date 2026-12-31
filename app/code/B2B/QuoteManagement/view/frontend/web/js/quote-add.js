define(['B2B_QuoteManagement/js/quote-storage'], function (storage) {
    'use strict';

    /**
     * "Request Quote" link: puts the products in the unsent quote, then the link opens the page.
     */
    return function (config, element) {
        element.addEventListener('click', function () {
            var input = config.qtyInput && document.querySelector(config.qtyInput),
                draft = storage.read();

            config.items.forEach(function (item) {
                var qty = input ? Number.parseInt(input.value, 10) || 0 : item.qty,
                    same = draft.rows.find(function (row) {
                        return row.id === item.id;
                    });

                if (!same) {
                    same = {id: item.id, term: '', price: ''};
                    draft.rows.push(same);
                }
                same.qty = Math.max(qty, config.minQty);
            });
            storage.write(draft);
        });
    };
});
