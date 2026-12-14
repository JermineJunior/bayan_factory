    <!-- Internal Notify js -->
    <script src="{{ URL::asset('assets/plugins/notify/js/notifIt.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/notify/js/notifit-custom.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/select2/js/select2.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/form_validation/jquery.form.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/form_validation/jquery.validate.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/form_validation/additional-methods.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/form_validation/messages_ar.js') }}"></script>
    <script src="{{ URL::asset('js/currency-rate.js') }}"></script>

    <script src="{{ URL::asset('assets/plugins/datatable/js/jquery.dataTables.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datatable/js/dataTables.dataTables.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datatable/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datatable/js/responsive.dataTables.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datatable/js/jquery.dataTables.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datatable/js/dataTables.bootstrap4.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datatable/js/dataTables.buttons.min.js') }}"></script>
 <script src="{{ URL::asset('assets/js/table-data.js') }}"></script>


    <script>

        const isEditInvoice = {{ isset($sale_invoice) ? 'true' : 'false' }};

        document.addEventListener('DOMContentLoaded', function() {
            let deletedProducts = [];
            document.getElementById('add-product').focus();
            $('select').select2();
            let addedProducts = $('#product-rows .product_id').map(function() {
                return String($(this).val());
            }).get();

            $('#product-rows .product_id').each(function() {
                const productId = String($(this).val());
                $('.btn-add-invoice').filter(function() {
                    return String($(this).data('id')) === productId;
                }).addClass('btn-white disabled').removeClass('btn-primary');
            });

            let debounceTimer;
            $('#add-product').on('input', function() {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(function() {
                    const productName = $('#add-product').val().trim();
                    if (productName) {
                        fetch('{{ route('product.getProduct') }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                },
                                body: JSON.stringify({
                                    name: productName,
                                    stock_id: $('#stock_id').val()
                                })
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (data.success) {
                                    const tbody = $('#product-rows');
                                    const rowCount = tbody.find('tr').length + 1;
                                    const unitIndex = rowCount;

                                    const row = `
                                        <tr>
                                            <td>${rowCount}</td>
                                            <td>
                                                <input type="text" id="product_name_${unitIndex}" name="product_name[${unitIndex}]" class="form-control product_name" value="${data.product.name}" readonly>
                                                <input type="hidden" id="product_id_${unitIndex}" name="product_id[${unitIndex}]" class="product_id" value="${data.product.id}">
                                            </td>
                                            <td>
                                                <select id="unit_id_${unitIndex}" class="form-control unit_id" name="unit_id[${unitIndex}]" data-product-id="${data.product.id}">
                                                    ${data.units.map(unit => `<option value="${unit.id}">${unit.name}</option>`).join('')}
                                                </select>
                                            </td>
                                            <td>
                                                <input type="text" id="qty_${unitIndex}" class="form-control qty" data-id="${unitIndex}" name="qty[${unitIndex}]" value="1">
                                            </td>
                                            <td>
                                                <input type="text" id="bounce_${unitIndex}" class="form-control bounce" data-id="${unitIndex}" name="bounce[${unitIndex}]" value="0">
                                            </td>
                                            {{-- <td>
                                                <input type="date" name="expire_date[${unitIndex}]" id="expire_date${unitIndex}" class="form-control" value="${data.product.expire_date}">
                                            </td> --}}
                                            <td>
                                                <input type="text" id="price_${unitIndex}" class="form-control price" data-id="${unitIndex}" name="price[${unitIndex}]" value="${Number(data.product.units[0].pivot.price).toLocaleString('en-US', {minimumFractionDigits: 2,maximumFractionDigits: 2})}">
                                            </td>
                                            <td>
                                                <input type="text" id="row_sub_total_${unitIndex}" class="form-control row_sub_total" data-id="${unitIndex}" name="row_sub_total[${unitIndex}]"  value="${Number(data.product.units[0].pivot.price).toLocaleString('en-US', {minimumFractionDigits: 2,maximumFractionDigits: 2})}" readonly>
                                            </td>
                                            <td>
                                                <button type="button" class="btn btn-danger remove-product"><i class="fa fa-trash"></i></button>
                                            </td>
                                        </tr>
                                    `;
                                    $.ajax({
                                        url: '{{ route('product.checkQty') }}',
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                        },
                                        data: JSON.stringify({
                                            unit_id: data.units[0].pivot
                                                .unit_id,
                                            product_id: data.product.id,
                                            qty: 1,
                                            stock_id: $('#stock_id').val()
                                        })
                                    }).done(function(result) {
                                        if (result.success) {
                                            tbody.append(row);
                                            attachCommaFormatter(`#qty_${unitIndex}`);
                                            attachCommaFormatter(
                                                `#bounce_${unitIndex}`);
                                            attachCommaFormatter(`#price_${unitIndex}`);
                                            $('.btn-add-invoice').each(function(index,
                                                button) {
                                                const $btn = $(
                                                    button
                                                ); // تحويل العنصر إلى jQuery object

                                                if ($btn.data('id') == result
                                                    .product.id) {
                                                    $btn.addClass(
                                                        'btn-white disabled'
                                                    ).removeClass(
                                                        'btn-primary');
                                                }
                                            });
                                            $('.unit_id').select2();
                                            $('#add-product').val('');
                                            $(`#product_name_${unitIndex}`).rules(
                                                'add', {
                                                    required: true,
                                                    messages: {
                                                        required: "يرجى إدخال اسم المنتج"
                                                    }
                                                });

                                            $(`#unit_id_${unitIndex}`).rules('add', {
                                                required: true,
                                                messages: {
                                                    required: "يرجى اختيار الوحدة"
                                                }
                                            });

                                            $(`#qty_${unitIndex}`).rules('add', {
                                                required: true,
                                                messages: {
                                                    required: "يرجى إدخال الكمية",
                                                }
                                            });

                                            // $(`#bounce_${unitIndex}`).rules('add', {
                                            //     required: true,
                                            //     messages: {
                                            //         required: "يجب ان يكون البونص على الاقل يساوي الصفر كاقل قيمة ممكنة",
                                            //     }
                                            // });

                                            $(`#price_${unitIndex}`).rules('add', {
                                                required: true,
                                                messages: {
                                                    required: "يرجى إدخال السعر",
                                                }
                                            });

                                            $(`#row_sub_total_${unitIndex}`).rules(
                                                'add', {
                                                    required: true,
                                                    messages: {
                                                        required: "يرجى إدخال المجموع الفرعي",
                                                    }
                                                });
                                            totalPrice();
                                        } else {
                                            notif({
                                                msg: result.message,
                                                type: 'error'
                                            });
                                        }
                                    }).fail(function() {
                                        notif({
                                            msg: "حدث خطأ أثناء الاتصال بالسيرفر.",
                                            type: 'error'
                                        });
                                    });

                                } else {
                                    notif({
                                        msg: data.message,
                                        type: 'error'
                                    });
                                }
                            })
                            .catch(error => {
                                notif({
                                    msg: 'حدث خطأ ما، يرجى المحاولة لاحقًا',
                                    type: 'error'
                                });
                            });
                    }
                }, 500);
            });

            $(document).on('click', '.remove-product', function() {
                let currentRow = $(this).closest('tr');
                let productId = currentRow.find('.product_id').val();

                if (isEditInvoice && currentRow.is('[data-existing]')) {
                    let originalQuantity = parseFloat(currentRow.find('.qty').data('qty')) + parseFloat(
                        currentRow.find('.bounce').data('bounce'));
                    deletedProducts.push({
                        id: productId,
                        qty: originalQuantity,
                        unitId: currentRow.find('.unit_id').data('unit_id')
                    });
                }

                addedProducts = addedProducts.filter(id => id !== productId);
                currentRow.remove();

                $('.btn-add-invoice').each(function() {
                    const $btn = $(this);
                    if (String($btn.data('id')) === String(productId)) {
                        $btn.addClass('btn-primary').removeClass('btn-white disabled');
                    }
                });
                totalPrice();
            });

            $('#product-rows').on('change', '.unit_id', function() {
                const unitSelect = $(this);
                let unitId = unitSelect.val();
                let productId = unitSelect.data('product-id');
                const currentRow = unitSelect.closest('tr');
                const qtyInput = currentRow.find('.qty');
                const qtyBounce = currentRow.find('.bounce');
                let oldPrice = currentRow.find('.price').val();

                $.ajax({
                    url: '{{ route('product.getUnitPrice') }}',
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    data: JSON.stringify({
                        unitId: unitId,
                        productId: productId
                    })
                }).done(function(data) {
                    if (data.success) {
                        const price = parseFloat(data.price) || 0;
                        const qty = parseFloat(qtyInput.val().replace(/,/g, '')) || 0;
                        const subTotal = (price * qty);
                        currentRow.find('.price').val(Number(price).toLocaleString('en-US', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2
                        }));
                        currentRow.find('.row_sub_total').val(Number(subTotal).toLocaleString(
                            'en-US', {
                                minimumFractionDigits: 2,
                                maximumFractionDigits: 2
                            }));
                        totalPrice();
                        checkQuantity(unitSelect, productId, qtyInput, qtyBounce, data.firstPrice);
                    } else {
                        notif({
                            msg: data.message,
                            type: 'error',
                        });
                        resetSelect2(unitSelect, qtyInput, qtyBounce, data.firstPrice);
                        totalPrice();
                    }
                }).fail(function() {
                    notif({
                        msg: ' حدث خطأ أثناء الاتصال بالسيرفر.',
                        type: 'error',
                    });
                });
            });

            $('#product-rows').on('blur', '.qty', function() {
                const currentRow = $(this).closest('tr');

                const unformat = str => parseFloat(String(str).replace(/,/g, '')) || 0;
                const format = num => num.toLocaleString('en-US', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });

                const price = unformat(currentRow.find('.price').val());
                const qty = unformat($(this).val());
                const subTotal = price * qty;
                let unitSelect = currentRow.find('.unit_id'); // تحديد الـ select
                let productId = currentRow.find('.product_id'); // قيمة المنتج
                let qtyInput = currentRow.find('.qty'); // حقل الكمية
                let qtyBounce = currentRow.find('.bounce');

                $.ajax({
                    url: '{{ route('product.checkQty') }}',
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    data: JSON.stringify({
                        unit_id: unitSelect.val(),
                        product_id: productId.val(),
                        qty: parseFloat(qtyInput.val().replace(/,/g, '')) + parseFloat(
                            qtyBounce.val().replace(
                                /,/g, '')),
                        stock_id: $('#stock_id').val()
                    })
                }).done(function(result) {
                    if (!result.success) {
                        notif({
                            msg: result
                                .message, // رسالة الخطأ
                            type: 'error',
                        });

                        let firstOption = unitSelect.find('option:first').val();
                        unitSelect.val(firstOption).trigger(
                            'change.select2'); // إعادة تعيين الـ select
                        qtyInput.val(1); // إعادة تعيين الكمية إلى 1
                        qtyBounce.val(0);
                        unitSelect.closest('tr').find('.price').val(Number(result.product.units[0]
                            .pivot.price).toLocaleString('en-US', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2
                        }));
                        unitSelect.closest('tr').find('.row_sub_total').val(Number(result.product
                            .units[0]
                            .pivot.price * 1).toLocaleString('en-US', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2
                        }));
                        totalPrice();

                    } else {
                        currentRow.find('.row_sub_total').val(Number(subTotal).toLocaleString(
                            'en-US', {
                                minimumFractionDigits: 2,
                                maximumFractionDigits: 2
                            }));
                        totalPrice();
                    }
                }).fail(function() {
                    notif({
                        msg: 'حدث خطأ أثناء الاتصال بالسيرفر.',
                        type: 'error',
                    });
                    let firstOption = unitSelect.find('option:first').val();
                    unitSelect.val(firstOption).trigger('change.select2'); // إعادة تعيين الـ select
                    qtyInput.val(1); // إعادة تعيين الكمية إلى 1
                    qtyBounce.val(0);
                    unitSelect.closest('tr').find('.price').val(parseFloat(oldPrice));
                    unitSelect.closest('tr').find('.row_sub_total').val((parseFloat(oldPrice) * 1)
                        .toFixed(2));
                    totalPrice();
                });

            });

            $('#product-rows').on('blur', '.price', function() {
                let currentRow = $(this).closest('tr');

                let ID = $(this).data('id');
                let qty_data = $('#qty_'+ID).val();                
                let price_data = $('#price_'+ID).val(); 

                const unformat = str => parseFloat(String(str).replace(/,/g, '')) || 0;
                const format = num => num.toLocaleString('en-US', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });

                let price = unformat(price_data) || 0;
                let qty = unformat(qty_data) || 0;
                let subTotal = (price * qty).toFixed(2);
                
                currentRow.find('.row_sub_total').val(Number(subTotal).toLocaleString('en-US', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }));
                totalPrice();
            });               

            $('#product-rows').on('blur', '.bounce', function() {
                const currentRow = $(this).closest('tr');
                let unitSelect = currentRow.find('.unit_id'); // تحديد الـ select
                let productId = currentRow.find('.product_id'); // قيمة المنتج
                let qtyInput = currentRow.find('.qty'); // حقل الكمية
                let qtyBounce = currentRow.find('.bounce');

                $.ajax({
                    url: '{{ route('product.checkQty') }}',
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    data: JSON.stringify({
                        unit_id: unitSelect.val(),
                        product_id: productId.val(),
                        qty: parseFloat(qtyInput.val().replace(/,/g, '')) + parseFloat(
                            qtyBounce.val().replace(
                                /,/g, '')),
                        stock_id: $('#stock_id').val()
                    })
                }).done(function(result) {
                    if (!result.success) {
                        notif({
                            msg: result
                                .message, // رسالة الخطأ
                            type: 'error',
                        });

                        let firstOption = unitSelect.find('option:first').val();
                        unitSelect.val(firstOption).trigger(
                            'change.select2'); // إعادة تعيين الـ select
                        qtyInput.val(1); // إعادة تعيين الكمية إلى 1
                        qtyBounce.val(0);
                        unitSelect.closest('tr').find('.price').val(Number(result.product.units[0]
                            .pivot
                            .price).toLocaleString('en-US', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2
                        }));
                        unitSelect.closest('tr').find('.row_sub_total').val(Number(result.product
                            .units[0]
                            .pivot.price * 1).toLocaleString('en-US', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2
                        }));

                    } else {
                        currentRow.find('.row_sub_total').val(Number(subTotal).toLocaleString(
                            'en-US', {
                                minimumFractionDigits: 2,
                                maximumFractionDigits: 2
                            }));
                    }
                }).fail(function() {
                    notif({
                        msg: 'حدث خطأ أثناء الاتصال بالسيرفر.',
                        type: 'error',
                    });
                    let firstOption = unitSelect.find('option:first').val();
                    unitSelect.val(firstOption).trigger('change.select2'); // إعادة تعيين الـ select
                    qtyInput.val(1); // إعادة تعيين الكمية إلى 1
                    qtyBounce.val(0);
                    unitSelect.closest('tr').find('.price').val(unformat(oldPrice));
                    unitSelect.closest('tr').find('.row_sub_total').val((unformat(oldPrice) * 1)
                        .toFixed(2));
                });
            });


            document.getElementById('discount').addEventListener('input', function() {
                totalPrice();
            });

            $('#invoiceForm').validate({
                rules: {
                    invoice_date: {
                        required: true,
                        date: true // تصحيح القاعدة بدلاً من `data: required`
                    },
                    invoice_number: {
                        required: true,
                        number: true
                    },
                    customer_id: {
                        required: function(element) {
                            return document.getElementById('deferend_amount').value != '0.00' ||
                                document.getElementById('representative_id').value != '';;
                        },
                        number: true
                    },
                    sub_total: {
                        required: true
                    },
                    tax: {
                        required: true
                    },
                    total: {
                        required: true,
                        amountMismatch: true
                    },

                    deferend_amount: {
                        required: true,
                        nonNegativeDefer: true
                    },
                    cash_amount_total: {
                        requiredCashNameIfAmount: true
                    },
                    bank_amount_total: {
                        requiredBankNameIfAmount: true
                    },

                },
                messages: {
                    invoice_date: {
                        required: "يرجى إدخال تاريخ الفاتورة.",
                        date: "يرجى إدخال تاريخ صحيح."
                    },
                    invoice_number: {
                        required: "يرجى إدخال رقم الفاتورة.",
                        number: "يجب أن يكون رقم الفاتورة عدداً."
                    },
                    customer_id: {
                        required: "يرجى إدخال اسم العميل.",
                        number: "يجب أن يكون اسم العميل عدداً."
                    },
                    sub_total: {
                        required: "يرجى إدخال الاجمالي قبل الضريبة للفاتورة."
                    },
                    tax: {
                        required: "يرجى إدخال قيمة الضريبة للفاتورة.",
                    },
                    total: {
                        required: "يرجى إدخال الاجمالي للفاتورة.",
                    },

                },
                errorPlacement: function(error, element) {
                    if (element.closest('.input-group').length) {
                        error.insertAfter(element.closest('.input-group'));
                    } else if (element.hasClass('select2-hidden-accessible')) {
                        // ✅ التعامل مع `select2`
                        error.insertAfter(element.next('.select2'));
                    } else {
                        error.insertAfter(element);
                    }
                },
                errorElement: "span",
                errorClass: "text-danger",
                highlight: function(element) {
                    $(element).closest('.form-group').addClass('has-error');
                },
                unhighlight: function(element) {
                    $(element).closest('.form-group').removeClass('has-error');
                },
                submitHandler: function(form) {
                    if ($('#save-invoice').prop('disabled')) {
                        return false;
                    }
                    cleanNumbersBeforeSubmit();
                    updateProductQty(deletedProducts);
                    form.submit();
                }
            });

            $.validator.addMethod("requiredCashName", function(value, element) {
                return
                $('#cash_amount_total').val() !== '' ||
                    $('#bank_amount_total').val() !== '';
            });

            $.validator.addMethod(
                "amountMismatch",
                function(value, element) {
                    /* دالّة مساعدة تزيل الفواصل ثم تُحوّل إلى رقم */
                    const unformat = v => parseFloat(String(v).replace(/,/g, '')) || 0;

                    const cash = unformat($('#cash_amount_total').val());
                    const bank = unformat($('#bank_amount_total').val());
                    const defer = unformat($('#deferend_amount').val());
                    const total = unformat($('#total').val());

                    const paid = cash + bank + defer;

                    /* هام: فارق بسيط للسماح بالأخطاء العائمة (0.01 = قرش) */
                    return Math.abs(paid - total) < 0.01;
                },
                "المبلغ المدفوع غير مطابق لقيمة الفاتورة"
            );

            $(document).ready(function() {
                $.validator.addMethod("requiredCashNameIfAmount", function(value, element) {
                    const cashAmount = ($('#cash_amount_total').val() || '').trim();
                    const cashName = ($('#cash_name').val() || '').trim();

                    if (cashAmount !== '' && cashName === '') {
                        return false;
                    }

                    return true;
                }, "يرجى إدخال اسم الخزينة إذا قمت بإدخال المبلغ نقداً.");


                $.validator.addMethod("requiredBankNameIfAmount", function(value, element) {
                    const bankAmount = ($('#bank_amount_total').val() || '').trim();
                    const bankName = ($('#bank_name').val() || '').trim();

                    if (bankAmount !== '' && bankName === '') {
                        return false;
                    }

                    return true;
                }, "يرجى إدخال اسم البنك إذا قمت بإدخال المبلغ بالبنك.");

                $.validator.addMethod(
                    "nonNegativeDefer",
                    function(value, element) {
                        const unformat = v => parseFloat(String(v).replace(/,/g, '')) || 0;
                        const defer = unformat(value);
                        return defer >= 0;
                    },
                    "المبلغ الآجل لا يمكن أن يكون أقل من الصفر"
                );

                $.validator.addMethod("uniqueEmailCustomer", function(value, element) {
                    let isValid = false;
                    if (isValid == '') {
                        return isValid = true;
                    }
                    $.ajax({
                        url: '{{ route('customer.checkEmail') }}',
                        data: {
                            email: value
                        },
                        type: 'GET',
                        async: false, // تأكد من أن التحقق يتم بشكل متزامن
                        success: function(response) {
                            isValid = response.isUnique;
                        }
                    });
                    return isValid;
                }, "هذا البريد الالكتروني موجود بالفعل في النظام.");

                $.validator.addMethod("uniquePhoneCustomer", function(value, element) {
                    let isValid = false;
                    if (isValid == '') {
                        return isValid = true;
                    }
                    $.ajax({
                        url: '{{ route('customer.checkPhone') }}',
                        data: {
                            phone: value
                        },
                        type: 'GET',
                        async: false, // تأكد من أن التحقق يتم بشكل متزامن
                        success: function(response) {
                            isValid = response.isUnique;
                        }
                    });
                    return isValid;
                }, "هذا رقم العميل موجود بالفعل في النظام.");

                $.validator.addMethod("uniqueNameCustomer", function(value, element) {
                    let isValid = false;
                    $.ajax({
                        url: '{{ route('customer.checkName') }}',
                        data: {
                            name: value
                        },
                        type: 'GET',
                        async: false, // تأكد من أن التحقق يتم بشكل متزامن
                        success: function(response) {
                            isValid = response.isUnique;
                        }
                    });
                    return isValid;
                }, "هذا المنتج موجود بالفعل في النظام.");

                $('#addCustomer').validate({
                    rules: {
                        name: {
                            required: true,
                            uniqueNameCustomer: true,
                        },
                        email: {
                            uniqueEmailCustomer: true,
                            email: true,
                        },
                        phone: {
                            uniquePhoneCustomer: true,
                            number: true
                        }
                    },
                    messages: {
                        name: {
                            required: "يرجى إدخال اسم العميل.",
                        },
                        email: {
                            email: "الرجاء إدخال بريد إلكتروني صالح.",
                        },
                        phone: {
                            number: "يجب أن يكون رقم العميل عدداً."
                        }
                    },
                    errorPlacement: function(error, element) {
                        if (element.closest('.input-group').length) {
                            error.insertAfter(element.closest('.input-group'));
                        } else if (element.hasClass('select2-hidden-accessible')) {
                            error.insertAfter(element.next('.select2'));
                        } else {
                            error.insertAfter(element);
                        }
                    },
                    errorElement: "span",
                    errorClass: "text-danger",
                    highlight: function(element) {
                        $(element).closest('.form-group').addClass('has-error');
                    },
                    unhighlight: function(element) {
                        $(element).closest('.form-group').removeClass('has-error');
                    },
                    submitHandler: function(form) {
                        $.ajax({
                            type: 'POST',
                            url: '{{ route('add.customer') }}',
                            data: $(form).serialize(),
                            success: function(response) {
                                if (response.success === true) {
                                    notif({
                                        msg: 'تم إضافة العميل بنجاح',
                                        type: 'success'
                                    });

                                    // إخفاء المودال (تأكد من أن مودالك يحتوي على هذا ID)
                                    $('#customerModal').modal('hide');

                                    // إعادة تعيين الفورم
                                    form.reset();

                                    var newOption = new Option(response.newCustomer
                                        .name, response.newCustomer.id, true,
                                        true);
                                    $('#customer_id').append(newOption).trigger(
                                        'change');
                                } else {
                                    notif({
                                        msg: ' لم يتم إضافة العميل',
                                        type: 'error'
                                    });
                                }
                            },

                        });
                    }
                });

                // ربط الزر مع الفورم
                $('#btnAddCustomer').on('click', function() {
                    $('#addCustomer').submit();
                });

                $.validator.addMethod("uniqueEmail", function(value, element) {
                    let isValid = false;
                    if (isValid == '') {
                        return isValid = true;
                    }
                    $.ajax({
                        url: '{{ route('representative.checkEmail') }}',
                        data: {
                            email: value
                        },
                        type: 'GET',
                        async: false, // تأكد من أن التحقق يتم بشكل متزامن
                        success: function(response) {
                            isValid = response.isUnique;
                        }
                    });
                    return isValid;
                }, "هذا البريد الالكتروني موجود بالفعل في النظام.");

                $.validator.addMethod("uniquePhone", function(value, element) {
                    let isValid = false;
                    if (isValid == '') {
                        return isValid = true;
                    }
                    $.ajax({
                        url: '{{ route('representative.checkPhone') }}',
                        data: {
                            phone: value
                        },
                        type: 'GET',
                        async: false, // تأكد من أن التحقق يتم بشكل متزامن
                        success: function(response) {
                            isValid = response.isUnique;
                        }
                    });
                    return isValid;
                }, "هذا رقم العميل موجود بالفعل في النظام.");

                $.validator.addMethod("uniqueName", function(value, element) {
                    let isValid = false;
                    $.ajax({
                        url: '{{ route('representative.checkName') }}',
                        data: {
                            name: value
                        },
                        type: 'GET',
                        async: false, // تأكد من أن التحقق يتم بشكل متزامن
                        success: function(response) {
                            isValid = response.isUnique;
                        }
                    });
                    return isValid;
                }, "هذا المنتج موجود بالفعل في النظام.");

                $('#addRepresentative').validate({
                    rules: {
                        name_representative: {
                            required: true,
                            uniqueName: true,
                        },
                        email_representative: {
                            uniqueEmail: true,
                            email: true,
                        },
                        phone_representative: {
                            uniquePhone: true,
                            number: true
                        }
                    },
                    messages: {
                        name_representative: {
                            required: "يرجى إدخال اسم المندوب.",
                        },
                        email_representative: {
                            email: "الرجاء إدخال بريد إلكتروني صالح.",
                        },
                        phone_representative: {
                            number: "يجب أن يكون رقم المندوب عدداً."
                        }
                    },
                    errorPlacement: function(error, element) {
                        if (element.closest('.input-group').length) {
                            error.insertAfter(element.closest('.input-group'));
                        } else if (element.hasClass('select2-hidden-accessible')) {
                            error.insertAfter(element.next('.select2'));
                        } else {
                            error.insertAfter(element);
                        }
                    },
                    errorElement: "span",
                    errorClass: "text-danger",
                    highlight: function(element) {
                        $(element).closest('.form-group').addClass('has-error');
                    },
                    unhighlight: function(element) {
                        $(element).closest('.form-group').removeClass('has-error');
                    },
                    submitHandler: function(form) {
                        $.ajax({
                            type: 'POST',
                            url: '{{ route('add.representative') }}',
                            data: {
                                name: $('#name_representative').val(),
                                email: $('#email_representative').val(),
                                phone: $('#phone_representative')
                                    .val(), // ← بدون علامات تنصيص
                                address: $('#address_representative').val(),
                                _token: '{{ csrf_token() }}'

                            },

                            success: function(response) {
                                if (response.success === true) {
                                    notif({
                                        msg: 'تم إضافة المندوب بنجاح',
                                        type: 'success'
                                    });

                                    // إخفاء المودال (تأكد من أن مودالك يحتوي على هذا ID)
                                    $('#representativeModal').modal('hide');

                                    // إعادة تعيين الفورم
                                    form.reset();

                                    var newOption = new Option(response
                                        .newRepresentative
                                        .name, response.newRepresentative.id,
                                        true,
                                        true);
                                    $('#representative_id').append(newOption)
                                        .trigger(
                                            'change');
                                } else {
                                    notif({
                                        msg: ' لم يتم إضافة المندوب',
                                        type: 'error'
                                    });
                                }
                            },

                        });
                    }
                });

                // ربط الزر مع الفورم
                $('#btnAddRepresentative').on('click', function() {
                    $('#addRepresentative').submit();
                });
            });

            $(document).on('click', '.btn-add-invoice', function(e) {
                e.preventDefault();

                const button = $(this);
                const productId = String(button.data('id'));

                // ✅ تحقق من القائمة المؤقتة بدل الـ DOM
                if (addedProducts.includes(productId)) {
                    notif({
                        msg: '⚠️ هذا المنتج موجود بالفعل في الفاتورة',
                        type: 'error'
                    });
                    return;
                }

                addedProducts.push(productId);

                $.ajax({
                    url: '{{ route('invoice.getProduct') }}',
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    data: JSON.stringify({
                        product_id: button.data('id'),
                        stock_id: $('#stock_id').val()
                    }),
                    success(data) {
                        if (data.success) {
                            const tbody = $('#product-rows');
                            const rowCount = tbody.find('tr').length + 1;
                            const unitIndex = rowCount;
                            

                            const row = `
                                <tr>
                                    <td>${rowCount}</td>
                                    <td>
                                        <input type="text" id="product_name_${unitIndex}" name="product_name[${unitIndex}]" class="form-control product_name" value="${data.product.name}" readonly>
                                        <input type="hidden" id="product_id_${unitIndex}" name="product_id[${unitIndex}]" class="product_id" value="${data.product.id}">
                                    </td>
                                    <td>
                                        <select id="unit_id_${unitIndex}" class="form-control unit_id" name="unit_id[${unitIndex}]" data-product-id="${data.product.id}">
                                            ${Array.isArray(data.units) ? data.units.map(unit => `<option value="${unit.id}">${unit.name}</option>`).join('') : ''}
                                        </select>
                                    </td>
                                    <td>
                                        <input type="text" id="qty_${unitIndex}" class="form-control qty" data-id="${unitIndex}" name="qty[${unitIndex}]"  value="1">
                                    </td>
                                    <td>
                                        <input type="text" id="bounce_${unitIndex}" class="form-control bounce" data-id="${unitIndex}" name="bounce[${unitIndex}]"  value="0">
                                    </td>
                                    {{-- <td>
                                        <input type="date" name="expire_date[${unitIndex}]" id="expire_date${unitIndex}" class="form-control" value="${data.product.expire_date}">
                                    </td> --}}
                                    <td>
                                        <input type="text" id="price_${unitIndex}" class="form-control price" data-id="${unitIndex}" name="price[${unitIndex}]" value="${Number(data.product.units[0].pivot.price).toLocaleString('en-US', {minimumFractionDigits: 2,maximumFractionDigits: 2})}">
                                    </td>
                                    <td>
                                        <input type="text" id="row_sub_total_${unitIndex}" class="form-control row_sub_total" data-id="${unitIndex}" name="row_sub_total[${unitIndex}]" value="${Number(data.product.units[0].pivot.price).toLocaleString('en-US', {minimumFractionDigits: 2,maximumFractionDigits: 2})}" readonly>
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-danger remove-product"><i class="fa fa-trash"></i></button>
                                    </td>
                                </tr>
                            `;

                            $.ajax({
                                url: '{{ route('product.checkQty') }}',
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                },
                                data: JSON.stringify({
                                    unit_id: data.units[0].pivot.unit_id,
                                    product_id: data.product.id,
                                    qty: 1,
                                    stock_id: $('#stock_id').val(),
                                })
                            }).done(function(result) {
                                if (result.success) {
                                    tbody.append(row);
                                    attachCommaFormatter(`#qty_${unitIndex}`);
                                    attachCommaFormatter(`#bounce_${unitIndex}`);
                                    attachCommaFormatter(`#price_${unitIndex}`);
                                    $('.unit_id').select2();
                                    button.addClass('btn-white disabled').removeClass(
                                        'btn-primary');

                                    $(`#product_name_${unitIndex}`).rules('add', {
                                        required: true,
                                        messages: {
                                            required: "يرجى إدخال اسم المنتج"
                                        }
                                    });

                                    $(`#unit_id_${unitIndex}`).rules('add', {
                                        required: true,
                                        messages: {
                                            required: "يرجى اختيار الوحدة"
                                        }
                                    });

                                    $(`#qty_${unitIndex}`).rules('add', {
                                        required: true,
                                        messages: {
                                            required: "يرجى إدخال الكمية",
                                        }
                                    });

                                    // $(`#bounce_${unitIndex}`).rules('add', {
                                    //     required: true,
                                    //     messages: {
                                    //         required: "يجب ان يكون البونص على الاقل يساوي الصفر كاقل قيمة ممكنة",
                                    //     }
                                    // });
                                    $(`#price_${unitIndex}`).rules('add', {
                                        required: true,
                                        messages: {
                                            required: "يرجى إدخال السعر",
                                        }
                                    });

                                    $(`#row_sub_total_${unitIndex}`).rules('add', {
                                        required: true,
                                        messages: {
                                            required: "يرجى إدخال المجموع الفرعي",
                                        }
                                    });

                                    totalPrice();
                                } else {
                                    notif({
                                        msg: result.message,
                                        type: 'error'
                                    });
                                }
                            }).fail(function() {
                                notif({
                                    msg: "حدث خطأ أثناء الاتصال بالسيرفر.",
                                    type: 'error'
                                });
                            });

                        } else {
                            notif({
                                msg: data.message,
                                type: 'error'
                            });
                        }
                    },
                    error() {
                        notif({
                            msg: 'حدث خطأ ما، يرجى المحاولة لاحقًا',
                            type: 'error'
                        });
                    }
                });
            });

            $('#search').on('keyup', function() {
                $.ajax({
                    url: '{{ route('sale_invoice.search') }}',
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    data: {
                        search: $('#search').val(),
                        stock_id: $('#stock_id').val(),
                        type: 1,
                    },
                    success: function(result) {
                        let tbody = $('#body_search');
                        tbody.empty();
                        tbody.append(result);
                    }
                })
            });

            $('#apply_tax').on('change', function() {
                totalPrice();
            });

            $('#cash_amount_total').on('input', function() {
                totalDeferend();
            });

            $('#bank_amount_total').on('input', function() {
                totalDeferend();
            });

            function addValidationRules() {
                $('input.product_name').each(function() {
                    $(this).rules("add", {
                        required: true,
                        messages: {
                            required: "يرجى ادخال اسم المنتج ."
                        }
                    });
                });

                $('select.unit_id').each(function() {
                    $(this).rules("add", {
                        required: true,
                        number: true,
                        messages: {
                            required: "يرجى اختيار اسم الوحدة.",
                            number: "يجب أن يكون اسم الوحدة رقمًا."
                        }
                    });
                });

                $('input.qty').each(function() {
                    $(this).rules("add", {
                        required: true,
                        messages: {
                            required: "يرجى إدخال الكمية.",
                        }
                    });
                });

                $('input.price').each(function() {
                    $(this).rules("add", {
                        required: true,
                        messages: {
                            required: "يرجى إدخال السعر.",
                        }
                    });
                });

                $('input.row_sub_total').each(function() {
                    $(this).rules("add", {
                        required: true,
                        messages: {
                            required: "يرجى إدخال الاجمالي قبل الضريبة.",
                        }
                    });
                });
            }

            // تطبيق القواعد عند تحميل الصفحة
            addValidationRules();

            attachCommaFormatter('#cash_amount_total');
            attachCommaFormatter(
                '#bank_amount_total');
            attachCommaFormatter('#deferend_amount');
            attachCommaFormatter(
                '#discount');
            attachCommaFormatter('.qty');
            attachCommaFormatter('.price');

            initInvoiceTotalCurrency('#invoiceForm');
            const invoicePrefill = @json(isset($sale_invoice) ? [
                'currency_id' => $sale_invoice->currency_id,
                'exchange_rate' => $sale_invoice->exchange_rate,
            ] : null);
            initCurrencyRate('#invoiceForm', '{{ route('exchange-rate.lookup') }}',
                invoicePrefill ? {
                    initialCurrencyId: invoicePrefill.currency_id,
                    initialRate: invoicePrefill.exchange_rate
                } : {});

            totalPrice();
        });

        function attachCommaFormatter(selector) {

            document.querySelectorAll(selector).forEach(input => {

                input.addEventListener('input', function() {

                    /* ـــ حالة المؤشر قبل التعديل ـــ */
                    const oldPos = this.selectionStart;
                    const oldVal = this.value;

                    /* 1) إزالة كل ما ليس رقمًا أو نقطة */
                    let cleaned = oldVal.replace(/[^0-9.]/g, '');

                    /* 2) الاحتفاظ بأول نقطة فقط ومسح البقية */
                    const firstDot = cleaned.indexOf('.');
                    if (firstDot !== -1) {
                        cleaned = cleaned.slice(0, firstDot + 1) +
                            cleaned.slice(firstDot + 1).replace(/\./g, '');
                    }

                    /* 3) تقسيم إلى جزء صحيح وعشرى */
                    const [rawInt = '', rawDec = ''] = cleaned.split('.');

                    /* 4) إضافة فواصل للجزء الصحيح */
                    const intPart = rawInt.replace(/^0+(?!$)/, ''); // أصفار زائدة
                    const intWithCommas = intPart.replace(/\B(?=(\d{3})+(?!\d))/g, ',');

                    /* 5) إعادة التجميع */
                    let formatted = intWithCommas;
                    if (firstDot !== -1) {
                        // لو المستخدم كتب نقطة ولم يكتب أرقام بعدها نحافظ على النقطة
                        formatted += '.' + rawDec;
                    }

                    this.value = formatted;

                    /* 6) إعادة المؤشر لموضعه الطبيعى */
                    const diff = formatted.length - oldVal.length;
                    this.setSelectionRange(oldPos + diff, oldPos + diff);
                });

            });
        }

        function cleanNumbersBeforeSubmit() {
            // الحقول ذات الأسماء المتكررة كمصفوفات (price[], row_sub_total[], qty[] ... الخ)
            // نفترض ان الفورم يحتوي على هذه الحقول، نمر عليها كلها
            document.querySelectorAll('input[name^="price"]').forEach(el => {
                if (el.value) {
                    el.value = el.value.replace(/,/g, '');
                }
            });
            document.querySelectorAll('input[name^="row_sub_total"]').forEach(el => {
                if (el.value) {
                    el.value = el.value.replace(/,/g, '');
                }
            });
            document.querySelectorAll('input[name^="qty"]').forEach(el => {
                if (el.value) {
                    el.value = el.value.replace(/,/g, '');
                }
            });

            document.querySelectorAll('input[name^="bounce"]').forEach(el => {
                if (el.value) {
                    el.value = el.value.replace(/,/g, '');
                }
            });

            // نفس الشيء للحقول الفردية:
            let singleFields = ['cash_amount_total', 'bank_amount_total', 'discount', 'sub_total',
                'tax', 'total',
                'deferend_amount'
            ];
            singleFields.forEach(id => {
                let el = document.getElementById(id);
                if (el && el.value) {
                    el.value = el.value.replace(/,/g, '');
                }
            });
        }

        function toggleSidebarBasedOnScreen() {
            if (window.innerWidth >= 768) {
                document.body.classList.add('sidenav-toggled');
            } else {
                document.body.classList.remove('sidenav-toggled');
            }
        }

        window.addEventListener('load', toggleSidebarBasedOnScreen);
        window.addEventListener('resize', toggleSidebarBasedOnScreen);


        function totalPrice() {
            const unformat = str => parseFloat(String(str).replace(/,/g, '')) || 0;
            const format = num => num.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
            let subTotal = 0;
            document.querySelectorAll('.row_sub_total').forEach(function(selector) {
                let rowSubTotal = unformat(selector.value) ||
                    0; // تحويل القيمة إلى رقم والتعامل مع القيم الفارغة
                subTotal += rowSubTotal; // جمع القيم
            });

            // تعيين القيمة النهائية مع التنسيق العشري
            let sub_total = unformat(subTotal); // تأكد من تحويله إلى رقم
            document.getElementById('sub_total').value = format(sub_total);

            let discount = unformat(document.getElementById('discount').value) || 0;
            let tax = $('#apply_tax').is(':checked') ? unformat(sub_total * 17 / 100) || 0 : 0;
            document.getElementById('tax').value = format(tax);

            let cash = unformat(document.getElementById('cash_amount_total').value) || 0;
            let bank = unformat(document.getElementById('bank_amount_total').value) || 0;

            let total = unformat(sub_total + tax - discount);
            document.getElementById('total').value = format(total);
            document.getElementById('deferend_amount').value = format(total - cash - bank);

            // 🔹 تأكد أن المقارنة مع رقم
            if (sub_total == 0) {
                document.getElementById('total').value = '';
                document.getElementById('deferend_amount').value = '0.00';
            }
            $('#total').trigger('change');
        }

        function totalDeferend() {
            const unformat = str => parseFloat(String(str).replace(/,/g, '')) || 0;
            const format = num => num.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
            let total = unformat($('#total').val());
            let cash = unformat($('#cash_amount_total').val());
            let bank = unformat($('#bank_amount_total').val());

            $('#deferend_amount').val(format(total - cash - bank))
        }

        // ✅ دالة التحقق من الكمية بعد تغيير الوحدة أو الكمية
        function checkQuantity(unitSelect, productId, qtyInput, qtyBounce, oldPrice) {
            $.ajax({
                url: '{{ route('product.checkQty') }}',
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                data: {
                    unit_id: unitSelect.val(),
                    product_id: productId,
                    qty: parseFloat(qtyInput.val().replace(/,/g, '')) + parseFloat(qtyBounce
                        .val().replace(
                            /,/g, '')),
                    stock_id: $('#stock_id').data('stock_id')
                }
            }).done(function(result) {
                if (!result.success) {
                    notif({
                        msg: result.message,
                        type: 'error',
                    });
                    resetSelect2(unitSelect, qtyInput, qtyBounce, oldPrice);
                }
            }).fail(function() {
                notif({
                    msg: '⚠️ حدث خطأ أثناء الاتصال بالسيرفر.',
                    type: 'error',
                });
            });
        }

        function resetSelect2(unitSelect, qtyInput, qtyBounce, oldPrice) {
            let firstOption = unitSelect.find('option:first').val();
            unitSelect.val(firstOption).trigger('change.select2'); // إعادة تعيين الـ select
            qtyInput.val(1); // إعادة تعيين الكمية إلى 1
            qtyBounce.val(0);
            unitSelect.closest('tr').find('.price').val(parseFloat(oldPrice).toFixed(2));
            unitSelect.closest('tr').find('.row_sub_total').val((parseFloat(oldPrice) * 1).toFixed(2));
            totalPrice();
        }

        function updateProductQty(deletedProducts) {
            if (deletedProducts.length > 0) {
                $.ajax({
                    url: '{{ route('sale_invoice.updateQty') }}',
                    type: "POST",
                    data: {
                        deleted_products: deletedProducts,
                        _token: '{{ csrf_token() }}',
                        stock_id: $('#stock_id').data('stock_id')
                    },
                    success: function(response) {
                        deletedProducts = []; // مسح المصفوفة بعد الحفظ
                    },
                });
            }
        }
    </script>

    <script>
        (function() {
            var customerRepresentativeMap = @json($customerRepresentativeMap ?? []);

            function applyRepresentativePrefill() {
                var customerId = $('#customer_id').val();
                var repId = customerRepresentativeMap[customerId];

                if (repId) {
                    $('#representative_id').val(String(repId)).trigger('change');
                }
            }

            $(document).ready(function() {
                $('#customer_id').on('change', applyRepresentativePrefill);

                if ($('#customer_id').val()) {
                    applyRepresentativePrefill();
                }
            });
        })();
    </script>

    @include('invoices.partials.items-scroll-js')