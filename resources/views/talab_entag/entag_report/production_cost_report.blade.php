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
                <h4 class="content-title mb-0 my-auto">تقارير الانتاج</h4><span
                    class="text-muted mt-1 tx-13 mr-2 mb-0">/ تقرير تكلفة الإنتاج</span>
            </div>
        </div>
    </div>
    <!-- breadcrumb -->
@endsection
@section('content')
    <!-- row -->
    <div class="row row-sm">
        <div class="col-md-12 col-xl-12">
            <div class="main-content-body-invoice" id="print">
                <div class="card card-invoice">
                    <div class="card-body">
                        <div class="invoice-header">
                            <h1 class="invoice-title"> تقرير تكلفة الإنتاج حسب الفترة
                                <div class="col-md">
                                    <p><span> &nbsp;</span>&nbsp; <span>&nbsp;</span></p>
                                    <p class="invoice-info-row" style="font-size: 14px"><span>تاريخ البداية :</span>
                                        {{ $start }}<span></span></p>
                                    <p class="invoice-info-row" style="font-size: 14px"><span>تاريخ النهاية :</span>
                                        {{ $end }}<span></span></p>
                                    @if ($selected_product)
                                        <p class="invoice-info-row" style="font-size: 14px"><span>المنتج النهائي :</span>
                                            {{ $selected_product->name }}<span></span></p>
                                    @endif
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

                        @php
                            $total_materials = 0;
                            $total_services = 0;
                            $total_cost = 0;
                        @endphp

                        <div class="table-responsive">
                            <table class="table table-striped text-md-nowrap">
                                <thead>
                                    <tr>
                                        <th style="text-align:center">#</th>
                                        <th>رقم الطلبية</th>
                                        <th>تاريخ الطلبية</th>
                                        <th>المنتج النهائي</th>
                                        <th style="text-align:center">الكمية</th>
                                        <th style="text-align:center">تكلفة المواد</th>
                                        <th style="text-align:center">تكلفة الخدمات</th>
                                        <th style="text-align:center">إجمالي التكلفة</th>
                                        <th style="text-align:center">تكلفة الوحدة</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($purchase_invoices as $purchase_invoice)
                                        @foreach ($purchase_invoice->details as $detail)
                                            @php
                                                $total_materials += (float) $detail->materials_cost;
                                                $total_services += (float) $detail->services_cost;
                                                $total_cost += (float) $detail->total_cost;
                                            @endphp
                                            <tr>
                                                <td style="text-align:center">{{ $loop->parent->iteration }}</td>
                                                <td>{{ $purchase_invoice->invoice_number }}</td>
                                                <td>{{ $purchase_invoice->invoice_date }}</td>
                                                <td>{{ $detail->product->name ?? '-' }}</td>
                                                <td style="text-align:center">{{ number_format($detail->qty, 4) }}</td>
                                                <td style="text-align:center">
                                                    {{ number_format($detail->materials_cost, 4) }}</td>
                                                <td style="text-align:center">
                                                    {{ number_format($detail->services_cost, 4) }}</td>
                                                <td style="text-align:center">
                                                    {{ number_format($detail->total_cost, 4) }}</td>
                                                <td style="text-align:center">{{ number_format($detail->unit_cost, 4) }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    @empty
                                        <tr>
                                            <td colspan="9" class="text-center">لا توجد طلبات إنتاج معتمدة في هذه الفترة.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                @if (count($purchase_invoices))
                                    <tfoot>
                                        <tr>
                                            <th colspan="5" style="text-align:left">الإجمالي</th>
                                            <th style="text-align:center">{{ number_format($total_materials, 4) }}</th>
                                            <th style="text-align:center">{{ number_format($total_services, 4) }}</th>
                                            <th style="text-align:center">{{ number_format($total_cost, 4) }}</th>
                                            <th></th>
                                        </tr>
                                    </tfoot>
                                @endif
                            </table>
                        </div><!-- bd -->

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
