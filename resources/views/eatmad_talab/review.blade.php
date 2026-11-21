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

                        @if ($sarf_invoices->count() == 0)
                            <div class="alert alert-danger">
                                لا توجد فاتورة صرف خام لهذه الطلبية.
                            </div>
                        @endif

                        <div class="col-xl-12">
                            <div class="card">
                                <div class="card-body">
                                    @forelse ($sarf_invoices as $sarf_invoice)
                                        <div class="d-flex justify-content-between align-items-center mt-3">
                                            <h5>إذن صرف خام رقم {{ $sarf_invoice->invoice_number }} - {{ $sarf_invoice->invoice_date }}</h5>
                                            <a class="btn btn-info btn-sm" target="_blank"
                                                href="{{ route('sarf-kham-print', $sarf_invoice->id) }}">
                                                <i class="fa fa-print"></i> طباعة
                                            </a>
                                        </div>

                                        <div class="table-responsive">
                                            <table class="table text-md-nowrap">
                                                <thead>
                                                    <tr>
                                                        <th style="text-align:center">#</th>
                                                        <th>المادة الخام</th>
                                                        <th>الوحدة</th>
                                                        <th style="text-align:center">الكمية</th>
                                                        <th style="text-align:center">السعر</th>
                                                        <th style="text-align:center">الإجمالي</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @forelse ($sarf_invoice->details as $line)
                                                        <tr>
                                                            <td style="text-align: center">{{ $loop->iteration }}</td>
                                                            <td>{{ $line->product->name ?? '-' }}</td>
                                                            <td>{{ $line->unit->name ?? '-' }}</td>
                                                            <td style="text-align: center">{{ number_format($line->qty, 4) }}</td>
                                                            <td style="text-align: center">{{ number_format($line->price, 4) }}</td>
                                                            <td style="text-align: center">{{ number_format($line->row_sub_total, 4) }}</td>
                                                        </tr>
                                                    @empty
                                                        <tr>
                                                            <td colspan="6" class="text-center">لا توجد مواد خام مصروفة</td>
                                                        </tr>
                                                    @endforelse
                                                </tbody>
                                            </table>
                                        </div><!-- bd -->
                                    @empty
                                        <div class="text-center">لا توجد مواد خام مصروفة</div>
                                    @endforelse

                                    <div class="table-responsive mt-4">
                                        <h5>الخدمات التقديرية حسب الوصفة</h5>
                                        <table class="table text-md-nowrap">
                                            <thead>
                                                <tr>
                                                    <th style="text-align:center">#</th>
                                                    <th>المنتج النهائي</th>
                                                    <th>الخدمة</th>
                                                    <th style="text-align:center">الكمية</th>
                                                    <th style="text-align:center">السعر</th>
                                                    <th style="text-align:center">الإجمالي</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse ($estimated_service_lines as $line)
                                                    <tr>
                                                        <td style="text-align: center">{{ $loop->iteration }}</td>
                                                        <td>{{ $line['product_name'] }}</td>
                                                        <td>{{ $line['service_name'] }}</td>
                                                        <td style="text-align: center">{{ number_format($line['qty'], 4) }}</td>
                                                        <td style="text-align: center">{{ number_format($line['price'], 4) }}</td>
                                                        <td style="text-align: center">{{ number_format($line['total'], 4) }}</td>
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="6" class="text-center">لا توجد خدمات مسجلة في وصفة هذا الطلب</td>
                                                    </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div><!-- bd -->

                                    <div class="table-responsive">
                                        <h5 class="text-center">
                                            إجمالي تكلفة المواد الخام المصروفة:
                                            {{ number_format($total_cost, 4) }}
                                            <br>
                                            التكلفة التقديرية للمواد حسب الوصفة:
                                            {{ number_format($estimated_recipe_cost, 4) }}
                                            <br>
                                            الفرق:
                                            {{ number_format($total_cost - $estimated_recipe_cost, 4) }}
                                            <br>
                                            إجمالي تكلفة الخدمات التقديرية:
                                            {{ number_format($estimated_services_cost, 4) }}
                                            <br>
                                            إجمالي التكلفة التقديرية (مواد + خدمات):
                                            {{ number_format($estimated_recipe_cost + $estimated_services_cost, 4) }}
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
