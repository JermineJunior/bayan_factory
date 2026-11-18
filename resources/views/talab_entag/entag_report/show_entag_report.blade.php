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
                            الانتاج حسب الفترة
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
                        @foreach ($purchase_invoices as $purchase_invoice)
                        <div class="card">
                            <div class="card-body">
                                <div class="table-responsive">

                                    <table class="table table-striped mg-b-0 text-md-nowrap">
                                        <thead>
                                            <tr>
                                                <th style="width: 10%;" class="text-center">رقم الطلبيه</th>
                                                <th>تاريخ الطلبيه</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr data-id="{{ $purchase_invoice->id }}">
                                                <td style="text-align: center; width:7%">
                                                    {{ $purchase_invoice->invoice_number }}</td>
                                                <td>{{ $purchase_invoice->invoice_date }}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                    <p class="" style="margin-top: 15px;">التفاصيل</p>
                                    <table class="table text-md-nowrap">
                                        <thead>
                                            <tr data-id="{{ $purchase_invoice->id }}">
                                                <th  style="width: 2%;" >المنتج</th>
                                                <th style="text-align: center; width: 2%;">الكمية</th>
                                                <th  style="text-align: center; width: 2%;">إجمالي التكلفة</th>
                                                <th  style="text-align: center; width: 2%;">سعرالبيع قبل</th>
                                                <th  style="text-align: center; width: 2%;">سعرالبيع بعد</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($purchase_invoice->details as $detail)
                                            <tr >
                                                <td >{{ $detail->product->name }}</td>
                                                <td  style="text-align: center">
                                                    {{ $detail->qty }}
                                                </td>
                                                <td style="text-align: center">{{number_format($purchase_invoice->total_cost,2)}}</td>
                                                <td style="text-align: center">{{number_format($purchase_invoice->price_befor,2)}}</td>
                                                <td style="text-align: center">{{number_format($purchase_invoice->price_after,2)}}</td>
                                            </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                    <br>
                                    <span class="line"></span>
                                </div><!-- bd -->
                            </div><!-- bd -->

                        </div><!-- bd -->
                        @endforeach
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