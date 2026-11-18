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
                <h4 class="content-title mb-0 my-auto">تقارير الانتاج</h4>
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

                            <h1 class="invoice-title"> تقرير
                                    الخام المستهلك حسب الفترة
                                <div class="col-md">
                                    <p><span> &nbsp;</span>&nbsp; <span>&nbsp;</span></p>
                                    <p><span> &nbsp;</span>&nbsp; <span>&nbsp;</span></p>
                                    {{-- <p><span> &nbsp;</span>&nbsp; <span>&nbsp;</span></p> --}}
                                    <p class="invoice-info-row" style="font-size: 14px"><span>تاريخ البداية :</span>
                                        {{ $start }}<span></span></p>
                                    <p class="invoice-info-row" style="font-size: 14px"><span>تاريخ النهاية :</span>
                                        {{ $end }}<span></span></p>
                                </div>
                            </h1>
                            <div class="billed-from">
                                @if (GeneralSiteSettings('logo'))
                                    <div class="col"> <img class="img-bill" style="width: 240px; height: 240px;"
                                            src="{{ asset('image/logo/' . GeneralSiteSettings('logo')) }}" /> </div>
                                @endif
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
                                    <div class="table-responsive">
                                         @foreach ($sale_invoices as $sale_invoice)
                                        <table class="table table-striped mg-b-0 text-md-nowrap">
                                            <thead>
                                                <tr>
                                                    <th style="font-size:14px">متسلسل</th>
                                                    <th style="text-align: center;">رقم الطلبية</th>
                                                   <th class="wd-20p border-bottom-0">تاريخ الطلبية</th>
                                                    <th style="text-align: center;">رقم إذن الصرف</th>
                                                    <th class="wd-20p border-bottom-0"> تاريخ إذن الصرف</th>
                                                    <th class="wd-20p border-bottom-0">المخزن</th>
                                                    
                                                    
                                                </tr>
                                            </thead>
                                            <tbody>
                                            <tr data-id="{{ $sale_invoice->id }}">
                                                <td style="text-align: center; width:7%">{{ $loop->iteration }}</td>
                                                    <td style="text-align: center; width:7%">{{ $sale_invoice->purchaseInvoice->invoice_number }}</td>
                                                    <td>{{ $sale_invoice->purchaseInvoice->invoice_date }}</td>
                                                <td style="text-align: center; width:9%">{{ $sale_invoice->invoice_number }}</td>
                                                 <td>{{ $sale_invoice->invoice_date }}</td>
                                                <td>{{ $sale_invoice->stock->name }}</td>
                                               
                                                {{-- <td>{{ number_format($sale_invoice->total_amount, 2) }}</td> --}}
                                            </tr>
                                            @foreach ($sale_invoice->details as $detail)
                                            {{--  الخام الستهلك --}}
                                                    <thead>
                                                        <tr>
                                                            <th>الخام: {{ $detail->product->name }}</th>
                                                            <th>الكمية: {{ number_format($detail->qty,2) }}</th>
                                                        </tr>
                                                    </thead>                            
                                            @endforeach  
                                         
                                            </tbody>
                                        </table>
                                        @endforeach
                                    </div><!-- bd -->
                                </div><!-- bd -->
                            </div><!-- bd -->
                        </div>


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
