(function ($) {
    'use strict';

    function initCurrencyRate(container, lookupUrl, options) {
        var $container = $(container);
        options = options || {};

        if (!$container.length) {
            return;
        }

        var $currency = $container.find('.currency-select');
        var $date = $container.find('.entry-date');
        var $rate = $container.find('.rate-input');
        var $message = $container.find('.currency-rate-message');
        var $submit = $container.find('button[type="submit"], input[type="submit"]');
        var request = null;

        if (!$currency.length || !$date.length || !$rate.length) {
            return;
        }

        if (!$message.length) {
            $message = $('<div class="text-danger small currency-rate-message"></div>');
            $rate.after($message);
        }

        function setMessage(message) {
            $message.text(message || '');
        }

        function lookup() {
            var currencyId = $currency.val();
            var date = $date.val();

            if (!currencyId || !date) {
                $rate.val('');
                setMessage('');
                $submit.prop('disabled', false);
                return;
            }

            if (request) {
                request.abort();
            }

            request = $.ajax({
                url: lookupUrl,
                method: 'GET',
                dataType: 'json',
                data: {
                    currency_id: currencyId,
                    date: date
                }
            });

            request.done(function (response) {
                if (response.rate === null || response.rate === undefined || response.rate === '') {
                    $rate.val('');
                    setMessage('لا يوجد سعر صرف لهذه العملة في هذا التاريخ');
                    $submit.prop('disabled', true);
                    return;
                }

                $rate.val(response.rate);
                setMessage('');
                $submit.prop('disabled', false);
            });

            request.fail(function (xhr, status) {
                if (status === 'abort') {
                    return;
                }
            });
        }

        $currency.on('change', lookup);
        $date.on('change', lookup);

        var initialCurrencyId = options.initialCurrencyId;
        var initialRate = options.initialRate;

        if (initialCurrencyId !== undefined && initialCurrencyId !== null && initialCurrencyId !== '' &&
            initialRate !== undefined && initialRate !== null && initialRate !== '' &&
            String($currency.val()) === String(initialCurrencyId)) {
            $rate.val(initialRate);
            setMessage('');
            $submit.prop('disabled', false);
            return;
        }

        lookup();
    }

    window.initCurrencyRate = initCurrencyRate;
    window.CurrencyRate = { init: initCurrencyRate };
})(jQuery);
