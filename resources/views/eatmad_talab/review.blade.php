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
                                    <p class="invoice-info-row" style="font-size: 14px"><span> تاريخ الطلبيه :</span>
                                        {{ $purchase_invoices->invoice_date }}<span></span></p>
                                    <p class="invoice-info-row" style="font-size: 14px"><span>حالة الطلبيه :</span>
                                        @if ($purchase_invoices->entag_status_purchase == 0)
                                            قيد التنفيذ...
                                        @else
                                            تم إغلاق وأرشفة الطلب
                                        @endif
                                        <span></span></p>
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

                        @if (count($missing_recipes) > 0)
                            <div class="alert alert-danger">
                                لا توجد وصفة إنتاج للمنتجات التالية:
                                {{ implode(' - ', $missing_recipes) }}
                            </div>
                        @endif

                        <div class="col-xl-12">
                            <div class="card">
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <h5 class="text-center">المواد الخام المطلوبة للطلبية</h5>
                                        <table class="table text-md-nowrap">
                                            <thead>
                                                <tr>
                                                    <th style="text-align:center">#</th>
                                                    <th>المادة الخام</th>
                                                    <th>الوحدة الأساسية</th>
                                                    <th style="text-align:center">الكمية المطلوبة</th>
                                                    <th style="text-align:center">سعر الوحدة الأساسية</th>
                                                    <th style="text-align:center">الإجمالي</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse ($required_materials as $material)
                                                    <tr>
                                                        <td style="text-align: center">{{ $loop->iteration }}</td>
                                                        <td>{{ $material['raw_product_name'] }}</td>
                                                        <td>{{ $material['unit_name'] }}</td>
                                                        <td style="text-align: center">{{ number_format($material['qty_base'], 4) }}</td>
                                                        <td style="text-align: center">{{ number_format($material['price_base'], 4) }}</td>
                                                        <td style="text-align: center">{{ number_format($material['total'], 4) }}</td>
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="6" class="text-center">لا توجد مواد خام مطلوبة</td>
                                                    </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div><!-- bd -->

                                    <div class="table-responsive">
                                        <h5 class="text-center">
                                            إجمالي تكلفة المواد الخام للطلبية:
                                            {{ number_format($total_cost, 4) }}
                                            <br>
                                            تكلفة الوحدة النهائية:
                                            {{ number_format($price_unit, 4) }}
                                        </h5>
                                    </div><!-- bd -->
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
                        <button class="btn btn-primary float-left mt-3 mr-2" id="print_Button" onclick="printDiv()">
                            <i class="mdi mdi-printer ml-1"></i> طبـاعة </button>
                    </div>
                </div>
            </div>
        </div><!-- COL-END -->
    </div>
    <!-- row closed -->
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
