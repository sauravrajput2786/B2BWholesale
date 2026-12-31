define(['jquery', 'mage/translate', 'Magento_Ui/js/modal/modal'], function ($, $t) {
    'use strict';

    /**
     * "Add to cart" of an accepted quote. When the cart has the same products, the server sends them
     * back and the customer chooses what to do.
     */
    return function (config, form) {
        var button = form.querySelector('[data-role="add"]'),
            message = form.querySelector('[data-role="message"]');

        function create(tag, className, text) {
            var node = document.createElement(tag);

            node.className = className;
            node.textContent = text || '';

            return node;
        }

        // Texts are set as text, never as HTML.
        function insert(text, values) {
            return values.reduce(function (result, value, index) {
                return result.split('%' + (index + 1)).join(value);
            }, text);
        }

        function createChoice(title, text, buttonClass, onClick) {
            var card = create('div', 'b2b-quote-same__choice'),
                action = create('button', 'action ' + buttonClass);

            action.type = 'button';
            action.append(create('span', '', title));
            action.addEventListener('click', onClick);
            card.append(create('p', '', text), action);

            return card;
        }

        function ask(same) {
            var content = create('div', 'b2b-quote-same'),
                list = create('ul', ''),
                choices = create('div', 'b2b-quote-same__choices'),
                popup = $(content);

            function choose(choice) {
                popup.modal('closeModal');
                send(choice);
            }

            same.forEach(function (product) {
                list.append(create('li', '', insert($t('%1: %2 at %3 in your cart, %4 at %5 in this quote'), [
                    product.name, product.cartQty, product.cartPrice, product.quoteQty, product.quotePrice
                ])));
            });
            choices.append(
                createChoice($t('Use quote only'), $t('Only the pieces of the quote stay in your cart.'), 'primary',
                    choose.bind(null, 'replace')),
                createChoice($t('Keep both'), $t('The other pieces stay on their own line at their own price.'),
                    'secondary', choose.bind(null, 'keep'))
            );
            content.append(create('p', '', $t('Your cart already has these products. What do you want to do?')), list,
                choices);
            popup.modal({
                title: $t('Already in your cart'),
                modalClass: 'b2b-bulk-modal',
                buttons: [],
                closed: function () {
                    popup.modal('destroy');
                    popup.remove();
                    button.focus();
                }
            });
            popup.modal('openModal');
        }

        function send(choice) {
            var isLeaving = false;

            button.disabled = true;
            message.textContent = '';
            $.ajax({
                url: form.action,
                type: 'POST',
                dataType: 'json',
                data: $(form).serialize() + (choice ? '&choice=' + choice : '')
            }).done(function (answer) {
                if (answer.redirect) {
                    isLeaving = true;
                    window.location.assign(answer.redirect);
                } else if (answer.same) {
                    ask(answer.same);
                } else {
                    message.textContent = answer.message;
                }
            }).fail(function (xhr) {
                if (xhr.status === 401 || xhr.status === 403) {
                    // Signed out in the meantime: this page then asks to sign in.
                    isLeaving = true;
                    window.location.reload();

                    return;
                }
                message.textContent = $t('Something went wrong. Please try again.');
            }).always(function () {
                button.disabled = isLeaving;
            });
        }

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            send('');
        });
        button.disabled = false;
    };
});
