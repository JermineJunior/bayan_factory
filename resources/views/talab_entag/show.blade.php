@extends('layouts.app')

@section('css')
    <style>
        @media print {
            .no-print {
                display: none !important;
            }
        }
    </style>
@endsection

@section('page-header')
    <div class="breadcrumb-header justify-content-between">
        <div class="my-auto">
            <div class="d-flex">
                <h5 class="content-title mb-0 my-auto">إدارة فواتير طلبات الإنتاج</h5>
                <span class="text-muted mt-1 tx-13 mr-2 mb-0">/ عرض طلب إنتاج</span>
            </div>
        </div>
    </div>
@endsection

@section('content')
    <div class="row row-sm">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header pb-0">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <h5 class="content-title mb-0">
                            تفاصيل طلب الإنتاج رقم {{ $purchase_invoice->invoice_number }}
                        </h5>

                        <div class="d-flex gap-2 no-print">
                            @can('تعديل فاتورة مشتريات')
                                @if ($purchase_invoice->entag_status_purchase == 0)
                                    <a class="btn btn-outline-success btn-sm ml-2"
                                        href="{{ route('entag-purchase-edit', $purchase_invoice->id) }}"
                                        title="تعديل">
                                        <i class="fa fa-edit"></i> تعديل
                                    </a>
                                @endif
                            @endcan

                            <button type="button" class="btn btn-info btn-sm ml-2" onclick="window.print()">
                                <i class="fa fa-print"></i> طباعة
                            </button>

                            <a href="{{ route('entag-purchase-invoice') }}" class="btn btn-warning btn-sm">
                                <i class="fa fa-arrow-right"></i> رجوع
                            </a>
                        </div>
                    </div>
                </div>

                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-3 mb-3">
                            <strong>رقم الطلبية:</strong>
                            {{ $purchase_invoice->invoice_number }}
                        </div>
                        <div class="col-md-3 mb-3">
                            <strong>تاريخ الطلبية:</strong>
                            {{ $purchase_invoice->invoice_date }}
                        </div>
                        <div class="col-md-3 mb-3">
                            <strong>المخزن:</strong>
                            {{ $purchase_invoice->stock->name ?? '-' }}
                        </div>
                        <div class="col-md-3 mb-3">
                            <strong>حالة الطلبية:</strong>
                            @if ($purchase_invoice->entag_status_purchase == 0)
                                <span class="badge badge-warning">قيد التنفيذ</span>
                            @else
                                <span class="badge badge-success">تم اعتماد الطلب</span>
                            @endif
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table text-md-nowrap table-bordered">
                            <thead>
                                <tr>
                                    <th style="width: 60px;" class="text-center">#</th>
                                    <th>المنتج</th>
                                    <th>الوحدة</th>
                                    <th class="text-center">الكمية</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($purchase_invoice->details as $detail)
                                    <tr>
                                        <td class="text-center">{{ $loop->iteration }}</td>
                                        <td>{{ $detail->product->name ?? '-' }}</td>
                                        <td>{{ $detail->unit->name ?? '-' }}</td>
                                        <td class="text-center">{{ number_format($detail->qty, 4) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center">لا توجد أصناف في هذا الطلب</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            @if ($purchase_invoice->details->count() > 0)
                                <tfoot>
                                    <tr>
                                        <th colspan="3" class="text-left">إجمالي الكمية</th>
                                        <th class="text-center">
                                            {{ number_format($purchase_invoice->details->sum('qty'), 4) }}
                                        </th>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>

                    @if ($sarf_invoices->count() > 0)
                        <h5 class="mt-5 mb-3">أذون صرف الخام المرتبطة بالطلب</h5>

                        <div class="table-responsive">
                            <table class="table text-md-nowrap table-bordered">
                                <thead>
                                    <tr>
                                        <th style="width: 60px;" class="text-center">#</th>
                                        <th>رقم إذن الصرف</th>
                                        <th>التاريخ</th>
                                        <th class="text-center">الإجمالي</th>
                                        <th class="text-center no-print">طباعة</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($sarf_invoices as $sarf_invoice)
                                        <tr>
                                            <td class="text-center">{{ $loop->iteration }}</td>
                                            <td>{{ $sarf_invoice->invoice_number }}</td>
                                            <td>{{ $sarf_invoice->invoice_date }}</td>
                                            <td class="text-center">{{ number_format($sarf_invoice->total_amount, 4) }}</td>
                                            <td class="text-center no-print">
                                                <a class="btn btn-outline-info btn-sm" target="_blank"
                                                    href="{{ route('sarf-kham-print', $sarf_invoice->id) }}"
                                                    title="طباعة">
                                                    <i class="fa fa-print"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
