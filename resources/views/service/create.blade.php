@extends('layouts.app')

@section('page-header')
    <div class="breadcrumb-header justify-content-between">
        <div class="my-auto">
            <div class="d-flex">
                <h5 class="content-title mb-0 my-auto">الخدمات</h5>
                <span class="text-muted mt-1 tx-13 mr-2 mb-0">/ إضافة خدمة</span>
            </div>
        </div>
    </div>
@endsection

@section('content')
    <div class="row row-sm" style="min-height: calc(100vh - 200px)">
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header pb-0">
                    <h6 class="content-title mb-3">إضافة خدمة جديدة</h6>
                </div>
                <div class="card-body">
                    @if ($errors->any())
                        <div class="alert alert-outline-danger" role="alert">
                            <button aria-label="Close" class="close" data-dismiss="alert" type="button">
                                <span aria-hidden="true">&times;</span></button>
                            @foreach ($errors->all() as $error)
                                <strong>خطأ!</strong> {{ $error }}
                            @endforeach
                        </div>
                    @endif

                    <form action="{{ route('service.store') }}" method="POST">
                        @csrf
                        <div class="form-group">
                            <span class="tx-danger">*</span><label for="name">اسم الخدمة</label>
                            <input type="text" name="name" id="name" class="form-control"
                                value="{{ old('name') }}" placeholder="مثال: عمالة، كهرباء، تشغيل" required>
                        </div>
                        <div class="form-group">
                            <span class="tx-danger">*</span><label for="price">سعر الخدمة</label>
                            <input type="number" name="price" id="price" class="form-control" step="0.0001"
                                min="0" value="{{ old('price') }}" placeholder="0.0000" required>
                        </div>
                        <div class="d-flex gap-2 mt-4">
                            <button type="submit" class="btn btn-primary ml-2">حفظ</button>
                            <a href="{{ route('service.index') }}" class="btn btn-warning">رجوع</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
