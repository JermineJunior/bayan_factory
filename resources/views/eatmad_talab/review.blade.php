@extends('layouts.app')
@section('css')
    <style>
        @media print {
            #print_Button {
                display: none !important;
            }
        }
    </style>
@endsection
@section('page-header')
    <!-- breadcrumb -->
    <div class="breadcrumb-header justify-content-between">
        <div class="my-auto">
            <div class="d-flex">
                <h4 class="content-title mb-0 my-auto">ادارة فواتير إعتماد طلبات الانتاج</h4><span class="text-muted mt-1 tx-13 mr-2 mb-0">/ تقرير
                   معاينة طلبات الأنتاج
                </span>
            </div>
        </div>
    </div>
    <!-- breadcrumb -->
@endsection
@section('content')
    <!-- row -->
    <div class="row row-sm">
        <div class="col-md-12 col-xl-12">
            <div class=" main-content-body-invoice" id="print">
                <div class="card card-invoice">
                    <div class="card-body">
                        <div class="invoice-header">

                            <h1 class="invoice-title"> رقم الطلبيه:
                                {{ $purchase_invoices->invoice_number }} <span></span>
                                <div class="col-md">
                                    <p><span> &nbsp;</span>&nbsp; <span>&nbsp;</span></p>
                                    <p><span> &nbsp;</span>&nbsp; <span>&nbsp;</span></p>
                                    {{-- <p><span> &nbsp;</span>&nbsp; <span>&nbsp;</span></p> --}}
                                    <p class="invoice-info-row" style="font-size: 14px"><span> تاريخ الطلبيه :</span>
                                        {{ $purchase_invoices->invoice_date }}<span></span></p>
                                    <p class="invoice-info-row" style="font-size: 14px"><span>حالة الطلبيه :</span>
                                        @if ( $purchase_invoices->entag_status_purchase == 0)
                                            قيد التنفيذ...
                                        @else
                                            تم إغلاق وأرشفة الطلب
                                        @endif                                       
                                        <span></span></p>
                                        {{-- <p class="invoice-info-row" style="font-size: 14px"><span>المنتج :</span>
                                            {{ $purchase_invoices->product->name }}
                                        </p>
                                        <p class="invoice-info-row" style="font-size: 14px"><span>الكمية :</span>
                                            {{ $purchase_invoices->invoice_date }}
                                        </p> --}}
                                </div>
                            </h1>
                            <div class="billed-from">
                                <div class="col"> <img class="img-bill" style="width: 240px; height: 240px;"
                                        src="{{ asset('image/logo/' . GeneralSiteSettings('logo')) }}" /> </div>
                                <br />
                                <h5>{{ GeneralSiteSettings('name') }}</h5>
                                <p>
                                    هاتف : {{ GeneralSiteSettings('phone') }}</br>
                                    البريد الإلكتروني:{{ GeneralSiteSettings('email') }}</p>
                            </div><!-- billed-from -->
                        </div><!-- invoice-header -->
                        <div class="col-xl-12">
                            <div class="card">
                                <div class="card-body">
                                    {{--  --}}
                                    <div class="table-responsive">
                                        <h5 class="text-center">إجمالي مصروفات الخام للطلبية 
                                            {{$total_cost}} <br>بتكلفة {{$price_unit}} بوحدة {{$unit_name}}</h5>
                                        @foreach ($sale_invoices as $sale_invoice)
                                        <table class="table text-md-nowrap" id="example1">
                                        <tbody style="  background: #eee;">
                                            <tr>
                                                <td colspan="">رقم إذن الصرف: </td>
                                                {{-- <td style="text-align: center; width:7%">{{ $loop->iteration }}
                                                </td> --}}
                                                <td colspan="4">{{ $sale_invoice->invoice_number }}</td>
                                            </tr>
                                            <tr>
                                                <td colspan=""> تاريخ إذن الصرف: </td>
                                                <td colspan="4" style="text-align: rigth;">
                                                    {{ $sale_invoice->invoice_date }}</td>
                                            </tr>
                                            <tr>
                                                <td colspan="">المخزن: </td>
                                                <td colspan="4">{{ $sale_invoice->stock->name }}</td>
                                            </tr>
                                        </tbody>
                                        <tbody>

                                            {{-- <tr>
                                                            <td> الطلبية</td>
                                                        <td>{{ $sale_invoice->invoice_date}}</td>
                                            </tr> --}}

                                            @foreach ($sale_invoice->details as $item)
                                            <tr>
                                                <th>المنتج: {{ $item->product->name }}</th>
                                                <th style="text-align: center">الكمية: {{ number_format($item->qty,2) }}
                                                </th>
                                                <th style="text-align: center">السعر :
                                                    {{ number_format($item->price ,2) }}</th>
                                                {{-- <th>الاجمالي: {{ number_format($item->row_sub_total,2) }}</th> --}}
                                                {{-- <td >{{ $item->product->name }}</td> --}}
                                                {{-- <th style="text-align: center;">الكمية</th>
                                                        <th >الوحدة</th>
                                                        <th style="text-align: center;">السعر</th>--}}
                                                <th style="text-align: center;">الاجمالي:
                                                    {{ number_format($item->row_sub_total ,2) }}</th>
                                            </tr>
                                            @endforeach

                                            <tr>
                                                <th colspan="3"></th>
                                                <th style="text-align: center"> إجمالي التكلفة:
                                                    {{ number_format($sale_invoice->total_amount ,2) }}</th>
                                            </tr>
                                        </tbody>
                                        </table>

                                        
                                        @endforeach
                                    </div><!-- bd -->
                                    <div class="table-responsive">
                                        <h5 class="text-center">المصروفات الماليه للطلبيه</h5>
                                        <table class="table text-md-nowrap" id="example1">
                                            <thead>
                                                <tr>
                                                    <th style="text-align:center">رقم الإيصال</th>
                                                    <th >المبلغ</th>
                                                    <th >تاريخ الطلبية</th>
                                                    <th >ملاحظات</th>

                                                </tr>
                                            </thead>
                                            <tbody>

                                                @foreach ($expenses as $expense)
                                                    <tr>
                                                          <td style="text-align: center; width:10%">{{ $expense->id }}</td>
                                                        <td style="text-align: center; width:7%">{{ number_format($expense->cach_name + $expense->bank_name, 2) }}</td>
                                                        <td>{{ $expense->purchaseInvoice->invoice_date }}</td>
                                                        <td>{{ $expense->note }}</td>
                                                      
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div><!-- bd -->
                                    {{-- <div class="table-responsive">
                                        <h5 class="text-center">المنتجات الجاهزة للطلبيه</h5>
                                        <table class="table text-md-nowrap" id="example1">
                                            <thead>
                                                <tr>
                                                    <th style="text-align:center">رقم الإيصال</th>
                                                    <th >المبلغ</th>
                                                    <th >تاريخ الطلبية</th>
                                                    <th >ملاحظات</th>

                                                </tr>
                                            </thead>
                                            <tbody>

                                                @foreach ($expenses as $expense)
                                                    <tr>
                                                          <td style="text-align: center; width:10%">{{ $expense->id }}</td>
                                                        <td style="text-align: center; width:7%">{{ number_format($expense->cach_name + $expense->bank_name, 2) }}</td>
                                                        <td>{{ $expense->purchaseInvoice->invoice_date }}</td>
                                                        <td>{{ $expense->note }}</td>
                                                      
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>                                --}}


                                </div><!-- bd -->
                            </div><!-- bd -->
                        </div>

                        {{-- //footer the page invoices --}}
                        <div class="row">
                            <div class="col">
                                <h6 style="text-align: center">
                                    <span> {{ GeneralSiteSettings('location') }}
                                        - البريد الإلكتروني : {{ GeneralSiteSettings('email') }}
                                        - هاتف : {{ GeneralSiteSettings('phone') }}
                                    </span>

                                    </br>
                                </h6>
                            </div>
                        </div>
                        {{-- //footer the page invoices --}}
                        <hr class="mg-b-40">
                        {{-- <a class="btn btn-purple float-left mt-3 mr-2" href="">
                        <i class="mdi mdi-currency-usd ml-1"></i>Pay Now
                    </a> --}}
                        <button class="btn btn-primary float-left mt-3 mr-2" id="print_Button" onclick="printDiv()">
                            <i class="mdi mdi-printer ml-1"></i> طبـاعة </button>
                        {{-- <a href="#" class="btn btn-success float-left mt-3">
                        <i class="mdi mdi-telegram ml-1"></i>Send Invoice
                    </a> --}}
                    </div>
                </div>
            </div>
        </div><!-- COL-END -->
    </div>
    <!-- row closed -->
    </div>
    <!-- Container closed -->
    </div>
    <!-- main-content closed -->
@endsection
@section('js')
    <!--Internal  Chart.bundle js -->
    <script src="{{ URL::asset('assets/plugins/chart.js/Chart.bundle.min.js') }}"></script>
    <script>
        function printDiv() {
            var printContents = document.getElementById('print').innerHTML;
            var originalContents = document.body.innerHTML;
            document.body.innerHTML = printContents;
            window.print();
            document.body.innerHTML = originalContents;
            location.reload();
        }
    </script>
@endsection
