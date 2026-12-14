@extends('layouts.app')

@section('css')
    <link href="{{ URL::asset('assets/plugins/notify/css/notifIt.css') }}" rel="stylesheet" />
    <link rel="stylesheet" href="{{ asset('assets/plugins/select2/css/select2.min.css') }}" rel="stylesheet">
    <link href="{{ URL::asset('assets/plugins/datatable/css/dataTables.bootstrap4.min.css') }}" rel="stylesheet" />
    <link href="{{ URL::asset('assets/plugins/datatable/css/buttons.bootstrap4.min.css') }}" rel="stylesheet">
    <link href="{{ URL::asset('assets/plugins/datatable/css/responsive.bootstrap4.min.css') }}" rel="stylesheet" />
    <link href="{{ URL::asset('assets/plugins/datatable/css/jquery.dataTables.min.css') }}" rel="stylesheet">
    <link href="{{ URL::asset('assets/plugins/datatable/css/responsive.dataTables.min.css') }}" rel="stylesheet">
    @include('invoices.partials.styles')
@endsection

@section('page-header')
    <div class="breadcrumb-header justify-content-between">
        <div class="my-auto">
            <div class="d-flex align-items-center flex-wrap">
                <h5 class="content-title mb-0 my-auto">إدارة فواتير المبيعات</h5>
                <span class="text-muted mt-1 tx-13 mr-2 mb-0">/ فاتورة مبيعات جديدة</span>
            </div>
        </div>
        <div class="my-auto">
            <span class="badge badge-primary px-3 py-2" style="border-radius: 999px;">فاتورة جديدة</span>
        </div>
    </div>
@endsection

@section('content')
    @include('sale.partials.form')
@endsection

@section('js')
    @include('sale.partials.scripts')
@endsection
