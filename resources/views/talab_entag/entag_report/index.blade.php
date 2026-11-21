@extends('layouts.app')

@section('css')
    <link href="{{ URL::asset('assets/plugins/select2/css/select2.min.css') }}" rel="stylesheet">
@endsection

@section('page-header')
    <!-- breadcrumb -->
    <div class="breadcrumb-header justify-content-between">
        <div class="my-auto">
            <div class="d-flex">
                <h5 class="content-title mb-0 my-auto"> 
                    تقارير الانتاج
            </div>
        </div>
    </div>
    <!-- breadcrumb -->
@endsection
@section('content')
    <!-- row opened -->
    <div class="row row-sm">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header pb-0">
                    <div class="d-flex justify-content-between gap-2">


                        <a href="javascript:history.back()" class="btn btn-warning">
                            <i class="fa fa-arrow-right"></i>&nbsp;&nbsp;رجوع
                        </a>
                    </div>
                    <div class="col-lg-12 col-md-12">
                        <div class="card-body">
                            <form method="POST" action="{{ route('entag-purchase-report-show') }}" id="demo-form2"
                                class="form-horizontal form-label-left">
                                @csrf
                                <div class="row">
                                    <div class="col-12 mb-2">
                                        <select name="report_type" class="form-control" required>
                                            <option value="" selected disabled>--إختر نوع التقرير --</option>
                                                <option value="1">الخام المستهلك حسب الفترة</option>
                                                <option value="2">الانتاج حسب الفترة</option>
                                                <option value="3">المصروفات الماليه للانتاج حسب الفترة</option>
                                                <option value="4">تكلفة الإنتاج حسب الفترة</option>
                                        </select>
                                    </div>
                                    <div class="col-6">
                                        <span class="tx-danger">*</span><label for="inputName" class="control-label"> تاريخ
                                            البداية
                                        </label>
                                        <input type="date" name="start" value="<?php echo date('Y-m-d'); ?>"
                                            class="form-control" required>
                                    </div>
                                    </br>
                                    <div class="col-6">
                                        <span class="tx-danger">*</span><label for="inputName" class="control-label"> تاريخ
                                            النهاية
                                        </label>
                                        <input type="date" name="end" value="<?php echo date('Y-m-d'); ?>"
                                            class="form-control" required>
                                    </div>
                                    <div class="col-12 mt-3">
                                        <label for="product_id" class="control-label">المنتج النهائي (اختياري - لتقرير
                                            تكلفة الإنتاج)</label>
                                        <select name="product_id" id="product_id" class="form-control">
                                            <option value="">كل المنتجات</option>
                                            @foreach ($products as $product)
                                                <option value="{{ $product->id }}">{{ $product->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                </br>

                                <div class="d-flex justify-content-center">
                                    <button type="submit" class="btn btn-primary"> بـحـث</button>
                                </div>
                            </form>
                        </div>
                    </div>

                </div>
            </div>
        </div>
        <!--/div-->
        <!-- row closed -->
    </div>
    </div>
    <!-- Container closed -->
    </div>
    <!-- main-content closed -->
@endsection

@section('js')
    <script src="{{ URL::asset('assets/plugins/select2/js/select2.min.js') }}"></script>
    <script>
        $('select').select2();
    </script>
@endsection
