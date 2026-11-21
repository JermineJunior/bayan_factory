@extends('layouts.app')

@section('page-header')
    <div class="breadcrumb-header justify-content-between">
        <div class="my-auto">
            <div class="d-flex">
                <h5 class="content-title mb-0 my-auto">إدارة فواتير صرف الخام</h5>
                <span class="text-muted mt-1 tx-13 mr-2 mb-0">/ معاينة إذن الصرف</span>
            </div>
        </div>
    </div>
@endsection

@section('content')
    @php
        $purchase_invoice = $sale_invoice->purchaseInvoice;
        $details_total = $sale_invoice->details->sum('row_sub_total');
    @endphp

    <div class="row row-sm">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <h5 class="mb-1">إذن صرف خام رقم {{ $sale_invoice->invoice_number }}</h5>
                        <span class="text-muted tx-13">تاريخ الإذن: {{ $sale_invoice->invoice_date }}</span>
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        @can('تعديل فاتورة مبيعات')
                            <a href="{{ route('sarf-kham-edit', $sale_invoice->id) }}" class="btn btn-outline-success">
                                <i class="fa fa-edit"></i> تعديل
                            </a>
                        @endcan
                        <a href="{{ route('sarf-kham-print', $sale_invoice->id) }}" target="_blank"
                            class="btn btn-outline-primary">
                            <i class="fa fa-print"></i> طباعة
                        </a>
                        <a href="{{ route('sarf-kham-invoice') }}" class="btn btn-warning">
                            <i class="fa fa-arrow-right"></i> رجوع
                        </a>
                    </div>
                </div>

                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-3 mb-3">
                            <div class="border rounded p-3 h-100">
                                <span class="d-block text-muted tx-12 mb-1">رقم الطلبية</span>
                                <strong>{{ $sale_invoice->entag_ERF_id ?? '-' }}</strong>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="border rounded p-3 h-100">
                                <span class="d-block text-muted tx-12 mb-1">تاريخ الطلبية</span>
                                <strong>{{ $purchase_invoice?->invoice_date ?? ($purchase_invoice?->created_at ?? '-') }}</strong>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="border rounded p-3 h-100">
                                <span class="d-block text-muted tx-12 mb-1">المخزن</span>
                                <strong>{{ $sale_invoice->stock->name ?? '-' }}</strong>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="border rounded p-3 h-100">
                                <span class="d-block text-muted tx-12 mb-1">حالة الطلبية</span>
                                @if ($purchase_invoice && $purchase_invoice->entag_status_purchase == 0)
                                    <span class="badge badge-warning">قيد التنفيذ</span>
                                @elseif ($purchase_invoice)
                                    <span class="badge badge-success">تم اعتماد الطلب</span>
                                @else
                                    <span class="badge badge-secondary">غير مرتبطة</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-striped text-md-nowrap">
                            <thead>
                                <tr>
                                    <th style="text-align:center; width:6%">#</th>
                                    <th>المادة الخام</th>
                                    <th>الوحدة</th>
                                    <th style="text-align:center">الكمية</th>
                                    <th style="text-align:center">البونص</th>
                                    <th style="text-align:center">السعر</th>
                                    <th style="text-align:center">الإجمالي</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($sale_invoice->details as $line)
                                    <tr>
                                        <td style="text-align:center">{{ $loop->iteration }}</td>
                                        <td>{{ $line->product->name ?? '-' }}</td>
                                        <td>{{ $line->unit->name ?? '-' }}</td>
                                        <td style="text-align:center">{{ number_format($line->qty, 4) }}</td>
                                        <td style="text-align:center">{{ number_format($line->bounce ?? 0, 4) }}</td>
                                        <td style="text-align:center">{{ number_format($line->price, 4) }}</td>
                                        <td style="text-align:center">{{ number_format($line->row_sub_total, 4) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center">لا توجد مواد خام في هذا الإذن.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="6" style="text-align:left">إجمالي إذن الصرف</th>
                                    <th style="text-align:center">{{ number_format($details_total, 4) }}</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    @if (GeneralSiteSettings('note'))
                        <div class="alert alert-light border mt-3 mb-0">
                            {!! nl2br(e(GeneralSiteSettings('note'))) !!}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
