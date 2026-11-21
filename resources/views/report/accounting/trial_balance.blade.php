@extends('layouts.app')

@section('css')
    <link rel="stylesheet"
        href="{{ asset('assets/css/print-document.css') }}?v={{ filemtime(public_path('assets/css/print-document.css')) }}">
@endsection

@section('page-header')
    <div class="breadcrumb-header justify-content-between">
        <div class="my-auto">
            <div class="d-flex">
                <h5 class="content-title mb-0 my-auto">الحسابات</h5><span class="text-muted mt-1 tx-13 mr-2 mb-0">/ ميزان
                    المراجعة</span>
            </div>
        </div>
    </div>
@endsection

@section('content')
    <div class="row row-sm">
        <div class="col-md-12 col-xl-12">
            <div class="main-content-body-invoice" id="print">
                <div class="card card-invoice">
                    <div class="card-body">
                        <div class="invoice-header">
                            <h1 class="invoice-title">ميزان المراجعة</h1>
                            <div class="billed-from">
                                @if (GeneralSiteSettings('logo'))
                                    <div class="col">
                                        <img class="img-bill" style="width: 240px; height: 240px;"
                                            src="{{ asset('image/logo/' . GeneralSiteSettings('logo')) }}" />
                                    </div>
                                @endif
                                <br />
                                <h5>{{ GeneralSiteSettings('name') }}</h5>
                                <p>
                                    هاتف : {{ GeneralSiteSettings('phone') }}<br>
                                    البريد الإلكتروني: {{ GeneralSiteSettings('email') }}
                                </p>
                            </div>
                        </div>

                        @if (abs($total_madin_amount - $total_dain_amount) > 0.01)
                            <div class="alert alert-danger" role="alert">
                                الميزان غير متوازن، الفرق = {{ number_format(abs($total_madin_amount - $total_dain_amount), 2) }}
                            </div>
                        @endif

                        <div class="table-responsive">
                            <table class="table table-bordered table-striped mg-b-0 text-md-nowrap">
                                <thead>
                                    <tr>
                                        <th style="font-size: 14px">الحساب الرئيسي</th>
                                        <th style="font-size: 14px">الحساب الفرعي</th>
                                        <th style="font-size: 14px">الحساب</th>
                                        <th style="font-size: 14px">مدين</th>
                                        <th style="font-size: 14px">دائن</th>
                                        <th style="font-size: 14px">الرصيد</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($items as $item)
                                        <tr>
                                            <td>{{ $item->tree2_name }}</td>
                                            <td>{{ $item->tree3_name }}</td>
                                            <td>{{ $item->tree4_name }}</td>
                                            <td>{{ number_format($item->total_madin, 2) }}</td>
                                            <td>{{ number_format($item->total_dain, 2) }}</td>
                                            <td>
                                                @if ($item->total_deferend > 0)
                                                    {{ number_format($item->total_deferend, 2) }} مدين
                                                @elseif ($item->total_deferend < 0)
                                                    <span class="text-danger">
                                                        {{ number_format(abs($item->total_deferend), 2) }} دائن
                                                    </span>
                                                @else
                                                    متزن
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center">لا توجد بيانات</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <th colspan="3">الإجمالي</th>
                                        <th>{{ number_format($total_madin_amount, 2) }}</th>
                                        <th>{{ number_format($total_dain_amount, 2) }}</th>
                                        <th>
                                            @if ($total_deferend_amount > 0)
                                                {{ number_format($total_deferend_amount, 2) }} مدين
                                            @elseif ($total_deferend_amount < 0)
                                                <span class="text-danger">
                                                    {{ number_format(abs($total_deferend_amount), 2) }} دائن
                                                </span>
                                            @else
                                                متزن
                                            @endif
                                        </th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <button class="btn btn-primary float-left mt-3 mr-2 no-print" id="print_Button"
                            onclick="window.print()">
                            <i class="mdi mdi-printer ml-1"></i> طبـاعة
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
