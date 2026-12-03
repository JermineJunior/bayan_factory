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
        .scrollable-card {
            max-height: 400px;
            /* أو أي ارتفاع يناسبك */
            overflow-y: hidden;
            /* نخفي الاسكرول افتراضيًا */
            scrollbar-width: none;
            /* لإخفاء الأسهم في فايرفوكس */
        }

        /* إظهار الاسكرول عند الـ hover */
        .scrollable-card:hover {
            overflow-y: auto;
            /* نعيده عند تمرير الماوس */
            scrollbar-width: thin;
            /* فايرفوكس */
            scrollbar-color: #888 #f1f1f1;
            /* ألوان الاسكرول */
        }

        /* تنسيق الاسكرول في كروم وباقي المتصفحات */
        .scrollable-card::-webkit-scrollbar {
            width: 8px;
            display: none;
            /* نخفيه افتراضيًا */
        }

        .scrollable-card:hover::-webkit-scrollbar {
            display: block;
            /* نظهره عند hover */
        }

        .scrollable-card::-webkit-scrollbar-track {
            background: #f1f1f1;
        }

        .scrollable-card::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 4px;
        }

        .scrollable-card::-webkit-scrollbar-thumb:hover {
            background: #555;
        }

    #body_search th {
        padding: 5px 10px;
    }

    #body_search a {
        width: 100%;
    }    
    
    .content-info{
    height: 40vh;
    background: #ECF0FA63;
    overflow: scroll;
    }

    .content-total{
    font-size: 16px;
    padding: 6px 0;
    display: grid;
    }

    .content-total input ,.content-info input{
    /* height: 35px; */
    }

    .display-table{
    display: inline-table;
    }    

    .dataTables_filter label{
        margin: 0 !important;
        padding: 0 !important;
    }    
    </style>
@endsection

@section('page-header')
    <!-- breadcrumb -->
    <div class="breadcrumb-header justify-content-between">
        <div class="my-auto">
            <div class="d-flex">
                <h5 class="content-title mb-0 my-auto">إدارة فواتير الصرف خام</h5>
                <span class="text-muted mt-1 tx-13 mr-2 mb-0">/ تعديل فاتورة صرف خام </span>
            </div>
        </div>
    </div>
    <!-- breadcrumb -->
@endsection

@section('content')

    <form id="invoiceForm" action="{{ route('sarf-kham-update', $sale_invoice->id) }}" method="POST">
        @csrf
        @method('PUT') <div class="row">
            <div class="row">
                <div class="col-xl-12">
                    <div class="card">
                        <div class="card-header pb-0">
                            @if ($errors->any())
                                <div class="alert alert-outline-danger" role="alert">
                                    <button aria-label="Close" class="close" data-dismiss="alert" type="button">
                                        <span aria-hidden="true">&times;</span></button>
                                    @foreach ($errors->all() as $error)
                                        <strong>خطأ!</strong> {{ $error }} <br />
                                    @endforeach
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
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label for="invoice_date">تاريخ الفاتورة</label>
                                        <input type="date" name="invoice_date" id="invoice_date" class="form-control"
                                            value="{{ old('invoice_date', $sale_invoice->invoice_date) }}" readonly>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label for="invoice_number">رقم الفاتورة</label>
                                        <input type="text" name="invoice_number" id="invoice_number" class="form-control"
                                            value="{{ old('invoice_number', $sale_invoice->invoice_number) }}" readonly>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label for="stock_id">المخزن</label>
                                        <select name="stock_id" id="stock_id" class="form-control"
                                            data-stock_id="{{ $sale_invoice->stock_id }}">
                                            @foreach ($stocks as $stock)
                                                <option {{ $sale_invoice->stock_id == $stock->id ? 'selected' : '' }}
                                                    value="{{ $stock->id }}">{{ $stock->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-3" style="display: none">
                                    <div class="form-group">
                                        <label for="customer_id">العميل</label>
                                        <div class="d-flex align-items-start gap-1">
                                            {{-- زر الإضافة --}}
                                            <a class="modal-effect btn btn-outline-info" data-target="#customerModal"
                                                data-toggle="modal" href="#customerModal" data-id=""
                                                title="اضافة عميل جديد">
                                                <i class="fa fa-plus"></i>
                                            </a>

                                            {{-- الحقل داخل div عشان يتحكم فيه بالعرض الكامل --}}
                                            <div class="flex-grow-1">
                                                <select name="customer_id" id="customer_id" class="form-control select2">
                                                    <option value="">-- اختر اسم العميل --</option>
                                                    @foreach ($customers as $customer)
                                                        <option @selected($customer->id == $sale_invoice->customer_id) value="{{ $customer->id }}">
                                                            {{ $customer->tree4_name }}
                                                        </option>
                                                    @endforeach
                                                </select>

                                                {{-- خطأ التحقق تحت السلكت فقط --}}
                                                @error('customer_id')
                                                    <span class="text-danger small">{{ $message }}</span>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="customer_id"> طلبات قيد التنفيذ</label>
                                    <div class="d-flex align-items-start gap-1">
                                        <div class="flex-grow-1">
                                            <select name="entag_ERF_id" id="entag_ERF_id" class="form-control select2">
                                                {{-- <option value="">-- طلبات تحت التنفيذ --</option> --}}
                                                @foreach ($purchase_invoices as $item)
                                                    <option value="{{ $item->id }}" 
                                                    @if ($sale_invoice->entag_ERF_id == $item->id)
                                                        @selected(true)
                                                    @endif>
                                                     رقم الطلبيه
                                                     {{ $item->id }} التاريخ {{$item->invoice_date}}
                                                    </option>
                                                @endforeach
                                            </select>

                                            {{-- خطأ التحقق تحت السلكت فقط --}}
                                            @error('customer_id')
                                                <span class="text-danger small">{{ $message }}</span>
                                            @enderror

                                            <button type="button" id="fill-recipe" class="btn btn-info btn-sm mt-2" disabled>
                                                <i class="fa fa-list"></i> تعبئة حسب الوصفة
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>  

                                <div class="col-md-2" style="display: none">
                                    <div class="form-group">
                                        <label for="representative_id">المندوب</label>
                                        <div class="d-flex">
                                            <a class="modal-effect btn btn-outline-info" data-target="#representativeModal"
                                                data-toggle="modal" href="#representativeModal" data-id=""
                                                title="اضافة مندوب جديد">
                                                <i class="fa fa-plus">
                                                </i></a>
                                            <select name="representative_id" id="representative_id" class="form-control">
                                                <option value="">-- اختر اسم المندوب -- </option>
                                                @foreach ($representatives as $representative)
                                                    <option @selected($representative->id == $sale_invoice->representative_id) value="{{ $representative->id }}">
                                                        {{ $representative->tree4_name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3">
                    <div class="card">
                        <div class="card-body scrollable-card">
                            <input type="text" name="search" id="search" class="form-control search"
                                placeholder="قم بالبحث هنا " style="display: none">
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover" id="example1">
                                    <thead>
                                        <tr>
                                        <th style="width: 7%;">#</th>
                                        <th>المنتج</th>
                                        {{-- <th>الكمية</th> --}}
                                        {{-- <th>المتوفر</th> --}}
                                        <th style="width: 18%;"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="body_search">
                                        @foreach ($products as $product)
                                            <tr>
                                            <th>{{ $loop->iteration }}</th>
                                            <th>{{ $product->name }}</th>
                                            {{-- <th>{{ $product->convertQuantity($product->stocks()->first()->pivot->quantity) }}
                                            </th> --}}
                                            {{-- <th>{{ $product->convertQuantity($product->stocks->sum('pivot.quantity')) }}
                                            </th> --}}
                                            <th colspan="2"><a href="#" class="btn btn-primary btn-sm btn-add-invoice"
                                                    data-id="{{ $product->id }}"><i class="fa fa-plus"></i></a>
                                            </th>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-9">
                    <div class="card">
                        <div class="card-body">
                            <input type="text" id="add-product" class="form-control mb-4"
                                placeholder="قم بالبحث عن طريق الباركود أو الاسم">
                            <div id="error-message" class="error-message"></div>
                            <div class="col-md-12 content-info">
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>#</th>
                                                <th>الاسم</th>
                                                <th>الوحدة</th>
                                                <th>الكمية</th> <!-- صغير -->
                                                {{-- <th>البونص</th> --}}
                                                {{-- <th>تاريخ الصلاحية</th> --}}
                                                {{-- <th>السعر</th> <!-- أكبر --> --}}
                                                {{-- <th>الإجمالي</th> <!-- أكبر --> --}}
                                                <th>حذف</th>
                                            </tr>
                                        </thead>
                                        <tbody id="product-rows">
                                            @foreach ($sale_invoice->details as $item)
                                                <tr>
                                                    <td>{{ $loop->iteration }}</td>
                                                    <td>
                                                            {{-- <input type="text" id="product_name_{{ $loop->iteration }}"
                                                            style="width:130px" name="product_name[{{ $loop->iteration }}]"
                                                            class="form-control product_name"
                                                            value="{{ $item->product_id }}" readonly>                                                     --}}
                                                        <input type="text" id="product_name_{{ $loop->iteration }}"
                                                            style="width:130px" name="product_name[{{ $loop->iteration }}]"
                                                            class="form-control product_name"
                                                            value="{{ $item->product->name }}" readonly> 
                                                        <input type="hidden" id="product_id_{{ $loop->iteration }}"
                                                            name="product_id[{{ $loop->iteration }}]" class="product_id"
                                                            value="{{ $item->product_id }}">
                                                    </td>
                                                    <td>
                                                        <select id="unit_id_{{ $loop->iteration }}"
                                                            class="form-control unit_id" style="width:120px"
                                                            name="unit_id[{{ $loop->iteration }}]"
                                                            data-product-id="{{ $item->product_id }}"
                                                            data-unit_id="{{ $item->unit_id }}">
                                                            @foreach ($units as $unit)
                                                                <option
                                                                    {{ $item->unit_id == $unit->unit_id ? 'selected' : '' }}
                                                                    value="{{ $unit->id }}">
                                                                    {{ $unit->name }}
                                                                </option>
                                                            @endforeach

                                                        </select>
                                                    </td>
                                                    <td>
                                                        <input type="text" id="qty_{{ $loop->iteration }}"
                                                            class="form-control qty" style="width:90px"
                                                            name="qty[{{ $loop->iteration }}]"
                                                            value="{{ number_format($item->qty) }}"
                                                            data-qty="{{ $item->qty }}">
                                                    </td>
                                                    <td style="display:none">
                                                        <input type="text" id="bounce_{{ $loop->iteration }}"
                                                            class="form-control bounce" style="width:90px"
                                                            name="bounce[{{ $loop->iteration }}]"
                                                            value="{{ number_format($item->bounce) }}"
                                                            data-bounce="{{ $item->bounce }}">
                                                    </td>
                                                    {{-- <td style="display:none">
                                                        <input type="date" id="expire_date_{{ $loop->iteration }}"
                                                            class="form-control expire_date"
                                                            name="expire_date[{{ $loop->iteration }}]"
                                                            value="{{ $item->expire_date }}"
                                                            data-expire_date="{{ $item->expire_date }}">
                                                    </td> --}}
                                                    <td style="display:none">
                                                        <input type="text" id="price_{{ $loop->iteration }}"
                                                            class="form-control price" style="width:120px"
                                                            name="price[{{ $loop->iteration }}]"
                                                            value="{{ number_format($item->price, 2) }}">
                                                    </td>
                                                    <td style="display:none">
                                                        <input type="text" id="row_sub_total_{{ $loop->iteration }}"
                                                            class="form-control row_sub_total" style="width:130px"
                                                            name="row_sub_total[{{ $loop->iteration }}]"
                                                            value="{{ number_format($item->row_sub_total, 2) }}" readonly>
                                                    </td>
                                                    <td>
                                                        <button type="button" class="btn btn-danger remove-product"><i
                                                                class="fa fa-trash"></i></button>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                        <tfoot style="display: none">
                                            <tr>
                                                <td></td>
                                                <th colspan="2">الاجمالي قبل الضريبة</th>
                                                <td colspan="4"><input type="text" class="form-control sub_total"
                                                        id="sub_total" name="sub_total"
                                                        value="{{ number_format($sale_invoice->sub_total_amount, 2) }}"
                                                        readonly>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td></td>
                                                <th colspan="2">
                                                    قيمة الضريبة (17%)
                                                    <label style="margin-right: 10px;">
                                                        <input @checked($sale_invoice->tax_status) type="checkbox" name="tax_status"
                                                            id="apply_tax">
                                                        تطبيق الضريبة
                                                    </label>
                                                </th>
                                                <td colspan="4">
                                                    <input type="text" class="form-control tax" id="tax"
                                                        name="tax"
                                                        value="{{ number_format($sale_invoice->tax_amount, 2) }}" readonly>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td></td>
                                                <th colspan="2">الخصم</th>
                                                <td colspan="4"><input type="text" class="form-control discount"
                                                        id="discount" name="discount"
                                                        value="{{ number_format($sale_invoice->discount_amount, 2) ?? 0.0 }}">
                                                </td>
                                            </tr>
                                            <tr>
                                                <td></td>
                                                <th colspan="2"> الاجمالي النهائي</th>
                                                <td colspan="4"><input type="text" class="form-control total"
                                                        id="total" name="total"
                                                        value="{{ number_format($sale_invoice->total_amount, 2) }}" readonly>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td></td>
                                                <th colspan="2">المدفوع كاش</th>
                                                <td><select name="cash_name" id="cash_name" class="form-control"
                                                        style="width:100%">
                                                        @foreach ($safes as $safe)
                                                            <option @selected($safe->id == $sale_invoice->cash_name) value="{{ $safe->id }}">
                                                                {{ $safe->tree4_name }}
                                                            </option>
                                                        @endforeach
                                                    </select></td>
                                                <td colspan="3">
                                                    <input type="text" name="cash_amount_total" id="cash_amount_total"
                                                        class="form-control" placeholder="المبلغ نقداً"
                                                        value="{{ $sale_invoice->cash_amount_total == 0.0 ? null : number_format($sale_invoice->cash_amount_total, 2) }}">
                                                </td>
                                            </tr>
                                            <tr>
                                                <td></td>
                                                <th colspan="2">المدفوع بالبنك</th>
                                                <td><select name="bank_name" id="bank_name" class="form-control"
                                                        style="width:100%">

                                                        @foreach ($banks as $bank)
                                                            <option @selected($bank->id == $sale_invoice->bank_name) value="{{ $bank->id }}">
                                                                {{ $bank->tree4_name }} = {{ $bank->no_bank }}
                                                            </option>
                                                        @endforeach
                                                    </select></td>
                                                <td colspan="3">
                                                    <input type="text" name="bank_amount_total" id="bank_amount_total"
                                                        class="form-control" placeholder="المبلغ بالبنك"
                                                        value="{{ $sale_invoice->bank_amount_total == 0.0 ? null : number_format($sale_invoice->bank_amount_total, 2) }}">
                                                </td>
                                            </tr>
                                            <tr>
                                                <td></td>
                                                <th colspan="2">رقم العملية للاشعار</th>
                                                <td colspan="4">
                                                    <input type="number" name="process_no" id="process_no"
                                                        class="form-control" min="0" placeholder="رقم العملية للاشعار"
                                                        value="{{ $sale_invoice->process_no }}">
                                                </td>
                                            </tr>
                                            <tr>
                                                <td></td>
                                                <th colspan="2"> الاجل</th>
                                                <td colspan="4">
                                                    <input type="text" name="deferend_amount" id="deferend_amount"
                                                        class="form-control" placeholder="المبلغ بالاجل" readonly
                                                        value="{{ number_format($sale_invoice->deferend_amount, 2) }}">
                                                </td>
                                            </tr>
                                    </table>
                                </div>
                            </div>
                        <br>
                            <div class="col-12 text-center">
                                <button type="submit" class="btn btn-primary mb-4" id="save-invoice">حفظ
                                    الفاتورة</button>
                                <a href="javascript:history.back()" class="btn btn-warning mb-4">
                                    <i class="fa fa-arrow-right"></i>&nbsp;&nbsp;رجوع
                                </a>
                            </div>                              
                        </div>
                    </div>
                </div>
            </div>
    </form>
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
            let deletedProducts = [];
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
                                                <input type="text" id="price_${unitIndex}" class="form-control price"style="width:120px" name="price[${unitIndex}]" value="${Number(data.product.units[0].pivot.price).toLocaleString('en-US', {minimumFractionDigits: 2,maximumFractionDigits: 2})}">
                                            </td>
                                            <td>
                                                <input type="text" id="row_sub_total_${unitIndex}" class="form-control row_sub_total" style="width:130px" name="row_sub_total[${unitIndex}]"  value="${Number(data.product.units[0].pivot.price).toLocaleString('en-US', {minimumFractionDigits: 2,maximumFractionDigits: 2})}" readonly>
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
                                                // required: true,
                                                // messages: {
                                                //     required: "يرجى اختيار الوحدة"
                                                // }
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
                let originalQuantity = parseFloat(currentRow.find('.qty').data('qty')) + parseFloat(
                    currentRow.find('.bounce').data('bounce'));
                let unitId = currentRow.find('.unit_id').data('unit_id');
                addedProducts = addedProducts.filter(id => id !== productId);
                deletedProducts.push({
                    id: productId,
                    qty: originalQuantity,
                    unitId: unitId
                });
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
                                        <input type="text" id="qty_${unitIndex}" class="form-control qty" style="width:90px" name="qty[${unitIndex}]"  value="1">
                                    </td>
                                    <td style="display:none">
                                        <input type="text" id="bounce_${unitIndex}" class="form-control bounce" style="width:90px" name="bounce[${unitIndex}]"  value="0">
                                    </td>
                                    {{-- <td style="display:none">
                                        <input type="date" name="expire_date[${unitIndex}]" id="expire_date${unitIndex}" class="form-control" value="${data.product.expire_date}">
                                    </td> --}}
                                    <td style="display:none">
                                        <input type="text" id="price_${unitIndex}" class="form-control price" style="width:120px" name="price[${unitIndex}]" value="${Number(data.product.units[0].pivot.price).toLocaleString('en-US', {minimumFractionDigits: 2,maximumFractionDigits: 2})}">
                                    </td>
                                    <td style="display:none">
                                        <input type="text" id="row_sub_total_${unitIndex}" class="form-control row_sub_total" style="width:130px" name="row_sub_total[${unitIndex}]" value="${Number(data.product.units[0].pivot.price).toLocaleString('en-US', {minimumFractionDigits: 2,maximumFractionDigits: 2})}" readonly>
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-danger remove-product"><i class="fa fa-trash"></i></button>
                                    </td>
                                </tr>

x
                                                           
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
                                        // required: true,
                                        // messages: {
                                        //     required: "يرجى اختيار الوحدة"
                                        // }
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
                    // $(this).rules("add", {
                    //     required: true,
                    //     number: true,
                    //     messages: {
                    //         required: "يرجى اختيار اسم الوحدة.",
                    //         number: "يجب أن يكون اسم الوحدة رقمًا."
                    //     }
                    // });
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

            function toggleRecipeButton() {
                $('#fill-recipe').prop('disabled', !$('#entag_ERF_id').val());
            }
            $('#entag_ERF_id').on('change', toggleRecipeButton);
            toggleRecipeButton();

            function recipeRowMarkup(row, rowCount, unitIndex) {
                const price = Number(row.price) || 0;
                const qty = Number(row.qty) || 0;
                const rowSubTotal = price * qty;
                const units = (row.units && row.units.length ? row.units : [{
                    id: row.unit_id,
                    name: row.unit_name || ''
                }]).map(unit => `<option value="${unit.id}" ${unit.id == row.unit_id ? 'selected' : ''}>${unit.name}</option>`).join('');
                const danger = qty > (Number(row.available) || 0);

                return `
                    <tr class="${danger ? 'table-danger' : ''}" style="${danger ? 'border: 2px solid #dc3545;' : ''}">
                        <td>${rowCount}</td>
                        <td>
                            <input type="text" id="product_name_${unitIndex}" style="width:180px" name="product_name[${unitIndex}]" class="form-control product_name" value="${row.product_name}" readonly>
                            <input type="hidden" id="product_id_${unitIndex}" name="product_id[${unitIndex}]" class="product_id" value="${row.product_id}">
                        </td>
                        <td>
                            <select id="unit_id_${unitIndex}" class="form-control unit_id" style="width:120px" name="unit_id[${unitIndex}]" data-product-id="${row.product_id}">
                                ${units}
                            </select>
                        </td>
                        <td>
                            <input type="text" data-id="${unitIndex}" id="qty_${unitIndex}" class="form-control qty" style="width:150px" name="qty[${unitIndex}]" value="${qty}">
                        </td>
                        <td style="display:none">
                            <input type="text" id="bounce_${unitIndex}" class="form-control bounce" style="width:90px" name="bounce[${unitIndex}]" value="0">
                        </td>
                        {{-- <td style="display:none">
                            <input type="date" name="expire_date[${unitIndex}]" id="expire_date${unitIndex}" class="form-control" value="">
                        </td> --}}
                        <td>
                            <input type="text" data-id="${unitIndex}" id="price_${unitIndex}" class="form-control price" style="width:120px" name="price[${unitIndex}]" value="${price.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}">
                        </td>
                        <td style="display:none">
                            <input type="text" data-id="${unitIndex}" id="row_sub_total_${unitIndex}" class="form-control row_sub_total" style="width:130px" name="row_sub_total[${unitIndex}]" value="${rowSubTotal.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}" readonly>
                        </td>
                        <td>
                            <button type="button" class="btn btn-danger remove-product"><i class="fa fa-trash"></i></button>
                        </td>
                    </tr>
                `;
            }

            function appendRecipeRows(rows) {
                const tbody = $('#product-rows');
                tbody.empty();
                addedProducts = [];
                $('.btn-add-invoice').addClass('btn-primary').removeClass('btn-white disabled');

                const shortages = [];

                rows.forEach(function(row) {
                    const rowCount = tbody.find('tr').length + 1;
                    const unitIndex = rowCount;
                    tbody.append(recipeRowMarkup(row, rowCount, unitIndex));

                    attachCommaFormatter(`#qty_${unitIndex}`);
                    attachCommaFormatter(`#bounce_${unitIndex}`);
                    attachCommaFormatter(`#price_${unitIndex}`);

                    $(`#product_name_${unitIndex}`).rules('add', {
                        required: true,
                        messages: { required: 'يرجى إدخال اسم المنتج' }
                    });
                    $(`#unit_id_${unitIndex}`).rules('add', {
                        required: true,
                        messages: { required: 'يرجى اختيار الوحدة' }
                    });
                    $(`#qty_${unitIndex}`).rules('add', {
                        required: true,
                        messages: { required: 'يرجى إدخال الكمية' }
                    });
                    $(`#price_${unitIndex}`).rules('add', {
                        required: true,
                        messages: { required: 'يرجى إدخال السعر' }
                    });
                    $(`#row_sub_total_${unitIndex}`).rules('add', {
                        required: true,
                        messages: { required: 'يرجى إدخال المجموع الفرعي' }
                    });

                    addedProducts.push(row.product_id);
                    $('.btn-add-invoice').each(function() {
                        if ($(this).data('id') == row.product_id) {
                            $(this).addClass('btn-white disabled').removeClass('btn-primary');
                        }
                    });

                    if (Number(row.qty) > Number(row.available)) {
                        shortages.push(`${row.product_name}: المطلوب ${row.qty} المتاح ${row.available}`);
                    }
                });

                $('.unit_id').select2();
                totalPrice();

                return shortages;
            }

            $('#product-rows').on('input', '.price', function() {
                const currentRow = $(this).closest('tr');
                const unformat = str => parseFloat(String(str).replace(/,/g, '')) || 0;
                const format = num => num.toLocaleString('en-US', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
                const price = unformat($(this).val());
                const qty = unformat(currentRow.find('.qty').val());
                currentRow.find('.row_sub_total').val(format(price * qty));
                totalPrice();
            });

            $('#fill-recipe').on('click', function() {
                const orderId = $('#entag_ERF_id').val();
                if (!orderId) {
                    return;
                }

                if ($('#product-rows tr').length > 0 &&
                    !confirm('سيتم استبدال الصفوف الحالية بصفوف الوصفة. هل تريد المتابعة؟')) {
                    return;
                }

                const url = '{{ route('sarf-kham-recipe-lines', ':id') }}'.replace(':id', orderId);

                $.ajax({
                    url: url,
                    method: 'GET',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
                }).done(function(response) {
                    if (!response.success) {
                        notif({
                            msg: 'تعذر جلب بنود الوصفة',
                            type: 'error'
                        });
                        return;
                    }

                    const shortages = appendRecipeRows(response.rows || []);

                    if (response.missing_recipes && response.missing_recipes.length > 0) {
                        alert('لا توجد وصفة إنتاج للمنتجات التالية:\n' + response.missing_recipes.join('\n'));
                    }

                    if (shortages.length > 0) {
                        alert('الكميات التالية أكبر من المتاح:\n' + shortages.join('\n'));
                    }
                }).fail(function() {
                    notif({
                        msg: 'حدث خطأ أثناء جلب بنود الوصفة',
                        type: 'error'
                    });
                });
            });

            attachCommaFormatter('#cash_amount_total');
            attachCommaFormatter(
                '#bank_amount_total');
            attachCommaFormatter('#deferend_amount');
            attachCommaFormatter(
                '#discount');
            attachCommaFormatter('.qty');
            attachCommaFormatter('.price');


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
                    resetSelect2(unitSelect, qtyInput, oldPrice);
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
@endsection
