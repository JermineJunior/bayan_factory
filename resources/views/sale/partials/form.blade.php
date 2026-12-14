    @php
        $isEdit = isset($sale_invoice) && $sale_invoice;
        $formAction = $isEdit ? route('sale_invoice.update', $sale_invoice->id) : route('sale_invoice.store');
        $formInvoiceNumber = $isEdit ? $sale_invoice->invoice_number : $invoice_number;
        $formInvoiceDate = $isEdit ? $sale_invoice->invoice_date : \Carbon\Carbon::now()->toDateString();
        $formCurrencyId = $isEdit ? $sale_invoice->currency_id : $baseCurrency?->id;
        $formRate = $isEdit ? \App\Models\ExchangeRate::formatRate($sale_invoice->exchange_rate, false) : null;
        $heroEyebrow = $isEdit ? 'فواتير المبيعات' : 'نقطة بيع / مبيعات';
        $heroTitle = $isEdit ? 'تعديل فاتورة مبيعات' : 'فاتورة مبيعات جديدة';
        $heroSubtitle = $isEdit
            ? 'حدّث بيانات الفاتورة والأصناف ثم راجع الإجماليات قبل حفظ التعديلات.'
            : 'أدخل بيانات العميل، أضف الأصناف من القائمة، ثم راجع الإجماليات وبيانات الدفع قبل حفظ الفاتورة.';
    @endphp
    <div class="invoice-page-shell sale-create-shell">
        <form id="invoiceForm" action="{{ $formAction }}" method="POST">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif
            @include('invoices.partials.hero', [
                'eyebrow' => $heroEyebrow,
                'title' => $heroTitle,
                'subtitle' => $heroSubtitle,
            ])
            <div class="row">
            <div class="col-12 col-xl-12">
                <div class="card section-card invoice-meta-card mb-3">
                    <div class="card-header">
                        <div class="section-heading">
                            <span class="section-icon"><i class="fa fa-file-text-o"></i></span>
                            <div>
                                <h6>بيانات الفاتورة</h6>
                                <small>المعلومات الأساسية وبيانات العميل</small>
                            </div>
                        </div>
                        @if ($errors->any())
                            <div class="alert alert-outline-danger" role="alert">
                                <button aria-label="Close" class="close" data-dismiss="alert" type="button">
                                    <span aria-hidden="true">&times;</span></button>
                                @foreach ($errors->all() as $error)
                                    <strong>خطأ!</strong> {{ $error }} <br />
                                @endforeach
                            </div>
                        @endif
                        @if (session('error'))
                            <div class="alert alert-danger">
                                {{ session('error') }}
                            </div>
                        @endif

                        @if (session()->has('error'))
                            <div class="alert alert-danger">
                                {{ session('error') }}
                            </div>
                        @endif

                        @if (session()->has('success_created'))
                            <script>
                                window.onload = function() {
                                    notif({
                                        msg: " تم حفط البيانات بنجاح",
                                        type: "success"
                                    })
                                }
                            </script>
                        @endif

                        @if (session()->has('success_updated'))
                            <script>
                                window.onload = function() {
                                    notif({
                                        msg: " تم تحديث البيانات بنجاح",
                                        type: "success"
                                    })
                                }
                            </script>
                        @endif
                        @if (session()->has('success_deleted'))
                            <script>
                                window.onload = function() {
                                    notif({
                                        msg: " تم حذف البيانات بنجاح",
                                        type: "success"
                                    })
                                }
                            </script>
                        @endif
                        {{-- <p class="tx-12 tx-gray-500 mb-2">Example of Valex Simple Table. <a href="">Learn more</a></p>  --}}
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-xl-3 col-md-6">
                                <div class="form-group">
                                    <label for="invoice_date">تاريخ الفاتورة <span class="required">*</span></label>
                                    <input type="date" name="invoice_date" id="invoice_date" class="form-control entry-date"
                                        value="{{ old('invoice_date', $formInvoiceDate) }}">
                                </div>
                            </div>
                            <div class="col-xl-3 col-md-6">
                                <div class="form-group">
                                    <label for="currency_id">العملة <span class="required">*</span></label>
                                    <select name="currency_id" id="currency_id" class="form-control currency-select" required>
                                        @foreach ($currencies as $currency)
                                            <option value="{{ $currency->id }}"
                                                data-is-base="{{ $currency->is_base ? 1 : 0 }}"
                                                data-decimals="{{ $currency->decimals }}"
                                                data-symbol="{{ $currency->symbol ?: $currency->code }}"
                                                {{ (string) old('currency_id', $formCurrencyId) === (string) $currency->id ? 'selected' : '' }}>
                                                {{ $currency->name_ar }} ({{ $currency->code }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-xl-3 col-md-6">
                                <div class="form-group">
                                    <label for="exchange_rate">سعر الصرف</label>
                                    <input type="text" class="form-control rate-input"
                                        value="{{ old('exchange_rate', $formRate) }}" readonly>
                                </div>
                            </div>
                            <div class="col-xl-3 col-md-6">
                                <div class="form-group">
                                    <label for="invoice_number">رقم الفاتورة</label>
                                    <input type="text" name="invoice_number" id="invoice_number" class="form-control"
                                        value="{{ old('invoice_number', $formInvoiceNumber) }}" readonly>
                                </div>
                            </div>
                            <div class="col-xl-3 col-md-6">
                                <div class="form-group">
                                    <label for="stock_id">المخزن <span class="required">*</span></label>
                                    <select name="stock_id" id="stock_id" class="form-control"
                                        @if ($isEdit) data-stock_id="{{ $sale_invoice->stock_id }}" @endif>
                                        @foreach ($stocks as $stock)
                                            <option value="{{ $stock->id }}"
                                                {{ (string) old('stock_id', $isEdit ? $sale_invoice->stock_id : '') === (string) $stock->id ? 'selected' : '' }}>
                                                {{ $stock->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-xl-3 col-md-6">
                                <div class="form-group">
                                    <label for="customer_id">العميل <span class="required">*</span></label>
                                    <div class="entity-field">
                                        <div class="flex-grow-1">
                                            <select name="customer_id" id="customer_id" class="form-control select2">
                                                <option value="">-- اختر اسم العميل --</option>
                                                @foreach ($customers as $customer)
                                                    <option value="{{ $customer->id }}"
                                                        {{ (string) old('customer_id', $isEdit ? $sale_invoice->customer_id : '') === (string) $customer->id ? 'selected' : '' }}>
                                                        {{ $customer->tree4_name }}
                                                    </option>
                                                @endforeach
                                            </select>

                                            @error('customer_id')
                                                <span class="text-danger small">{{ $message }}</span>
                                            @enderror
                                        </div>
                                        <a class="modal-effect btn btn-outline-primary add-entity-btn" data-target="#customerModal"
                                            data-toggle="modal" href="#customerModal" data-id=""
                                            title="اضافة عميل جديد">
                                            <i class="fa fa-plus"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <div class="col-xl-3 col-md-6">
                                <div class="form-group">
                                    <label for="representative_id">المندوب</label>
                                    <div class="entity-field">
                                        <select name="representative_id" id="representative_id" class="form-control select2">
                                            <option value="">اختر اسم المندوب </option>
                                            @foreach ($representatives as $representative)
                                                <option value="{{ $representative->id }}"
                                                    {{ (string) old('representative_id', $isEdit ? $sale_invoice->representative_id : '') === (string) $representative->id ? 'selected' : '' }}>
                                                    {{ $representative->tree4_name }}</option>
                                            @endforeach
                                        </select>
                                        <a class="modal-effect btn btn-outline-primary add-entity-btn" data-target="#representativeModal"
                                            data-toggle="modal" href="#representativeModal" data-id=""
                                            title="اضافة مندوب جديد">
                                            <i class="fa fa-plus"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <div class="col-xl-2 col-md-6">
                                <div class="form-group">
                                    <label for="recipient_name">المستلم</label>
                                    <input type="text" name="recipient_name" id="recipient_name" class="form-control"
                                        value="{{ old('recipient_name', $isEdit ? $sale_invoice->recipient_name : '') }}">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-xl-4 mb-3 mb-xl-0">
                <div class="card section-card products-card h-100">
                    <div class="card-header">
                        <div class="section-heading">
                            <span class="section-icon"><i class="fa fa-cubes"></i></span>
                            <div>
                                <h6>البحث عن المنتجات</h6>
                                <small>اختر صنفاً لإضافته إلى الفاتورة</small>
                            </div>
                        </div>
                        <span class="badge-soft">{{ count($products) }} منتج</span>
                    </div>
                    <div class="card-body">
                        <div class="product-search-wrap">
                            <div class="search-box">
                                <i class="fa fa-search"></i>
                                <input type="text" name="search" id="search" class="form-control search"
                                    placeholder="ابحث باسم المنتج..." autocomplete="off">
                            </div>
                            <input type="text" id="add-product" class="form-control" style="display: none"
                                placeholder="قم بالبحث عن طريق الباركود أو اسم المنتج">
                        </div>
                        <div class="table-responsive product-list">
                            <table class="table table-hover" id="product-search-table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>المنتج</th>
                                        <th>المتوفر</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody id="body_search">
                                    @foreach ($products as $product)
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td>{{ $product->name }}</td>
                                            <td>{{ $product->available ?? $product->convertQuantity($product->stocks->sum('pivot.quantity')) }}</td>
                                            <td class="text-center">
                                                <a href="#" class="btn btn-primary btn-add-invoice"
                                                    data-id="{{ $product->id }}" title="إضافة إلى الفاتورة">
                                                    <i class="fa fa-plus"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-xl-8">
                <div class="card section-card items-card h-100">
                    <div class="card-header">
                        <div class="section-heading">
                            <span class="section-icon"><i class="fa fa-shopping-cart"></i></span>
                            <div>
                                <h6>أصناف الفاتورة</h6>
                                <small>راجع الكميات والأسعار وعدّلها قبل الحفظ</small>
                            </div>
                        </div>
                        <span class="badge-soft">الأسعار قابلة للتعديل</span>
                    </div>
                    <div class="card-body">
                        <div class="items-toolbar">
                            <div id="error-message" class="error-message"></div>
                        </div>
                        <div class="content-info">
                            <div class="table-responsive">
                                <table class="table items-table">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>الاسم</th>
                                            <th>الوحدة</th>
                                            <th>الكمية</th>
                                            <th>البونص</th>
                                            <th>السعر</th>
                                            <th>الإجمالي</th>
                                            <th>حذف</th>
                                        </tr>
                                    </thead>
                                    <tbody id="product-rows">
                                        @if ($isEdit)
                                            @foreach ($sale_invoice->details as $item)
                                                <tr data-existing="1">
                                                    <td>{{ $loop->iteration }}</td>
                                                    <td>
                                                        <input type="text" id="product_name_{{ $loop->iteration }}"
                                                            name="product_name[{{ $loop->iteration }}]"
                                                            class="form-control product_name"
                                                            value="{{ $item->product->name }}" readonly>
                                                        <input type="hidden" id="product_id_{{ $loop->iteration }}"
                                                            name="product_id[{{ $loop->iteration }}]" class="product_id"
                                                            value="{{ $item->product_id }}">
                                                    </td>
                                                    <td>
                                                        <select id="unit_id_{{ $loop->iteration }}"
                                                            class="form-control unit_id"
                                                            name="unit_id[{{ $loop->iteration }}]"
                                                            data-product-id="{{ $item->product_id }}"
                                                            data-unit_id="{{ $item->unit_id }}">
                                                            @foreach ($item->product->units as $unit)
                                                                <option value="{{ $unit->pivot->unit_id }}"
                                                                    {{ $item->unit_id == $unit->pivot->unit_id ? 'selected' : '' }}>
                                                                    {{ $unit->name }}</option>
                                                            @endforeach
                                                        </select>
                                                    </td>
                                                    <td>
                                                        <input type="text" id="qty_{{ $loop->iteration }}"
                                                            class="form-control qty"
                                                            name="qty[{{ $loop->iteration }}]"
                                                            value="{{ number_format($item->qty) }}"
                                                            data-id="{{ $loop->iteration }}"
                                                            data-qty="{{ $item->qty }}">
                                                    </td>
                                                    <td>
                                                        <input type="text" id="bounce_{{ $loop->iteration }}"
                                                            class="form-control bounce"
                                                            name="bounce[{{ $loop->iteration }}]"
                                                            value="{{ number_format($item->bounce) }}"
                                                            data-id="{{ $loop->iteration }}"
                                                            data-bounce="{{ $item->bounce }}">
                                                    </td>
                                                    <td>
                                                        <input type="text" id="price_{{ $loop->iteration }}"
                                                            class="form-control price"
                                                            name="price[{{ $loop->iteration }}]"
                                                            data-id="{{ $loop->iteration }}"
                                                            value="{{ number_format($item->price, 2) }}">
                                                    </td>
                                                    <td>
                                                        <input type="text" id="row_sub_total_{{ $loop->iteration }}"
                                                            class="form-control row_sub_total"
                                                            name="row_sub_total[{{ $loop->iteration }}]"
                                                            data-id="{{ $loop->iteration }}"
                                                            value="{{ number_format($item->row_sub_total, 2) }}" readonly>
                                                    </td>
                                                    <td>
                                                        <button type="button" class="btn btn-danger remove-product"><i
                                                                class="fa fa-trash"></i></button>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        @endif
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="invoice-summary">
                            <div class="row">
                                <div class="col-xl-6 mb-3 mb-xl-0">
                                    <div class="summary-box">
                                        <h6 class="summary-title">ملخص الفاتورة</h6>
                                        <div class="summary-row">
                                            <label for="sub_total">الإجمالي قبل الضريبة</label>
                                            <input type="text" class="form-control sub_total text-left"
                                                id="sub_total" name="sub_total"
                                                value="{{ old('sub_total', $isEdit ? number_format($sale_invoice->sub_total_amount, 2) : '') }}" readonly>
                                        </div>
                                        <div class="summary-row">
                                            <label for="tax">
                                                قيمة الضريبة (17%)
                                                <span class="tax-toggle">
                                                    <input type="checkbox" name="tax_status" id="apply_tax"
                                                        {{ old('tax_status', $isEdit ? $sale_invoice->tax_status : false) ? 'checked' : '' }}>
                                                    تطبيق
                                                </span>
                                            </label>
                                            <input type="text" class="form-control tax input-sm text-left" id="tax" name="tax"
                                                value="{{ old('tax', $isEdit ? number_format($sale_invoice->tax_amount, 2) : '0.00') }}" readonly>
                                        </div>
                                        <div class="summary-row">
                                            <label for="discount">الخصم</label>
                                            <input type="text" class="form-control discount text-left"
                                                id="discount" name="discount"
                                                value="{{ old('discount', $isEdit ? number_format($sale_invoice->discount_amount, 2) : '0.00') }}">
                                        </div>
                                        <div class="summary-row total">
                                            <label for="total">الإجمالي النهائي</label>
                                            <input type="text" class="form-control total input-sm text-left"
                                                id="total" name="total"
                                                value="{{ old('total', $isEdit ? number_format($sale_invoice->total_amount, 2) : '') }}" readonly>
                                        </div>
                                        <div class="summary-row" id="total-original-row" style="display: none;">
                                            <label for="total_original_display">الإجمالي بالعملة المختارة</label>
                                            <input type="text" class="form-control input-sm text-left"
                                                id="total_original_display" readonly>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-xl-6">
                                    <div class="summary-box payment-box">
                                        <h6 class="summary-title">بيانات الدفع</h6>
                                        <div class="summary-row">
                                            <label for="cash_name">المدفوع كاش</label>
                                            <div class="payment-fields">
                                                <select name="cash_name" id="cash_name" class="form-control input-sm">
                                                    @foreach ($safes as $safe)
                                                        <option value="{{ $safe->id }}">{{ $safe->tree4_name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <input type="text" name="cash_amount_total" id="cash_amount_total"
                                                    class="form-control" placeholder="المبلغ نقداً"
                                                    value="{{ old('cash_amount_total', $isEdit && $sale_invoice->cash_amount_total != 0 ? number_format($sale_invoice->cash_amount_total, 2) : '') }}">
                                            </div>
                                        </div>
                                        <div class="summary-row">
                                            <label for="bank_name">المدفوع بالبنك</label>
                                            <div class="payment-fields">
                                                <select name="bank_name" id="bank_name" class="form-control text-left">
                                                    @foreach ($banks as $bank)
                                                        <option value="{{ $bank->id }}">{{ $bank->tree4_name }} -
                                                            {{ $bank->no_bank }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <input type="text" name="bank_amount_total" id="bank_amount_total"
                                                    class="form-control" placeholder="المبلغ بالبنك"
                                                    value="{{ old('bank_amount_total', $isEdit && $sale_invoice->bank_amount_total != 0 ? number_format($sale_invoice->bank_amount_total, 2) : '') }}">
                                            </div>
                                        </div>
                                        <div class="summary-row">
                                            <label for="process_no">رقم العملية للاشعار</label>
                                            <input type="number" name="process_no" id="process_no" class="form-control"
                                                min="0" placeholder="رقم العملية"
                                                value="{{ old('process_no', $isEdit ? $sale_invoice->process_no : '') }}">
                                        </div>
                                        <div class="summary-row total">
                                            <label for="deferend_amount">الآجل</label>
                                            <input type="text" name="deferend_amount" id="deferend_amount"
                                                class="form-control text-left"
                                                value="{{ old('deferend_amount', $isEdit ? number_format($sale_invoice->deferend_amount, 2) : '0.00') }}"
                                                placeholder="المبلغ بالآجل" readonly>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="invoice-actions">
                            <label class="preview-toggle">
                                <input type="checkbox" class="form-check-input" name="invoice_save_type">
                                <span>معاينة قبل الحفظ</span>
                            </label>
                            <div class="action-buttons">
                                <a href="javascript:history.back()" class="btn btn-outline-secondary">
                                    <i class="fa fa-arrow-right"></i>&nbsp;&nbsp;رجوع
                                </a>
                                <button type="submit" class="btn btn-primary" id="save-invoice">
                                    <i class="fa fa-save"></i>&nbsp;&nbsp;حفظ الفاتورة
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        </form>
    </div>

    <div class="modal" id="customerModal">
        <div class="modal-dialog" role="document">
            <div class="modal-content modal-content-demo">
                <div class="modal-header">
                    <h6 class="modal-title">إضافة عميل جديد </h6><button aria-label="Close" class="close"
                        data-dismiss="modal" type="button"><span aria-hidden="true">&times;</span></button>
                </div>
                <form id="addCustomer" action="#" method="post">
                    @csrf
                    <div class="modal-body">
                        <div class="form-group">
                            <span class="tx-danger">*</span><label for="exampleInputEmail1">إسم العميل </label>
                            <input type="text" name="name" id="name" class="form-control"
                                autocomplete="off">
                        </div>

                        <div class="form-group">
                            <label for="exampleInputEmail1">البريد الالكتروني للعميل
                            </label>
                            <input type="text" name="email" id="email" class="form-control"
                                autocomplete="off">
                        </div>

                        <div class="form-group">
                            <label for="exampleInputEmail1">رقم هاتف العميل </label>
                            <input type="number" name="phone" id="phone" class="form-control"
                                autocomplete="off">
                        </div>

                        <div class="form-group">
                            <label for="exampleInputEmail1">عنوان العميل </label>
                            <input type="text" name="address" id="address" class="form-control"
                                autocomplete="off">
                        </div>

                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-primary" id="btnAddCustomer">إضافة </button>
                        <button class="btn btn-secondary" data-dismiss="modal" type="button">إغلاق</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal" id="representativeModal">
        <div class="modal-dialog" role="document">
            <div class="modal-content modal-content-demo">
                <div class="modal-header">
                    <h6 class="modal-title">إضافة مندوب جديد </h6><button aria-label="Close" class="close"
                        data-dismiss="modal" type="button"><span aria-hidden="true">&times;</span></button>
                </div>
                <form id="addRepresentative" action="#" method="post">
                    @csrf
                    <div class="modal-body">
                        <div class="form-group">
                            <span class="tx-danger">*</span><label for="exampleInputEmail1">إسم المندوب </label>
                            <input type="text" name="name_representative" id="name_representative"
                                class="form-control" autocomplete="off">
                        </div>

                        <div class="form-group">
                            <label for="exampleInputEmail1">البريد الالكتروني للعميل
                            </label>
                            <input type="text" name="email_representative" id="email_representative"
                                class="form-control" autocomplete="off">
                        </div>

                        <div class="form-group">
                            <label for="exampleInputEmail1">رقم هاتف المندوب </label>
                            <input type="number" name="phone_representative" id="phone_representative"
                                class="form-control" autocomplete="off">
                        </div>

                        <div class="form-group">
                            <label for="exampleInputEmail1">عنوان المندوب </label>
                            <input type="text" name="address_representative" id="address_representative"
                                class="form-control" autocomplete="off">
                        </div>

                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-primary" id="btnAddRepresentative">إضافة </button>
                        <button class="btn btn-secondary" data-dismiss="modal" type="button">إغلاق</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
