@extends('layouts.app')

@section('css')
    <style>
        .review-page .rv-card {
            border: 1px solid #e9eef7;
            border-radius: 16px;
            box-shadow: 0 8px 24px rgba(16, 24, 40, .05);
        }

        .review-page .rv-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            flex-wrap: wrap;
            padding: 22px;
        }

        .review-page .rv-brand {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .review-page .rv-brand img {
            max-height: 58px;
            max-width: 120px;
            object-fit: contain;
        }

        .review-page .rv-title {
            margin: 0;
            font-size: 22px;
            font-weight: 800;
            color: #1d2939;
        }

        .review-page .rv-sub {
            margin-top: 4px;
            font-size: 13px;
            color: #7a869a;
        }

        .review-page .rv-stat {
            height: 100%;
            padding: 18px;
            border: 1px solid #e9eef7;
            border-radius: 14px;
            background: #fff;
        }

        .review-page .rv-stat span {
            display: block;
            margin-bottom: 6px;
            font-size: 12px;
            font-weight: 700;
            color: #7a869a;
        }

        .review-page .rv-stat strong {
            display: block;
            font-size: 22px;
            font-weight: 800;
            line-height: 1.3;
            color: #1d2939;
        }

        .review-page .rv-stat.is-primary {
            border-color: transparent;
            background: linear-gradient(135deg, #0162e8 0%, #004ec2 100%);
        }

        .review-page .rv-stat.is-primary span {
            color: rgba(255, 255, 255, .8);
        }

        .review-page .rv-stat.is-primary strong {
            color: #fff;
        }

        .review-page .rv-section-title {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 0;
            font-size: 16px;
            font-weight: 800;
            color: #1d2939;
        }

        @media print {
            #print_Button {
                display: none !important;
            }
        }
    </style>
@endsection

@section('page-header')
    <div class="breadcrumb-header justify-content-between">
        <div class="my-auto">
            <div class="d-flex">
                <h5 class="content-title mb-0 my-auto">اعتماد طلبات الإنتاج</h5>
                <span class="text-muted mt-1 tx-13 mr-2 mb-0">/ معاينة الطلبية</span>
            </div>
        </div>
    </div>
@endsection

@section('content')
    <div class="review-page" id="print">
        <div class="card rv-card mb-3">
            <div class="rv-top">
                <div class="rv-brand">
                    @if (GeneralSiteSettings('logo'))
                        <img src="{{ asset('image/logo/' . GeneralSiteSettings('logo')) }}"
                            alt="{{ GeneralSiteSettings('name') }}">
                    @endif
                    <div>
                        <h4 class="rv-title">طلبية إنتاج رقم {{ $purchase_invoices->invoice_number }}</h4>
                        <div class="rv-sub">
                            تاريخ الطلبية: {{ $purchase_invoices->invoice_date }}
                            &nbsp;|&nbsp;
                            @if ($purchase_invoices->entag_status_purchase == 0)
                                <span class="badge badge-warning">قيد التنفيذ</span>
                            @else
                                <span class="badge badge-success">تم الاعتماد</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2 no-print">
                    <a href="javascript:history.back()" class="btn btn-outline-secondary">
                        <i class="fa fa-arrow-right"></i> رجوع
                    </a>
                    <button type="button" class="btn btn-primary" id="print_Button" onclick="printDiv()">
                        <i class="fa fa-print"></i> طباعة
                    </button>
                </div>
            </div>
        </div>

        <div class="row row-sm mb-3">
            <div class="col-xl-4 col-md-6 mb-3">
                <div class="rv-stat is-primary">
                    <span>إجمالي المواد الخام المصروفة</span>
                    <strong>{{ number_format($total_cost, 4) }}</strong>
                </div>
            </div>
            <div class="col-xl-4 col-md-6 mb-3">
                <div class="rv-stat">
                    <span>التكلفة التقديرية للمواد</span>
                    <strong>{{ number_format($estimated_recipe_cost, 4) }}</strong>
                </div>
            </div>
            <div class="col-xl-4 col-md-6 mb-3">
                <div class="rv-stat">
                    <span>الفرق بين المصروف والتقديري</span>
                    <strong class="{{ $total_cost - $estimated_recipe_cost < 0 ? 'text-success' : 'text-danger' }}">
                        {{ number_format($total_cost - $estimated_recipe_cost, 4) }}
                    </strong>
                </div>
            </div>
            <div class="col-xl-4 col-md-6 mb-3">
                <div class="rv-stat">
                    <span>تكلفة الخدمات التقديرية</span>
                    <strong>{{ number_format($estimated_services_cost, 4) }}</strong>
                </div>
            </div>
            <div class="col-xl-4 col-md-6 mb-3">
                <div class="rv-stat">
                    <span>إجمالي التكلفة التقديرية (مواد + خدمات)</span>
                    <strong>{{ number_format($estimated_recipe_cost + $estimated_services_cost, 4) }}</strong>
                </div>
            </div>
            <div class="col-xl-4 col-md-6 mb-3">
                <div class="rv-stat">
                    <span>تكلفة الوحدة النهائية</span>
                    <strong>{{ number_format($price_unit, 4) }}</strong>
                </div>
            </div>
        </div>

        @if ($sarf_invoices->count() == 0)
            <div class="alert alert-danger">
                <i class="fa fa-exclamation-circle"></i>
                لا توجد فاتورة صرف خام لهذه الطلبية.
            </div>
        @endif

        <div class="card rv-card mb-3">
            <div class="card-header">
                <h6 class="rv-section-title">
                    <i class="fa fa-box-open text-primary"></i>
                    إذون صرف الخام
                </h6>
            </div>
            <div class="card-body">
                @forelse ($sarf_invoices as $sarf_invoice)
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                        <h6 class="mb-0">
                            إذن صرف خام رقم {{ $sarf_invoice->invoice_number }}
                            <span class="text-muted">- {{ $sarf_invoice->invoice_date }}</span>
                        </h6>
                        <a class="btn btn-outline-primary btn-sm no-print" target="_blank"
                            href="{{ route('sarf-kham-print', $sarf_invoice->id) }}">
                            <i class="fa fa-print"></i> طباعة الإذن
                        </a>
                    </div>

                    <div class="table-responsive mb-4">
                        <table class="table table-striped text-md-nowrap mb-0">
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
                                        <td style="text-align:center">{{ $loop->iteration }}</td>
                                        <td>{{ $line->product->name ?? '-' }}</td>
                                        <td>{{ $line->unit->name ?? '-' }}</td>
                                        <td style="text-align:center">{{ number_format($line->qty, 4) }}</td>
                                        <td style="text-align:center">{{ number_format($line->price, 4) }}</td>
                                        <td style="text-align:center">{{ number_format($line->row_sub_total, 4) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center">لا توجد مواد خام مصروفة</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @empty
                    <div class="text-center text-muted">لا توجد مواد خام مصروفة</div>
                @endforelse
            </div>
        </div>

        <div class="card rv-card mb-3">
            <div class="card-header">
                <h6 class="rv-section-title">
                    <i class="fa fa-clipboard-list text-primary"></i>
                    الخدمات التقديرية حسب الوصفة
                </h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped text-md-nowrap mb-0">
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
                                    <td style="text-align:center">{{ $loop->iteration }}</td>
                                    <td>{{ $line['product_name'] }}</td>
                                    <td>{{ $line['service_name'] }}</td>
                                    <td style="text-align:center">{{ number_format($line['qty'], 4) }}</td>
                                    <td style="text-align:center">{{ number_format($line['price'], 4) }}</td>
                                    <td style="text-align:center">{{ number_format($line['total'], 4) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center">لا توجد خدمات مسجلة في وصفة هذا الطلب</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="text-center text-muted mb-3">
            {{ GeneralSiteSettings('name') }}
            &nbsp;|&nbsp; هاتف: {{ GeneralSiteSettings('phone') }}
            &nbsp;|&nbsp; البريد الإلكتروني: {{ GeneralSiteSettings('email') }}
        </div>
    </div>
@endsection

@section('js')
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
