define([
    'jquery',
    'B2B_Marketplace/js/toast',
    'mage/translate',
    'mage/cookies'
], function ($, toast, $t) {
    'use strict';

    var LIST_KEY = 'b2b-bulk-list', // written by bulk-search.js
        ROWS_KEY = 'b2b-bulk-rows', // both are removed by clear-saved.js after sign out
        SUGGEST_DELAY_MS = 250,
        MIN_TERM_LENGTH = 2;

    /**
     * New element. Texts are set as text, never as HTML.
     */
    function create(tag, className, text) {
        var node = document.createElement(tag);

        if (className) {
            node.className = className;
        }
        if (text !== undefined) {
            node.textContent = text;
        }

        return node;
    }

    function createButton(className, text, onClick) {
        var button = create('button', className, text);

        button.type = 'button';
        button.addEventListener('click', onClick);

        return button;
    }

    function readStorage(key) {
        try {
            return window.sessionStorage.getItem(key) || '';
        } catch (e) {
            return '';
        }
    }

    function writeStorage(key, value) {
        try {
            window.sessionStorage.setItem(key, value);
        } catch (e) {
            // Without storage the page works, only a reload empties the table.
        }
    }

    /**
     * The bulk order page. The server decides about products, prices and stock; this script only shows its answer.
     */
    return function (config, element) {
        var rows = [],
            lastRequest = 0,
            isAdding = false,
            pendingText = '', // lists the server has not answered yet
            suggestTimer,
            suggestRequest = 0;

        function role(name) {
            return element.querySelector('[data-role="' + name + '"]');
        }

        function setStatus(text, isError) {
            role('status').textContent = text || '';
            role('status').classList.toggle('b2b-bulk__status--error', !!isError);
        }

        // Only what the server needs to check a row again.
        function getInput() {
            return JSON.stringify(rows.map(function (row) {
                return {id: row.id, term: row.term, qty: row.qty};
            }));
        }

        function handleFailure(xhr) {
            // Signed out in the meantime. The rows are saved in this tab and come back after sign in.
            if (xhr.status === 401) {
                window.location.assign(config.loginUrl);

                return;
            }
            setStatus($t('Something went wrong. Please try again.'), true);
        }

        function post(url, data) {
            data['form_key'] = $.mage.cookies.get('form_key');

            return $.ajax({url: url, type: 'POST', dataType: 'json', data: data});
        }

        function changeQty(row, value) {
            row.qty = /^\d+$/.test(value.trim()) ? Number.parseInt(value, 10) : 0;
            check();
        }

        /**
         * A name that is not one product yet can be changed in the row: fix a typo, or add words to narrow it.
         */
        function createTermInput(row, index) {
            var input = create('input', 'input-text b2b-bulk__term');

            input.type = 'text';
            input.maxLength = 255;
            input.value = row.term;
            input.dataset.focus = 'term-' + index;
            input.setAttribute('aria-label', $t('Product name'));
            input.addEventListener('change', function () {
                if (input.value.trim()) {
                    row.term = input.value.trim();
                    check();
                }
            });

            return input;
        }

        function createPick(row, candidate) {
            var button = createButton('action secondary', candidate.name, function () {
                row.id = candidate.id;
                check();
            });

            button.appendChild(create('small', '', [candidate.sku, candidate.price].filter(Boolean).join(' \u00b7 ')));

            return button;
        }

        function createProductCell(row, index) {
            var cell = create('th', 'b2b-bulk__product'),
                name = row.id
                    ? create(row.url ? 'a' : 'span', 'b2b-bulk__name', row.name)
                    : createTermInput(row, index),
                picks;

            cell.scope = 'row';
            if (row.url) {
                name.href = row.url;
            }
            cell.appendChild(name);
            if (row.sku) {
                cell.appendChild(create('span', 'b2b-bulk__sku', row.sku));
            }
            cell.appendChild(create('span', 'b2b-bulk__message', row.message));

            if (row.candidates.length) {
                picks = create('span', 'b2b-bulk__picks');
                row.candidates.forEach(function (candidate) {
                    picks.appendChild(createPick(row, candidate));
                });
                cell.appendChild(picks);
            }

            return cell;
        }

        function createQtyCell(row, index) {
            var cell = create('td', 'b2b-bulk__qty'),
                input = create('input', 'input-text');

            input.type = 'text';
            input.inputMode = 'numeric';
            input.value = row.qty;
            input.dataset.focus = 'qty-' + index;
            input.setAttribute('aria-label', $t('Quantity') + ': ' + row.name);
            input.addEventListener('change', function () {
                changeQty(row, input.value);
            });
            cell.appendChild(input);

            return cell;
        }

        function createRow(row, index) {
            var line = create('tr', 'b2b-bulk__row b2b-bulk__row--' + row.status),
                removeCell = create('td', 'b2b-bulk__remove'),
                remove = createButton('', '\u2715', function () {
                    rows.splice(rows.indexOf(row), 1);
                    check();
                });

            remove.dataset.focus = 'remove-' + index;
            remove.setAttribute('aria-label', $t('Remove') + ': ' + row.name);
            removeCell.appendChild(remove);

            line.appendChild(createProductCell(row, index));
            line.appendChild(createQtyCell(row, index));
            line.appendChild(create('td', 'b2b-bulk__price', row.price || '\u2013'));
            line.appendChild(create('td', 'b2b-bulk__sum', row.total || '\u2013'));
            line.appendChild(create('td', 'b2b-bulk__stock', row.stock || '\u2013'));
            line.appendChild(removeCell);

            return line;
        }

        function renderSummary(summary) {
            role('ready').textContent = summary.ready;
            role('pieces').textContent = summary.pieces;
            role('errors').textContent = summary.errors;
            role('problems').hidden = !summary.errors;
            role('total').textContent = summary.total;
            role('add').disabled = !summary.ready;
            role('add-label').textContent = summary.ready === 1
                ? $t('Add 1 product to cart')
                : summary.ready ? $t('Add %1 products to cart').replace('%1', summary.ready) : $t('Add to cart');
        }

        function render(answer) {
            var focused = element.contains(document.activeElement) && document.activeElement.dataset.focus,
                body = role('rows'),
                target;

            rows = answer.rows;
            writeStorage(ROWS_KEY, rows.length ? getInput() : '');

            body.textContent = '';
            rows.forEach(function (row, index) {
                body.appendChild(createRow(row, index));
            });
            role('table').hidden = !rows.length;
            role('empty').hidden = !!rows.length;
            renderSummary(answer.summary);

            // The table is new, so put the keyboard back where it was.
            target = focused && body.querySelector('[data-focus="' + focused + '"]');
            if (target) {
                target.focus();
            }
        }

        /**
         * Sends the table, and a list if there is one. Only the answer to the newest request is shown.
         */
        function check(text) {
            var request = ++lastRequest;

            if (text) {
                pendingText += text + '\n';
            }
            element.classList.add('is-loading');

            return post(config.checkUrl, {rows: getInput(), text: pendingText}).done(function (answer) {
                if (request === lastRequest) {
                    pendingText = '';
                    render(answer);
                    setStatus(answer.message, true);
                }
            }).fail(function (xhr) {
                if (request === lastRequest) {
                    handleFailure(xhr);
                }
            }).always(function () {
                if (request === lastRequest) {
                    element.classList.remove('is-loading');
                }
            });
        }

        function addRow(product, qty) {
            if (rows.length >= config.maxRows) {
                setStatus($t('Only %1 rows fit at once.').replace('%1', config.maxRows), true);

                return;
            }
            // The server joins two rows of the same product.
            rows.push({id: product.id, term: '', qty: qty});
            check();
        }

        function addToCart() {
            var request;

            if (isAdding) {
                return;
            }
            isAdding = true;
            // Answers of older checks would bring the added rows back.
            request = ++lastRequest;
            element.classList.add('is-loading', 'is-adding');

            post(config.addUrl, {rows: getInput()}).done(function (answer) {
                render(answer);
                if (answer.added) {
                    setStatus('');
                    toast.show(answer.added === 1
                        ? $t('1 product was added to your cart')
                        : $t('%1 products were added to your cart').replace('%1', answer.added));
                } else {
                    setStatus($t('Nothing was added. Please fix the red rows and try again.'), true);
                }
            }).fail(handleFailure).always(function () {
                isAdding = false;
                element.classList.remove('is-adding');
                if (request === lastRequest) {
                    element.classList.remove('is-loading');
                }
                if (pendingText) {
                    check();
                }
            });
        }

        function closeSuggestions() {
            window.clearTimeout(suggestTimer);
            suggestRequest++;
            role('suggestions').hidden = true;
            role('suggestions').textContent = '';
        }

        function choose(product) {
            closeSuggestions();
            role('term').value = '';
            role('term').focus();
            addRow(product, config.minQty);
        }

        function showSuggestions(products) {
            var list = role('suggestions');

            list.textContent = '';
            products.forEach(function (product) {
                var item = create('li'),
                    button = createButton('', undefined, function () {
                        choose(product);
                    }),
                    label = create('span', '', product.name + ' ');

                label.appendChild(create('small', '', product.sku));
                button.appendChild(label);
                button.appendChild(create('strong', '', product.price));
                item.appendChild(button);
                list.appendChild(item);
            });
            if (!products.length) {
                list.appendChild(create('li', 'b2b-bulk__none', $t('No product found.')));
            }
            list.hidden = false;
        }

        function suggest() {
            var term = role('term').value.trim(),
                request;

            closeSuggestions();
            if (term.length < MIN_TERM_LENGTH) {
                return;
            }
            request = suggestRequest;
            suggestTimer = window.setTimeout(function () {
                $.ajax({url: config.suggestUrl, data: {q: term}, dataType: 'json'}).done(function (answer) {
                    if (request === suggestRequest) {
                        showSuggestions(answer.products);
                    }
                }).fail(handleFailure);
            }, SUGGEST_DELAY_MS);
        }

        function loadHistory() {
            $.ajax({url: config.historyUrl, dataType: 'json'}).done(function (answer) {
                answer.products.forEach(function (product) {
                    var item = create('li'),
                        button = createButton('action secondary', $t('Add %1').replace('%1', product.qty), function () {
                            addRow(product, product.qty);
                        });

                    button.setAttribute('aria-label', button.textContent + ': ' + product.name);
                    item.appendChild(create('strong', '', product.name));
                    item.appendChild(create('span', '', $t('%1 pieces on %2')
                        .replace('%1', product.qty).replace('%2', product.date)));
                    item.appendChild(button);
                    role('again-list').appendChild(item);
                });
                role('again').hidden = !answer.products.length;
            });
        }

        function start() {
            var list = readStorage(LIST_KEY);

            // A list from Bulk Search starts a new order; without one the table of before comes back.
            try {
                rows = list ? [] : JSON.parse(readStorage(ROWS_KEY) || '[]');
            } catch (e) {
                rows = [];
            }
            if (rows.length || list) {
                // Removed only after the answer, so the list survives a sign in or a reload.
                check(list).done(function () {
                    writeStorage(LIST_KEY, '');
                });
            }
            loadHistory();
        }

        role('term').addEventListener('input', suggest);
        role('search').addEventListener('keydown', function (event) {
            var first = role('suggestions').querySelector('button');

            if (event.key === 'Escape') {
                closeSuggestions();
            } else if (event.key === 'Enter' && event.target === role('term')) {
                event.preventDefault();
                if (first) {
                    first.click();
                }
            }
        });
        document.addEventListener('click', function (event) {
            if (!role('search').contains(event.target)) {
                closeSuggestions();
            }
        });

        role('paste').addEventListener('submit', function (event) {
            var list = role('list');

            event.preventDefault();
            if (list.value.trim()) {
                check(list.value).done(function () {
                    list.value = '';
                });
            }
        });
        role('add').addEventListener('click', addToCart);

        start();
    };
});
