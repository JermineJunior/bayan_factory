@extends('layouts.app')
@section('css')
    <!-- Internal Data table css -->
@endsection
<link rel="stylesheet" href="{{ asset('assets/plugins/select2/css/select2.min.css') }}" rel="stylesheet">
@section('page-header')
    <!-- breadcrumb -->
    <div class="breadcrumb-header justify-content-between">
        <div class="my-auto">
            <div class="d-flex">
                <h5 class="content-title mb-0 my-auto">إدارة المنتجات </h5>
                <span class="text-muted mt-1 tx-13 mr-2 mb-0">/ تعديل منتج</span>
            </div>
        </div>
    </div>
    <!-- breadcrumb -->
@endsection

@section('content')
    <div class="row row-sm">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header pb-0">
                    @if ($errors->any())
                        <div class="alert alert-outline-danger" role="alert">
                            <button aria-label="Close" class="close" data-dismiss="alert" type="button">
                                <span aria-hidden="true">&times;</span>
                            </button>
                            @foreach ($errors->all() as $error)
                                <strong>خطأ!</strong> {{ $error }}
                            @endforeach
                        </div>
                    @endif
                    @if (session()->has('success_created'))
                        <script>
                            window.onload = function() {
                                notif({
                                    msg: "تم حفظ البيانات بنجاح",
                                    type: "success"
                                });
                            };
                        </script>
                    @endif
                </div>
                <div class="card-body">
                    <form id="productForm" action="{{ route('product.update', $product->id) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="row">
                            <!-- Barcode -->
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label for="barcode">باركود المنتج</label>
                                    <input type="text" name="barcode" id="barcode" class="form-control"
                                        value="{{ $product->barcode }}" placeholder="ادخل باركود المنتج" autocomplete="off">
                                </div>
                            </div>
                            <!-- Name -->
                            <div class="col-md-4">
                                <div class="form-group">
                                    <span class="tx-danger">*</span><label for="name">اسم المنتج</label>
                                    <input type="text" name="name" id="name" class="form-control"
                                        value="{{ $product->name }}" placeholder="ادخل اسم المنتج" autocomplete="off">
                                </div>
                            </div>
                            <div class="col-md-4" style="display: none">
                                <div class="form-group">
                                    <label for="name_en">الاسم العلمي للمنتج</label>
                                    <input type="text" name="name_en" id="name_en" class="form-control"
                                        value="{{ $product->name_en }}" placeholder="ادخل اسم المنتج" autocomplete="off">
                                </div>
                            </div>
                            <!-- Category -->
                            <div class="col-md-2">
                                <div class="form-group">
                                    <span class="tx-danger">*</span><label for="category_id"> التصنيفات </label>
                                    <select class="form-control" name="category_id" id="category_id">
                                        @foreach ($categories as $category)
                                            <option {{ $product->category_id == $category->id ? 'selected' : '' }}
                                                value="{{ $category->id }}">{{ $category->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <!-- Product Type -->
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="product_type_id">نوع المنتج</label>
                                    <select class="form-control" name="product_type_id" id="product_type_id">
                                        <option value="">بدون نوع</option>
                                        @foreach ($productTypes->where('category_id', 2) as $productType)
                                            <option value="{{ $productType->id }}"
                                                {{ old('product_type_id', $product->product_type_id) == $productType->id ? 'selected' : '' }}>
                                                {{ $productType->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <!-- Reorder Level -->
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="reorder_level">إعادة الطلب </label>
                                    <div class="input-group">
                                        <input type="number" name="reorder_level" id="reorder_level" class="form-control"
                                            value="{{ $reorder_level }}" style="flex: 2" placeholder="ادخل اعادة حد الطلب">
                                        <select name="unit_reorder_level" id="unit_reorder_level" class="form-control"
                                            style="flex: 1">
                                            @foreach ($units as $unit)
                                                <option {{ $product->unit_reorder_level == $unit->id ? 'selected' : '' }}
                                                    value="{{ $unit->id }}">{{ $unit->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <!-- Expire Date -->
                            <div class="col-md-4" style="display: none">
                                <div class="form-group">
                                    <label for="expire_date">تاريخ انتهاء الصلاحية </label>
                                    <input type="date" name="expire_date" id="expire_date" class="form-control"
                                        value="{{ $product->expire_date }}">
                                </div>
                            </div>
                            <!-- Units Section -->
                            <div id="unit-rows" class="col-12">
                                <br>
                                <br>
                                <br>
                                <div class=" mb-3">
                                    @foreach ($product->units as $item)
                                        <div class="unit-row mb-3">
                                            <div class="row align-items-end">
                                                <div class="col-md-2">
                                                    <label for="unit_id_[0]" class="form-label">الوحدة</label>
                                                    <select name="units[0][unit_id]" id="unit_id_[0]"
                                                        class="form-control product_unit">
                                                        @foreach ($units as $unit)
                                                            <option @if ($product->unit_reorder_level == $unit->id)
                                                                @selected(true)
                                                            @endif
                                                                value="{{ $unit->id }}">{{ $unit->name }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>

                                                <div class="col-md-2">
                                                    <label for="price_usd_[0]" class="form-label">سعر البيع
                                                        (دولار)
                                                    </label>
                                                    <input type="text" name="units[0][price_usd]" id="price_usd_[0]"
                                                        class="form-control product_price_usd"
                                                        placeholder="ادخل السعر بالدولار"
                                                        value="{{ number_format($item->pivot->price_usd ?? 0) }}">
                                                </div>

                                                <div class="col-md-2">
                                                    <label for="price_purchase_usd_[0]" class="form-label">سعر
                                                        الشراء (دولار)</label>
                                                    <input type="text" name="units[0][price_purchase_usd]"
                                                        id="price_purchase_usd_[0]"
                                                        class="form-control product_price_purchase_usd"
                                                        value="{{ number_format($item->pivot->price_purchase_usd ?? 0) }}"
                                                        placeholder="ادخل السعر بالدولار">
                                                </div>

                                                <div class="col-md-2">
                                                    <label for="price_purchase_[0]" class="form-label">سعر الشراء
                                                        (جنيه)</label>
                                                    <input type="text" name="units[0][price_purchase]"
                                                        id="price_purchase_0" class="form-control product_price_purchase"
                                                        value="{{ number_format($item->pivot->price_purchase ?? 0) }}"
                                                        placeholder="ادخل السعر بالجنيه">
                                                </div>                                                

                                                <div class="col-md-2">
                                                    <label for="price_[0]" class="form-label">سعر البيع او الاستهلاك
                                                        (جنيه)</label>
                                                    <input type="text" name="units[0][price]" id="price_0"
                                                        class="form-control product_price"
                                                        value="{{ number_format($item->pivot->price ?? 0) }}"
                                                        placeholder="ادخل السعر بالجنيه">
                                                </div>

            

                                                <!-- المعامل + الزر -->
                                                <div class="col-md-2">
                                                    <label for="conversion_factor_[0]" class="form-label">معامل
                                                        الوحدة</label>
                                                    <div class="d-flex gap-2">
                                                        <input type="text" name="units[0][conversion_factor]"
                                                            id="conversion_factor_[0]"
                                                            class="form-control product_conversion_factor"
                                                            value="{{ number_format($item->pivot->conversion_factor ?? 0) }}"
                                                            placeholder="كم تساوي"
                                                            {{ $loop->index == 0 ? 'readonly' : '' }}>
                                                        @if ($loop->index != 0)
                                                            <button type="button" class="btn btn-danger remove-unit-row"
                                                                title="حذف"><i class="fa fa-trash"></i></button>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                            <div class="col-12">
                                <button type="button" id="add-unit-row" class="btn btn-secondary mb-3">إضافة
                                    وحدة</button>
                            </div>
                            <!-- Submit Button -->
                            <div class="col-12 text-center">
                                <button type="submit" class="btn btn-primary">حفظ</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <script src="{{ URL::asset('assets/plugins/form_validation/jquery.form.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/form_validation/jquery.validate.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/form_validation/additional-methods.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/form_validation/messages_ar.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/select2/js/select2.min.js') }}"></script>

    <script>
        $(document).ready(function() {
            $('select').select2();
            let unitIndex = $('.unit-row').children().length;

            const productTypes = {!! $productTypes->map(fn($type) => [
                'id' => $type->id,
                'name' => $type->name,
                'category_id' => (string) $type->category_id,
            ])->values()->toJson() !!};

            function loadProductTypes(categoryId, selectedId) {
                const $select = $('#product_type_id');

                $select.empty().append(new Option('بدون نوع', ''));

                productTypes.forEach(function(productType) {
                    if (productType.category_id === String(categoryId)) {
                        const isSelected = String(productType.id) === String(selectedId);
                        $select.append(new Option(productType.name, productType.id, false, isSelected));
                    }
                });

                $select.trigger('change.select2');
            }

            $('#category_id').on('change', function() {
                loadProductTypes($(this).val(), null);
            });

            loadProductTypes($('#category_id').val(), '{{ old('product_type_id', $product->product_type_id) }}');

            // إضافة صف جديد للوحدات
            $('#add-unit-row').click(function() {
                let unitRow = `<div class="unit-row mb-3">
                                    <div class="row align-items-end">
                                        <div class="col-md-2">
                                            <label for="unit_id_${unitIndex}" class="form-label">الوحدة</label>
                                            <select name="units[${unitIndex}][unit_id]" id="unit_id_${unitIndex}" class="form-control product_unit" required>
                                                @foreach ($units as $unit)
                                                    <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div class="col-md-2">
                                            <label for="price_usd_${unitIndex}" class="form-label">سعر البيع (دولار)</label>
                                            <input type="text" name="units[${unitIndex}][price_usd]" id="price_usd_${unitIndex}" class="form-control product_price_usd"  placeholder="ادخل السعر بالدولار">
                                        </div>

                                        <div class="col-md-2">
                                            <label for="price_purchase_usd_${unitIndex}" class="form-label">سعر الشراء (دولار)</label>
                                            <input type="text" name="units[${unitIndex}][price_purchase_usd]" id="price_purchase_usd_${unitIndex}" class="form-control product_price_purchase_usd"  placeholder="ادخل السعر بالدولار">
                                        </div>

                                        <div class="col-md-2">
                                            <label for="price_${unitIndex}" class="form-label">سعر البيع (جنيه)</label>
                                            <input type="text" name="units[${unitIndex}][price]" id="price_${unitIndex}" class="form-control product_price"  placeholder="ادخل السعر بالجنيه">
                                        </div>

                                        <div class="col-md-2">
                                            <label for="price_purchase_${unitIndex}" class="form-label">سعر الشراء (جنيه)</label>
                                            <input type="text" name="units[${unitIndex}][price_purchase]" id="price_purchase_${unitIndex}" class="form-control product_price_purchase"  placeholder="ادخل السعر بالجنيه">
                                        </div>

                                        <!-- المعامل + الزر -->
                                        <div class="col-md-2">
                                            <label for="conversion_factor_${unitIndex}" class="form-label">معامل الوحدة</label>
                                            <div class="d-flex gap-2">
                                                <input type="text" name="units[${unitIndex}][conversion_factor]" id="conversion_factor_${unitIndex}" class="form-control product_conversion_factor" required placeholder="كم تساوي">
                                                <button type="button" class="btn btn-danger remove-unit-row" title="حذف"><i class="fa fa-trash"></i></button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            `;

                $('#unit-rows').append(unitRow);

                $(`#unit_id_${unitIndex}`).select2();

                // إضافة قواعد التحقق للحقول الجديدة
                $(`#unit_id_${unitIndex}`).rules('add', {
                    required: true,
                    messages: {
                        required: "يرجى اختيار الوحدة"
                    }
                });

                // $(`#price_${unitIndex}`).rules('add', {
                //     required: true,
                //     number: true,
                //     messages: {
                //         required: "يرجى إدخال سعر البيع الوحدة",
                //         number: "يجب أن يكون سعر البيع عددًا"
                //     }
                // });

                // $(`#price_purchase_${unitIndex}`).rules('add', {
                //     required: true,
                //     number: true,
                //     messages: {
                //         required: "يرجى إدخال سعر الشراء الوحدة",
                //         number: "يجب أن يكون سعر الشراء عددًا"
                //     }
                // });

                $(`#conversion_factor_${unitIndex}`).rules('add', {
                    required: true,
                    number: true,
                    messages: {
                        required: "يرجى إدخال عامل التحويل",
                        number: "يجب أن يكون عامل التحويل عددًا"
                    }
                });
                attachCommaFormatter(`#price_usd_${unitIndex}`);
                attachCommaFormatter(`#price_purchase_usd_${unitIndex}`);
                attachCommaFormatter(`#price_${unitIndex}`);
                attachCommaFormatter(`#price_purchase_${unitIndex}`);
                attachCommaFormatter(`#conversion_factor_${unitIndex}`);
                unitIndex++;
            });

            // إزالة سف الوحدات عند الضغط على زر "حذف"
            $(document).on('click', '.remove-unit-row', function() {
                $(this).closest('.unit-row').remove();
            });

            // تفعيل التحقق من صحة النموذج
            $('#productForm').validate({
                rules: {
                    barcode: {
                        uniqueBarcode: true // قاعدة التحقق المخصصة الباركود
                    },
                    name: {
                        required: true,
                        uniqueName: true // قاعدة التحقق المخصصة للاسم
                    },
                    //name_en: {
                    //    uniqueNameEn: true // قاعدة التحقق المخصصة للاسم العلمي
                    //},
                    category_id: {
                        required: true
                    },
                    reorder_level: {
                        number: true
                    },
                    // 'units[0][unit_id]': {
                    //     required: true,
                    // },
                    // 'units[0][price]': {
                    //     required: true,
                    // },
                    // 'units[0][price_purchase]': {
                    //     required: true,
                    // },
                    // 'units[0][conversion_factor]': {
                    //     required: true,
                    // },
                    // 'stocks[0][quantity]': {
                    //     required: true,
                    // },
                },
                messages: {
                    barcode: {
                        uniqueBarcode: "هذا الباركود موجود بالفعل في النظام"
                    },
                    name: {
                        required: "يرجى إدخال اسم المنتج",
                        uniqueName: "اسم المنتج موجود بالفعل في النظام"
                    },
                    name_en: {
                        uniqueNameEn: "الاسم العلمي للمنتج موجود بالفعل في النظام"
                    },
                    category_id: {
                        required: "يرجى اختيار شركة المنتج"
                    },
                    'stock_id[]': {
                        required: "يرجى اختيار مخزن المنتج"
                    },
                    purchase_price: {
                        number: "يجب أن يكون سعر الشراء رقمًا"
                    },
                    reorder_level: {
                        number: "يجب أن يكون مستوى إعادة الطلب رقمًا"
                    },
                    // 'units[0][unit_id]': {
                    //     required: 'يرجى اختيار الوحدة'
                    // },
                    // 'units[0][price]': {
                    //     required: 'يرجى ادخال سعر بيع الوحدة'
                    // },
                    // 'units[0][price_purchase]': {
                    //     required: 'يرجى ادخال سعر شراء الوحدة'
                    // },
                    // 'stocks[0][quantity]': {
                    //     required: 'يرجى ادخال الكمية للمخزن'
                    // }
                },
                errorPlacement: function(error, element) {
                    if (element.closest('.input-group').length) {
                        error.insertAfter(element.closest('.input-group'));
                    } else if (element.hasClass('select2-hidden-accessible')) {
                        // ✅ التعامل مع select2
                        error.insertAfter(element.next('.select2'));
                    } else if (element.closest('.d-flex').length) {
                        // ✅ لو داخل div فيه d-flex (زي معامل الوحدة)
                        error.insertAfter(element.closest('.d-flex'));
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
                }
            });


            function addValidationRules() {
                $('select.product_unit').each(function() {
                    $(this).rules("add", {
                        required: true,
                        messages: {
                            required: "يرجى اختيار وحدة المنتج."
                        }
                    });
                });

                // $('input.product_price').each(function() {
                //     $(this).rules("add", {
                //         required: true,
                //         number: true,
                //         messages: {
                //             required: "يرجى إدخال سعر البيع المنتج.",
                //             number: "يجب أن يكون السعر رقمًا."
                //         }
                //     });
                // });

                // $('input.product_price_purchase').each(function() {
                //     $(this).rules("add", {
                //         required: true,
                //         number: true,
                //         messages: {
                //             required: "يرجى إدخال سعر الشراء المنتج.",
                //             number: "يجب أن يكون السعر رقمًا."
                //         }
                //     });
                // });

                $('input.product_conversion_factor').each(function() {
                    $(this).rules("add", {
                        required: true,
                        number: true,
                        messages: {
                            required: "يرجى إدخال عامل التحويل.",
                            number: "يجب أن تكون عامل التحويل رقمًا."
                        }
                    });
                });
            }

            // تطبيق القواعد عند تحميل الصفحة
            addValidationRules();


            // التحقق عند الإرسال
            $("#productForm").on("submit", function(e) {
                if (!$("#productForm").valid()) {
                    e.preventDefault();
                }
            });

            // إضافة قاعدة التحقق الفريدة للباركود باستخدام AJAX
            $.validator.addMethod("uniqueBarcode", function(value, element) {
                let isValid = false;
                $.ajax({
                    url: '{{ route('product.checkBarcode') }}', // مسار التحقق من الباركود
                    data: {
                        barcode: value,
                        id: {{ $product->id }}
                    },
                    type: 'GET',
                    async: false, // تأكد من أن التحقق يتم بشكل متزامن
                    success: function(response) {
                        isValid = response.isUnique; // إذا كانت النتيجة صحيحة (فريد)
                    }
                });
                return isValid;
            }, "هذا الباركود موجود بالفعل في النظام.");

            // إضافة قاعدة التحقق الفريدة للاسم باستخدام AJAX
            $.validator.addMethod("uniqueName", function(value, element) {
                var isValid = false;
                $.ajax({
                    url: '{{ route('product.checkName') }}', // مسار التحقق من الاسم
                    data: {
                        name: value,
                        id: {{ $product->id }}
                    },
                    type: 'GET',
                    async: false, // تأكد من أن التحقق يتم بشكل متزامن
                    success: function(response) {
                        isValid = response.isUnique; // إذا كانت النتيجة صحيحة (فريد)
                    }
                });
                return isValid;
            }, "اسم المنتج موجود بالفعل في النظام.");

            $.validator.addMethod("uniqueNameEn", function(value, element) {
                var isValid = false;
                $.ajax({
                    url: '{{ route('product.checkNameEn') }}', // مسار التحقق من الاسم
                    data: {
                        name_en: value,
                        id: {{ $product->id }}
                    },
                    type: 'GET',
                    async: false, // تأكد من أن التحقق يتم بشكل متزامن
                    success: function(response) {
                        isValid = response.isUnique; // إذا كانت النتيجة صحيحة (فريد)
                    }
                });
                return isValid;
            }, "الاسم العملي للمنتج موجود بالفعل في النظام.");


            // إضافة قاعدة التحقق المخصصة لتاريخ اليوم أو بعده
            $.validator.addMethod("after_or_equal_today", function(value, element) {
                var today = new Date();
                today.setHours(0, 0, 0, 0); // إزالة الوقت لضمان مقارنة صحيحة

                var date = new Date(value);
                date.setHours(0, 0, 0, 0); // إزالة الوقت من التاريخ المدخل

                return date >= today; // السماح بتاريخ اليوم أو الأيام القادمة فقط
            }, "يجب أن يكون تاريخ انتهاء الصلاحية اليوم أو بعده.");

            document.getElementById('productForm').addEventListener('submit', function(e) {
                cleanNumbersBeforeSubmit();
            });

            attachCommaFormatter('.product_price_usd');
            attachCommaFormatter('.product_price_purchase_usd');
            attachCommaFormatter('.product_price');
            attachCommaFormatter('.product_price_purchase');
            attachCommaFormatter('.product_conversion_factor');

            // تنسيق الأرقام بفاصلة آلاف
            function formatNumber(num) {
                return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
            }

            const usdCurrencyId = @json($usdCurrencyId);
            const exchangeRateLookupUrl = "{{ route('exchange-rate.lookup') }}";
            let dollarRateRequest = null;

            function todayDate() {
                const today = new Date();
                return [
                    today.getFullYear(),
                    String(today.getMonth() + 1).padStart(2, '0'),
                    String(today.getDate()).padStart(2, '0')
                ].join('-');
            }

            function getDollarRate(callback) {
                if (!usdCurrencyId) {
                    console.error("لم يتم العثور على عملة الدولار");
                    return;
                }

                if (dollarRateRequest) {
                    dollarRateRequest.done(function(response) {
                        applyDollarRate(response, callback);
                    });
                    return;
                }

                dollarRateRequest = $.ajax({
                    url: exchangeRateLookupUrl,
                    method: "GET",
                    dataType: "json",
                    data: {
                        currency_id: usdCurrencyId,
                        date: todayDate()
                    }
                });

                dollarRateRequest.done(function(response) {
                    applyDollarRate(response, callback);
                }).fail(function() {
                    dollarRateRequest = null;
                    console.error("فشل في جلب سعر الدولار");
                });
            }

            function applyDollarRate(response, callback) {
                if (response.rate === null || response.rate === undefined) {
                    console.error("لا يوجد سعر صرف للدولار حتى تاريخ اليوم");
                    return;
                }

                callback(parseFloat(response.rate) || 0);
            }

            // سعر البيع بالدولار → تحويل للجنيه
            $(document).on('input', '.product_price_usd', function() {
                const value = parseFloat($(this).val().replace(/,/g, '')) || 0;
                const id = $(this).attr('id');
                const unitIndex = id.match(/\d+/)?.[0] || 0;
                const priceField = $(`#price_${unitIndex}`);

                getDollarRate(function(dollarRate) {
                    const result = value * dollarRate;
                    priceField.val(formatNumber(result));
                });
            });

            // سعر الشراء بالدولار → تحويل للجنيه
            $(document).on('input', '.product_price_purchase_usd', function() {
                const value = parseFloat($(this).val().replace(/,/g, '')) || 0;
                const id = $(this).attr('id');
                const unitIndex = id.match(/\d+/)?.[0] || 0;
                const pricePurchaseField = $(`#price_purchase_${unitIndex}`);

                getDollarRate(function(dollarRate) {
                    const result = value * dollarRate;
                    pricePurchaseField.val(formatNumber(result));
                });
            });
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
            document.querySelectorAll('.product_price_usd').forEach(el => {
                if (el.value) {
                    el.value = el.value.replace(/,/g, '');
                }
            });
            document.querySelectorAll('.product_price_purchase_usd').forEach(el => {
                if (el.value) {
                    el.value = el.value.replace(/,/g, '');
                }
            });
            document.querySelectorAll('.product_price').forEach(el => {
                if (el.value) {
                    el.value = el.value.replace(/,/g, '');
                }
            });
            document.querySelectorAll('.product_price_purchase').forEach(el => {
                if (el.value) {
                    el.value = el.value.replace(/,/g, '');
                }
            });
            document.querySelectorAll('.product_conversion_factor').forEach(el => {
                if (el.value) {
                    el.value = el.value.replace(/,/g, '');
                }
            });
        }
    </script>
@endsection
