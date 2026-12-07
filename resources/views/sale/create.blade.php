@extends('layouts.app')

@section('css')
    <!-- Internal Notify -->
    <link href="{{ URL::asset('assets/plugins/notify/css/notifIt.css') }}" rel="stylesheet" />
    <link rel="stylesheet" href="{{ asset('assets/plugins/select2/css/select2.min.css') }}" rel="stylesheet">
   
           <!-- Internal Data table css -->
    <link href="{{ URL::asset('assets/plugins/datatable/css/dataTables.bootstrap4.min.css') }}" rel="stylesheet" />
    <link href="{{ URL::asset('assets/plugins/datatable/css/buttons.bootstrap4.min.css') }}" rel="stylesheet">
    <link href="{{ URL::asset('assets/plugins/datatable/css/responsive.bootstrap4.min.css') }}" rel="stylesheet" />
    <link href="{{ URL::asset('assets/plugins/datatable/css/jquery.dataTables.min.css') }}" rel="stylesheet">
    <link href="{{ URL::asset('assets/plugins/datatable/css/responsive.dataTables.min.css') }}" rel="stylesheet">

   
   <style>
        .sale-create-shell {
            --sc-primary: #4f6bed;
            --sc-primary-soft: #eef2ff;
            --sc-ink: #1f2d3d;
            --sc-muted: #7b8794;
            --sc-border: #e6eaf2;
            --sc-surface: #ffffff;
            --sc-bg: #f6f8fc;
            --sc-radius: 18px;
        }

        .sale-create-shell .invoice-hero {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
            padding: 24px 26px;
            margin-bottom: 18px;
            color: #fff;
            border-radius: var(--sc-radius);
            background:
                radial-gradient(circle at 10% 20%, rgba(255, 255, 255, .14), transparent 28%),
                linear-gradient(135deg, #3f5bd9 0%, #5a73e8 55%, #7c8ff0 100%);
            box-shadow: 0 16px 38px rgba(79, 107, 237, .24);
        }

        .sale-create-shell .hero-eyebrow {
            display: inline-block;
            margin-bottom: 6px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .4px;
            color: rgba(255, 255, 255, .78);
        }

        .sale-create-shell .invoice-hero h3 {
            margin: 0 0 6px;
            font-size: 24px;
            font-weight: 700;
            color: #fff;
        }

        .sale-create-shell .invoice-hero p {
            margin: 0;
            max-width: 620px;
            font-size: 13px;
            color: rgba(255, 255, 255, .78);
        }

        .sale-create-shell .hero-steps {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .sale-create-shell .hero-step {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 13px;
            font-size: 12px;
            font-weight: 700;
            color: rgba(255, 255, 255, .86);
            border: 1px solid rgba(255, 255, 255, .2);
            border-radius: 999px;
            background: rgba(255, 255, 255, .1);
            backdrop-filter: blur(4px);
        }

        .sale-create-shell .hero-step span {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 20px;
            height: 20px;
            font-size: 11px;
            border-radius: 50%;
            background: rgba(255, 255, 255, .2);
        }

        .sale-create-shell .section-card {
            border: 0;
            border-radius: var(--sc-radius);
            background: var(--sc-surface);
            box-shadow: 0 10px 30px rgba(31, 45, 61, .06);
        }

        .sale-create-shell .section-card > .card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
            padding: 18px 22px;
            border-bottom: 1px solid var(--sc-border);
            background: transparent;
        }

        .sale-create-shell .invoice-meta-card > .card-header {
            display: block;
        }

        .sale-create-shell .invoice-meta-card .section-heading {
            margin-bottom: 12px;
        }

        .sale-create-shell .section-heading {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .sale-create-shell .section-heading h6 {
            margin: 0;
            font-size: 16px;
            font-weight: 700;
            color: var(--sc-ink);
        }

        .sale-create-shell .section-heading small {
            display: block;
            margin-top: 2px;
            font-size: 11px;
            color: var(--sc-muted);
        }

        .sale-create-shell .section-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 42px;
            height: 42px;
            font-size: 16px;
            color: var(--sc-primary);
            border-radius: 13px;
            background: var(--sc-primary-soft);
        }

        .sale-create-shell .card-body {
            padding: 20px 22px;
        }

        .sale-create-shell .form-group {
            margin-bottom: 16px;
        }

        .sale-create-shell .form-group > label {
            margin-bottom: 7px;
            font-size: 12px;
            font-weight: 700;
            color: #536174;
        }

        .sale-create-shell .required {
            color: #e25555;
        }

        .sale-create-shell .form-control {
            height: 44px;
            border-color: var(--sc-border);
            border-radius: 12px;
            background: #fff;
            color: var(--sc-ink);
            font-size: 13px;
            box-shadow: none;
        }

        .sale-create-shell textarea.form-control {
            height: auto;
        }

        .sale-create-shell .form-control:focus {
            border-color: #aab8f8;
            box-shadow: 0 0 0 3px rgba(79, 107, 237, .1);
        }

        .sale-create-shell .form-control[readonly] {
            background: #f8faff;
        }

        .sale-create-shell .select2-container--default .select2-selection--single {
            height: 44px;
            border-color: var(--sc-border);
            border-radius: 12px;
        }

        .sale-create-shell .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 42px;
            padding-right: 12px;
            color: var(--sc-ink);
            font-size: 13px;
        }

        .sale-create-shell .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 42px;
        }

        .sale-create-shell .entity-field {
            display: flex;
            align-items: stretch;
            gap: 8px;
        }

        .sale-create-shell .entity-field .add-entity-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 44px;
            width: 44px;
            height: 44px;
            padding: 0;
            border-radius: 12px;
        }

        .sale-create-shell .products-card > .card-body,
        .sale-create-shell .items-card > .card-body {
            padding: 0;
        }

        .sale-create-shell .product-search-wrap {
            padding: 16px 18px;
            border-bottom: 1px solid var(--sc-border);
            background: #fbfcff;
        }

        .sale-create-shell .search-box {
            position: relative;
        }

        .sale-create-shell .search-box i {
            position: absolute;
            top: 50%;
            right: 15px;
            font-size: 14px;
            color: #9aa5b5;
            transform: translateY(-50%);
            pointer-events: none;
        }

        .sale-create-shell .search-box .form-control {
            padding-right: 42px;
            background: #fff;
        }

        .sale-create-shell .product-list {
            max-height: 610px;
            overflow: auto;
        }

        .sale-create-shell .product-list table {
            margin-bottom: 0;
        }

        .sale-create-shell .product-list thead th {
            position: sticky;
            top: 0;
            z-index: 2;
            padding: 12px 14px;
            font-size: 11px;
            font-weight: 700;
            color: #667085;
            border-top: 0;
            border-bottom: 1px solid var(--sc-border);
            background: #f8faff;
            white-space: nowrap;
        }

        .sale-create-shell .product-list tbody td {
            padding: 11px 14px;
            font-size: 12px;
            vertical-align: middle;
            border-color: #f0f2f8;
        }

        .sale-create-shell .product-list tbody tr:hover {
            background: #f8faff;
        }

        .sale-create-shell .btn-add-invoice {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            padding: 0;
            border-radius: 50%;
            box-shadow: 0 6px 12px rgba(79, 107, 237, .2);
        }

        .sale-create-shell .btn-add-invoice.btn-white,
        .sale-create-shell .btn-add-invoice.disabled {
            box-shadow: none;
            opacity: .55;
        }

        .sale-create-shell .items-toolbar {
            padding: 16px 20px 0;
        }

        .sale-create-shell .error-message {
            min-height: 0;
        }

        .sale-create-shell .content-info {
            height: auto;
            max-height: 47vh;
            margin: 0 20px;
            overflow: auto;
            border: 1px solid #edf0f7;
            border-radius: 14px;
            background: #fff;
        }

        .sale-create-shell .items-table {
            min-width: 760px;
            margin-bottom: 0;
        }

        .sale-create-shell .items-table thead th {
            position: sticky;
            top: 0;
            z-index: 2;
            padding: 11px 10px;
            font-size: 11px;
            font-weight: 700;
            color: #667085;
            border-top: 0;
            border-bottom: 1px solid var(--sc-border);
            background: #f8faff;
            white-space: nowrap;
        }

        .sale-create-shell .items-table tbody td {
            padding: 8px;
            vertical-align: middle;
            border-color: #f0f2f8;
        }

        .sale-create-shell .items-table .form-control {
            height: 38px;
            min-width: 75px;
            border-radius: 10px;
        }

        .sale-create-shell .items-table .select2-container--default .select2-selection--single {
            height: 38px;
            border-radius: 10px;
        }

        .sale-create-shell .items-table .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 36px;
        }

        .sale-create-shell .items-table .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 36px;
        }

        .sale-create-shell .items-table .product_name {
            min-width: 130px;
            background: #f8faff;
        }

        .sale-create-shell .items-table .row_sub_total {
            min-width: 105px;
            background: #f8faff;
            font-weight: 700;
        }

        .sale-create-shell .invoice-summary {
            padding: 20px;
            border-top: 1px solid var(--sc-border);
            background: #fbfcff;
        }

        .sale-create-shell .summary-box {
            height: 100%;
            padding: 16px;
            border: 1px solid var(--sc-border);
            border-radius: 16px;
            background: #fff;
        }

        .sale-create-shell .summary-title {
            margin: 0 0 10px;
            font-size: 14px;
            font-weight: 700;
            color: var(--sc-ink);
        }

        .sale-create-shell .summary-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 8px 0;
            border-bottom: 1px dashed #e8ecf4;
        }

        .sale-create-shell .summary-row:last-child {
            border-bottom: 0;
        }

        .sale-create-shell .summary-row > label {
            margin: 0;
            font-size: 12px;
            font-weight: 600;
            color: #5c6a7d;
        }

        .sale-create-shell .summary-row .form-control {
            max-width: 180px;
            height: 38px;
            text-align: left;
        }

        .sale-create-shell .summary-row.total {
            margin-top: 4px;
            padding-top: 12px;
        }

        .sale-create-shell .summary-row.total > label {
            color: var(--sc-ink);
            font-weight: 700;
        }

        .sale-create-shell .summary-row.total .form-control {
            color: #2638a6;
            border-color: #c7d2fe;
            background: #eef2ff;
            font-weight: 700;
        }

        .sale-create-shell .tax-toggle {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-right: 8px;
            font-size: 10px;
            font-weight: 600;
            color: var(--sc-muted);
        }

        .sale-create-shell .tax-toggle input {
            margin: 0;
        }

        .sale-create-shell .payment-fields {
            display: grid;
            grid-template-columns: minmax(115px, 1fr) minmax(105px, .9fr);
            gap: 8px;
            width: 100%;
            max-width: 320px;
        }

        .sale-create-shell .payment-fields .form-control {
            max-width: none;
        }

        .sale-create-shell .invoice-actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            padding: 0 20px 20px;
            background: #fbfcff;
        }

        .sale-create-shell .preview-toggle {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin: 0;
            font-size: 12px;
            font-weight: 600;
            color: #5c6a7d;
            cursor: pointer;
        }

        .sale-create-shell .preview-toggle input {
            width: 17px;
            height: 17px;
            margin: 0;
        }

        .sale-create-shell .action-buttons {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .sale-create-shell .action-buttons .btn {
            padding: 10px 22px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 700;
        }

        .sale-create-shell .action-buttons .btn-primary {
            box-shadow: 0 8px 18px rgba(79, 107, 237, .24);
        }

        .sale-create-shell .badge-soft {
            padding: 7px 11px;
            color: #4f5f72;
            border-radius: 999px;
            background: #f1f4fa;
            font-size: 11px;
            font-weight: 700;
        }

        @media (max-width: 575.98px) {
            .sale-create-shell .invoice-hero,
            .sale-create-shell .section-card > .card-header,
            .sale-create-shell .invoice-summary,
            .sale-create-shell .invoice-actions {
                padding-right: 16px;
                padding-left: 16px;
            }

            .sale-create-shell .content-info {
                margin-right: 12px;
                margin-left: 12px;
            }

            .sale-create-shell .summary-row {
                align-items: flex-start;
                flex-direction: column;
            }

            .sale-create-shell .summary-row .form-control,
            .sale-create-shell .payment-fields {
                max-width: none;
                width: 100%;
            }

            .sale-create-shell .action-buttons {
                width: 100%;
            }

            .sale-create-shell .action-buttons .btn {
                flex: 1;
            }
        }
    </style>
    @include('invoices.partials.styles')
@endsection

@section('page-header')
    <!-- breadcrumb -->
    <div class="breadcrumb-header justify-content-between">
        <div class="my-auto">
            <div class="d-flex align-items-center flex-wrap">
                <h5 class="content-title mb-0 my-auto">إدارة فواتير المبيعات</h5>
                <span class="text-muted mt-1 tx-13 mr-2 mb-0">/ فاتورة مبيعات جديدة</span>
            </div>
        </div>
        <div class="my-auto">
            <span class="badge badge-primary px-3 py-2" style="border-radius: 999px;">فاتورة جديدة</span>
        </div>
    </div>
    <!-- breadcrumb -->
@endsection

@section('content')

    <!-- row opened -->

    <div class="invoice-page-shell sale-create-shell">
        <form id="invoiceForm" action="{{ route('sale_invoice.store') }}" method="POST">
            @csrf
            <div class="invoice-hero">
                <div>
                    <span class="hero-eyebrow">نقطة بيع / مبيعات</span>
                    <h3>فاتورة مبيعات جديدة</h3>
                    <p>أدخل بيانات العميل، أضف الأصناف من القائمة، ثم راجع الإجماليات وبيانات الدفع قبل حفظ الفاتورة.</p>
                </div>
                <div class="hero-steps">
                    <span class="hero-step"><span>1</span> بيانات الفاتورة</span>
                    <span class="hero-step"><span>2</span> الأصناف</span>
                    <span class="hero-step"><span>3</span> الدفع والحفظ</span>
                </div>
            </div>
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
                                        value="{{ old('invoice_date', \Carbon\Carbon::now()->toDateString()) }}">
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
                                                {{ (string) old('currency_id', $baseCurrency?->id) === (string) $currency->id ? 'selected' : '' }}>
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
                                        value="{{ old('exchange_rate') }}" readonly>
                                </div>
                            </div>
                            <div class="col-xl-3 col-md-6">
                                <div class="form-group">
                                    <label for="invoice_number">رقم الفاتورة</label>
                                    <input type="text" name="invoice_number" id="invoice_number" class="form-control"
                                        value="{{ $invoice_number }}" readonly>
                                </div>
                            </div>
                            <div class="col-xl-3 col-md-6">
                                <div class="form-group">
                                    <label for="stock_id">المخزن <span class="required">*</span></label>
                                    <select name="stock_id" id="stock_id" class="form-control">
                                        @foreach ($stocks as $stock)
                                            <option value="{{ $stock->id }}">{{ $stock->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-xl-5 col-md-8">
                                <div class="form-group">
                                    <label for="customer_id">العميل <span class="required">*</span></label>
                                    <div class="entity-field">
                                        <div class="flex-grow-1">
                                            <select name="customer_id" id="customer_id" class="form-control select2">
                                                <option value="">-- اختر اسم العميل --</option>
                                                @foreach ($customers as $customer)
                                                    <option value="{{ $customer->id }}">{{ $customer->tree4_name }}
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
                            <div class="col-xl-2 col-md-6">
                                <div class="form-group">
                                    <label for="representative_id">المندوب</label>
                                    <div class="entity-field">
                                        <select name="representative_id" id="representative_id" class="form-control">
                                            <option value="">-- اختر اسم المندوب -- </option>
                                            @foreach ($representatives as $representative)
                                                <option value="{{ $representative->id }}">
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
                                    <input type="text" name="recipient_name" id="recipient_name" class="form-control">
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
                                            <td>{{ $product->available }}</td>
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
                                    <tbody id="product-rows"></tbody>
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
                                                id="sub_total" name="sub_total" readonly>
                                        </div>
                                        <div class="summary-row">
                                            <label for="tax">
                                                قيمة الضريبة (17%)
                                                <span class="tax-toggle">
                                                    <input type="checkbox" name="tax_status" id="apply_tax">
                                                    تطبيق
                                                </span>
                                            </label>
                                            <input type="text" class="form-control tax input-sm text-left" id="tax" name="tax"
                                                value="0.00" readonly>
                                        </div>
                                        <div class="summary-row">
                                            <label for="discount">الخصم</label>
                                            <input type="text" class="form-control discount text-left"
                                                id="discount" name="discount" value="0.00">
                                        </div>
                                        <div class="summary-row total">
                                            <label for="total">الإجمالي النهائي</label>
                                            <input type="text" class="form-control total input-sm text-left"
                                                id="total" name="total" readonly>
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
                                                    class="form-control" placeholder="المبلغ نقداً">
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
                                                    class="form-control" placeholder="المبلغ بالبنك">
                                            </div>
                                        </div>
                                        <div class="summary-row">
                                            <label for="process_no">رقم العملية للاشعار</label>
                                            <input type="number" name="process_no" id="process_no" class="form-control"
                                                min="0" placeholder="رقم العملية">
                                        </div>
                                        <div class="summary-row total">
                                            <label for="deferend_amount">الآجل</label>
                                            <input type="text" name="deferend_amount" id="deferend_amount"
                                                class="form-control text-left" value="0.00" placeholder="المبلغ بالآجل" readonly>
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
    </div>
    </div>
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
@endsection

@section('js')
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

        let newArray=[];
        document.addEventListener('DOMContentLoaded', function() {

            document.getElementById('add-product').focus();
            $('select').select2();
            let addedProducts = [];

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
                                                <input type="text" id="product_name_${unitIndex}" style="width:130px" name="product_name[${unitIndex}]" class="form-control product_name" value="${data.product.name}" readonly>
                                                <input type="hidden" id="product_id_${unitIndex}" name="product_id[${unitIndex}]" class="product_id" value="${data.product.id}">
                                            </td>
                                            <td>
                                                <select id="unit_id_${unitIndex}" class="form-control unit_id" style="width:120px" name="unit_id[${unitIndex}]" data-product-id="${data.product.id}">
                                                    ${data.units.map(unit => `<option value="${unit.id}">${unit.name}</option>`).join('')}
                                                </select>
                                            </td>
                                            <td>
                                                <input type="text" id="qty_${unitIndex}" class="form-control qty" style="width:90px" name="qty[${unitIndex}]" value="1">
                                            </td>
                                            <td>
                                                <input type="text" id="bounce_${unitIndex}" class="form-control bounce" style="width:90px" name="bounce[${unitIndex}]" value="0">
                                            </td>
                                            {{-- <td>
                                                <input type="date" name="expire_date[${unitIndex}]" id="expire_date${unitIndex}" class="form-control" value="${data.product.expire_date}">
                                            </td> --}}
                                            <td>
                                            <input type="text" id="price_${unitIndex}" class="form-control price" style="width:120px" name="price[${unitIndex}]" value="${Number(data.product.units[0].pivot.price).toLocaleString('en-US', {minimumFractionDigits: 2,maximumFractionDigits: 2})}">
                                            </td>
                                            <td>
                                                <input type="text" id="row_sub_total_${unitIndex}" class="form-control row_sub_total" style="width:130px" name="row_sub_total[${unitIndex}]" value="${Number(data.product.units[0].pivot.price).toLocaleString('en-US', {minimumFractionDigits: 2,maximumFractionDigits: 2})}" readonly>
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
                                            stock_id: $('#stock_id').val(),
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
                                                    required: "يرجى إدخال السعر"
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
                                            msg: data.message,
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
                addedProducts = addedProducts.filter(id => id !== productId);
                currentRow.remove();

                /////////////  Remove item from array items ///////////////
                for (let i = 0; i < addedProducts.length; i++) {
                    if (addedProducts[i] != productId) {
                        newArray.push(addedProducts[i])
                    }
                }
                if (newArray.lenth >= 1) {
                    addedProducts = [];
                    for (let i = 0; i < newArray.length; i++) {
                        addedProducts.productId.push(newArray[1]);                           
                    }
                }else{
                    addedProducts = [];
                }
                /////////////  Remove item from array items ///////////////                
                $('.btn-add-invoice').each(function(index,
                    button) {
                    const $btn = $(
                        button); // تحويل العنصر إلى jQuery object

                    if ($btn.data('id') == currentRow.find('.product_id').val()) {
                        $btn.addClass(
                            'btn-primary'
                        ).removeClass(
                            'btn-white disabled');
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
                const qty = unformat($(this).val()); // لو الكمية تُعرض بفواصل لاحقًا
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
                    unitSelect.closest('tr').find('.price').val(unformat(oldPrice));
                    unitSelect.closest('tr').find('.row_sub_total').val((unformat(oldPrice) * 1)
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
                                document.getElementById('representative_id').value != '';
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
                    // customer_id: {
                    //     required: "يرجى إدخال اسم العميل.",
                    //     number: "يجب أن يكون اسم العميل عدداً."
                    // },
                    sub_total: {
                        required: "يرجى إدخال الاجمالي قبل الضريبة للفاتورة."
                    },
                    tax: {
                        required: "يرجى إدخال قيمة الضريبة للفاتورة."
                    },
                    total: {
                        required: "يرجى إدخال الاجمالي للفاتورة."
                    }
                },
                errorPlacement: function(error, element) {
                    if (element.closest('.input-group').length) {
                        error.insertAfter(element.closest('.input-group'));
                    } else if (element.hasClass('select2-hidden-accessible')) {
                        // أضف رسالة الخطأ بعد الغلاف الأساسي لـ Select2
                        error.insertAfter(element.next('span.select2'));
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
                }, "هذا الاسم  موجود بالفعل في النظام.");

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
                }, "هذا رقم المندوب موجود بالفعل في النظام.");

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
                }, "هذا الاسم موجود بالفعل في النظام.");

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
                const productId = button.data('id');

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
                                        <input type="text" id="product_name_${unitIndex}" style="width:130px" name="product_name[${unitIndex}]" class="form-control product_name" value="${data.product.name}" readonly>
                                        <input type="hidden" id="product_id_${unitIndex}" name="product_id[${unitIndex}]" class="product_id" value="${data.product.id}">
                                    </td>
                                    <td>
                                        <select id="unit_id_${unitIndex}" class="form-control unit_id" style="width:120px" name="unit_id[${unitIndex}]" data-product-id="${data.product.id}">
                                            ${Array.isArray(data.units) ? data.units.map(unit => `<option value="${unit.id}">${unit.name}</option>`).join('') : ''}
                                        </select>
                                    </td>
                                    <td>
                                        <input type="text" data-id="${unitIndex}" id="qty_${unitIndex}" class="form-control qty" style="width:90px" name="qty[${unitIndex}]" value="1">
                                    </td>
                                    <td>
                                        <input type="text" data-id="${unitIndex}" id="bounce_${unitIndex}" class="form-control bounce" style="width:90px" name="bounce[${unitIndex}]" value="0">
                                    </td>
                                    {{-- <td>
                                        <input type="date" data-id="${unitIndex}" name="expire_date[${unitIndex}]" id="expire_date${unitIndex}" class="form-control" value="${data.product.expire_date}">
                                    </td> --}}
                                    <td>
                                        <input type="text" data-id="${unitIndex}" id="price_${unitIndex}" class="form-control price" style="width:120px" name="price[${unitIndex}]" value="${Number(data.product.units[0].pivot.price).toLocaleString('en-US', {minimumFractionDigits: 2,maximumFractionDigits: 2})}">
                                    </td>
                                    <td>
                                        <input type="text" data-id="${unitIndex}" id="row_sub_total_${unitIndex}" class="form-control row_sub_total" style="width:130px" name="row_sub_total[${unitIndex}]" value="${Number(data.product.units[0].pivot.price).toLocaleString('en-US', {minimumFractionDigits: 2,maximumFractionDigits: 2})}" readonly>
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
                                            required: "يرجى إدخال السعر"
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

            let searchTimer;
            $('#search').on('keyup', function() {
                clearTimeout(searchTimer);
                const term = $(this).val().trim();
                const tbody = $('#body_search');

                if (!term) {
                    return;
                }

                searchTimer = setTimeout(function() {
                    $.ajax({
                        url: '{{ route('sale_invoice.search') }}',
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        data: {
                            search: term,
                            stock_id: $('#stock_id').val(),
                            type: 1,
                        },
                        success: function(result) {
                            if (typeof result === 'string') {
                                tbody.html(result);
                                return;
                            }

                            const message = $('<div>').text(result.message || 'لا توجد نتائج مطابقة').html();
                            tbody.html(`<tr><td colspan="4" class="text-center text-muted py-4">${message}</td></tr>`);
                        }
                    });
                }, 250);
            });

            $('#apply_tax').on('change', function() {
                if ($(this).is(':checked')) {
                    // فعل الحقل وخليه يقبل القيمة
                    totalPrice();
                } else {
                    // عطل الحقل وخلي القيمة بصفر
                    $('#tax').val('0.00');
                    totalPrice();
                }
            });

            $('#cash_amount_total').on('input', function() {
                totalDeferend();
            });

            $('#bank_amount_total').on('input', function() {
                totalDeferend();
            });

            attachCommaFormatter('#cash_amount_total');
            attachCommaFormatter('#bank_amount_total');
            attachCommaFormatter('#deferend_amount');
            attachCommaFormatter('#discount');

            document.getElementById('invoiceForm').addEventListener('submit', function(e) {
                if (document.getElementById('save-invoice').disabled) {
                    e.preventDefault();
                    return;
                }
                cleanNumbersBeforeSubmit();
            });

            initInvoiceTotalCurrency('#invoiceForm');
            initCurrencyRate('#invoiceForm', '{{ route('exchange-rate.lookup') }}');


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

        function totalPrice() {
            const unformat = str => parseFloat(String(str).replace(/,/g, '')) || 0;
            const format = num => num.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
            let subTotal = 0;
            document.querySelectorAll('.row_sub_total').forEach(function(selector) {
                let rowSubTotal = unformat(selector.value) || 0; // تحويل القيمة إلى رقم والتعامل مع القيم الفارغة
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
                    qty: parseFloat(qtyInput.val().replace(/,/g, '')) + parseFloat(qtyBounce.val().replace(/,/g,
                        '')),
                    stock_id: $('#stock_id').val()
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

        function resetSelect2(unitSelect, qtyInput, oldPrice) {
            let firstOption = unitSelect.find('option:first').val();
            unitSelect.val(firstOption).trigger('change.select2'); // إعادة تعيين الـ select
            qtyInput.val(1); // إعادة تعيين الكمية إلى 1
            qtyBounce.val(0);
            unitSelect.closest('tr').find('.price').val(parseFloat(oldPrice).toFixed(2));
            unitSelect.closest('tr').find('.row_sub_total').val((parseFloat(oldPrice) * 1).toFixed(2));
            totalPrice();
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
            let singleFields = ['cash_amount_total', 'bank_amount_total', 'discount', 'sub_total', 'tax', 'total',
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
                $('#customer_id').on('change', function() {
                    applyRepresentativePrefill();
                });
                if ($('#customer_id').val()) {
                    applyRepresentativePrefill();
                }
            });
        })();
    </script>
@endsection