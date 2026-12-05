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

        function formatRate(value) {
            if (value === null || value === undefined || value === '') {
                return '';
            }
            var str = String(value);
            if (str.indexOf('.') !== -1) {
                str = str.replace(/0+$/, '').replace(/\.$/, '');
            }
            return str;
        }

        function setMessage(message, type) {
            $message
                .removeClass('text-danger text-warning text-muted')
                .addClass(type || 'text-muted')
                .text(message || '');

            if (message) {
                $message.show();
            } else {
                $message.hide();
            }
        }

        function lookup() {
            var currencyId = $currency.val();
            var date = $date.val();

            if (!currencyId || !date) {
                $rate.val('').trigger('change');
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
                    $rate.val('').trigger('change');
                    setMessage('لا يوجد سعر صرف لهذه العملة في هذا التاريخ', 'text-danger');
                    $submit.prop('disabled', true);
                    return;
                }

                $rate.val(formatRate(response.rate)).trigger('change');
                $submit.prop('disabled', false);

                if (!response.effective_date) {
                    setMessage('');
                } else if (response.effective_date > date) {
                    setMessage(
                        'لا يوجد سعر قبل هذا التاريخ، تم استخدام أقرب سعر لاحق بتاريخ ' + response.effective_date,
                        'text-warning'
                    );
                } else {
                    setMessage('سعر بتاريخ ' + response.effective_date, 'text-muted');
                }
            });

            request.fail(function (xhr, status) {
                if (status === 'abort') {
                    return;
                }
            });
        }

        $currency.on('change', lookup);
        $date.on('change input', lookup);

        var initialCurrencyId = options.initialCurrencyId;
        var initialRate = options.initialRate;

        if (initialCurrencyId !== undefined && initialCurrencyId !== null && initialCurrencyId !== '' &&
            initialRate !== undefined && initialRate !== null && initialRate !== '' &&
            String($currency.val()) === String(initialCurrencyId)) {
            $rate.val(formatRate(initialRate)).trigger('change');
            setMessage('');
            $submit.prop('disabled', false);
            return;
        }

        lookup();
    }

    function initInvoiceTotalCurrency(container) {
        var $container = $(container);

        if (!$container.length) {
            return;
        }

        var $currency = $container.find('.currency-select');
        var $rate = $container.find('.rate-input');
        var $total = $container.find('#total');
        var $row = $container.find('#total-original-row');
        var $display = $container.find('#total_original_display');

        function recalculate() {
            var $option = $currency.find('option:selected');
            var isBase = String($option.data('is-base')) === '1';

            if (!$option.length || isBase) {
                $row.hide();
                $display.val('');
                return;
            }

            $row.show();

            var totalVal = parseFloat(String($total.val() || '').replace(/,/g, '')) || 0;
            var rateVal = parseFloat(String($rate.val() || '').replace(/,/g, '')) || 0;
            var decimals = parseInt($option.data('decimals'), 10);
            if (isNaN(decimals)) {
                decimals = 2;
            }
            var symbol = $option.data('symbol') || '';

            if (rateVal <= 0) {
                $display.val('');
                return;
            }

            var converted = totalVal / rateVal;
            var formatted = converted.toLocaleString('en-US', {
                minimumFractionDigits: decimals,
                maximumFractionDigits: decimals
            });

            $display.val(symbol ? (formatted + ' ' + symbol) : formatted);
        }

        $currency.on('change', recalculate);
        $rate.on('input change', recalculate);
        $total.on('input change', recalculate);

        recalculate();
    }

    window.initCurrencyRate = initCurrencyRate;
    window.initInvoiceTotalCurrency = initInvoiceTotalCurrency;
    window.CurrencyRate = { init: initCurrencyRate };
})(jQuery);
