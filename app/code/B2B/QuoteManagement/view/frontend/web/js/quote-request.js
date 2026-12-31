define([
    'jquery',
    'B2B_QuoteManagement/js/quote-storage',
    'mage/translate',
    'mage/cookies'
], function ($, storage, $t) {
    'use strict';

    var SUGGEST_DELAY_MS = 250,
        MIN_TERM_LENGTH = 2;

    /**
     * Texts are set as text, never as HTML.
     */
    function fill(root, values) {
        root.querySelectorAll('[data-field]').forEach(function (node) {
            var value = values[node.dataset.field];

            if (value !== undefined) {
                node.textContent = value === '' ? '\u2013' : value;
            }
        });
    }

    /**
     * The "Request a Quote" page. The server decides about products, prices and stock; this script shows its answer.
     */
    return function (config, element) {
        var rows = [],
            pastedText = '', // lists the server has not answered yet
            newestCheck = 0,
            isSending = false,
            suggestTimer,
            newestSuggest = 0;

        function role(name) {
            return element.querySelector('[data-role="' + name + '"]');
        }

        function copyTemplate(name) {
            return role(name + '-template').content.firstElementChild.cloneNode(true);
        }

        // Only what the server needs to check a row again.
        function getInput() {
            return rows.map(function (row) {
                return {id: row.id, term: row.term, qty: row.qty, price: row.price};
            });
        }

        function save() {
            storage.write({rows: getInput(), note: role('note').value});
        }

        function onFailure(xhr) {
            // Signed out in the meantime. The draft is saved in this tab and comes back after sign in.
            if (xhr.status === 401) {
                save();
                window.location.assign(config.loginUrl);

                return;
            }
            role('status').textContent = $t('Something went wrong. Please try again.');
        }

        function post(url, data) {
            return $.ajax({
                url: url,
                type: 'POST',
                dataType: 'json',
                data: $.extend({'form_key': $.mage.cookies.get('form_key'), rows: JSON.stringify(getInput())}, data)
            });
        }

        function createPick(row, product) {
            var pick = copyTemplate('pick');

            fill(pick, {name: product.name, info: product.sku + ' \u00b7 ' + product.price});
            pick.addEventListener('click', function () {
                row.id = product.id;
                row.term = '';
                check();
            });

            return pick;
        }

        function createRow(row, index) {
            var line = copyTemplate('row'),
                name = line.querySelector('[data-field="name"]'),
                term = line.querySelector('[data-input="term"]'),
                remove = line.querySelector('[data-role="remove"]');

            line.classList.add('b2b-bulk__row--' + row.status);
            fill(line, row);
            // A name that is not one product yet can be changed in the row.
            name.hidden = !row.id;
            term.hidden = !!row.id;
            line.querySelector('[data-field="sku"]').hidden = !row.sku;
            if (row.url) {
                name.href = row.url;
            }

            line.querySelectorAll('[data-input]').forEach(function (input) {
                var field = input.dataset.input;

                input.value = row[field];
                input.dataset.focus = field + '-' + index;
                input.setAttribute('aria-label', input.getAttribute('aria-label') + ': ' + row.name);
                input.addEventListener('change', function () {
                    row[field] = input.value.trim();
                    check();
                });
            });
            row.candidates.forEach(function (product) {
                line.querySelector('[data-role="picks"]').appendChild(createPick(row, product));
            });

            remove.setAttribute('aria-label', remove.getAttribute('aria-label') + ': ' + row.name);
            remove.addEventListener('click', function () {
                rows.splice(rows.indexOf(row), 1);
                check();
            });

            return line;
        }

        function show(answer) {
            var focused = element.contains(document.activeElement) && document.activeElement.dataset.focus,
                target;

            rows = answer.rows;
            save();
            role('rows').replaceChildren.apply(role('rows'), rows.map(createRow));
            role('table').hidden = !rows.length;
            role('empty').hidden = !!rows.length;
            role('open').hidden = !answer.summary.open;
            role('send').disabled = !answer.summary.canSend;
            role('status').textContent = answer.message;
            fill(element.querySelector('.b2b-bulk__side'), answer.summary);

            // The rows are new, so put the keyboard back where it was.
            target = focused && role('rows').querySelector('[data-focus="' + focused + '"]');
            if (target) {
                target.focus();
            }
        }

        /**
         * Only the answer to the newest request is shown.
         */
        function check() {
            var request = ++newestCheck;

            element.classList.add('is-loading');
            role('send').disabled = true;

            post(config.checkUrl, {text: pastedText}).done(function (answer) {
                if (request === newestCheck) {
                    pastedText = '';
                    show(answer);
                }
            }).fail(function (xhr) {
                if (request === newestCheck) {
                    onFailure(xhr);
                }
            }).always(function () {
                if (request === newestCheck) {
                    element.classList.remove('is-loading');
                }
            });
        }

        function send() {
            if (isSending) {
                return;
            }
            isSending = true;
            element.classList.add('is-loading', 'is-adding');

            post(config.submitUrl, {note: role('note').value}).done(function (answer) {
                if (answer.redirect) {
                    storage.clear();
                    window.location.assign(answer.redirect);

                    return; // stays locked until the next page opens
                }
                isSending = false;
                show(answer);
            }).fail(function (xhr) {
                isSending = false;
                onFailure(xhr);
            }).always(function () {
                if (!isSending) {
                    element.classList.remove('is-loading', 'is-adding');
                }
            });
        }

        function closeSuggestions() {
            window.clearTimeout(suggestTimer);
            newestSuggest++;
            role('suggestions').hidden = true;
            role('suggestions').replaceChildren();
        }

        function addProduct(product) {
            closeSuggestions();
            role('term').value = '';
            role('term').focus();
            if (rows.length >= config.maxRows) {
                role('status').textContent = $t('A quote can have %1 products.').replace('%1', config.maxRows);

                return;
            }
            // A product that is already in the quote keeps its quantity and price.
            if (rows.some(function (row) {
                return row.id === product.id;
            })) {
                role('status').textContent = $t('This product is already in the quote.');

                return;
            }
            rows.push({id: product.id, term: '', qty: config.minQty, price: ''});
            check();
        }

        function showSuggestions(products) {
            var list = role('suggestions'),
                none;

            products.forEach(function (product) {
                var item = copyTemplate('suggestion');

                fill(item, {name: product.name, info: product.sku + ' \u00b7 ' + product.price});
                item.addEventListener('click', function () {
                    addProduct(product);
                });
                list.appendChild(item);
            });
            if (!products.length) {
                none = document.createElement('li');
                none.className = 'b2b-bulk__none';
                none.textContent = $t('No product found.');
                list.appendChild(none);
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
            request = newestSuggest;
            suggestTimer = window.setTimeout(function () {
                $.getJSON(config.suggestUrl, {q: term}).done(function (answer) {
                    if (request === newestSuggest) {
                        showSuggestions(answer.products);
                    }
                }).fail(onFailure);
            }, SUGGEST_DELAY_MS);
        }

        function onSearchKey(event) {
            var first = role('suggestions').querySelector('button');

            if (event.key === 'Escape') {
                closeSuggestions();
            }
            if (event.key === 'Enter' && event.target === role('term')) {
                event.preventDefault();
                if (first) {
                    first.click();
                }
            }
        }

        function onPaste(event) {
            event.preventDefault();
            if (role('list').value.trim()) {
                pastedText += role('list').value + '\n';
                role('list').value = '';
                check();
            }
        }

        role('term').addEventListener('input', suggest);
        role('search').addEventListener('keydown', onSearchKey);
        document.addEventListener('click', function (event) {
            if (!role('search').contains(event.target)) {
                closeSuggestions();
            }
        });
        role('paste').addEventListener('submit', onPaste);
        role('note').addEventListener('change', save);
        role('send').addEventListener('click', send);

        rows = storage.read().rows;
        role('note').value = storage.read().note;
        if (rows.length) {
            check();
        }
    };
});
