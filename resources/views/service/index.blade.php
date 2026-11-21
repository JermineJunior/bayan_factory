@extends('layouts.app')

@section('page-header')
    <div class="breadcrumb-header justify-content-between">
        <div class="my-auto">
            <div class="d-flex">
                <h5 class="content-title mb-0 my-auto">الخدمات</h5>
                <span class="text-muted mt-1 tx-13 mr-2 mb-0">/ قائمة الخدمات</span>
            </div>
        </div>
    </div>
@endsection

@section('content')
    <div class="row row-sm">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header pb-0">
                    @if ($errors->any())
                        <div class="alert alert-outline-danger" role="alert">
                            <button aria-label="Close" class="close" data-dismiss="alert" type="button">
                                <span aria-hidden="true">&times;</span></button>
                            @foreach ($errors->all() as $error)
                                <strong>خطأ!</strong> {{ $error }}
                            @endforeach
                        </div>
                    @endif

                    @if (session()->has('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif

                    @if (session()->has('success_created'))
                        <div class="alert alert-success">{{ session('success_created') }}</div>
                    @endif

                    @if (session()->has('success_updated'))
                        <div class="alert alert-success">{{ session('success_updated') }}</div>
                    @endif

                    @if (session()->has('success_deleted'))
                        <div class="alert alert-success">{{ session('success_deleted') }}</div>
                    @endif

                    <div class="d-flex justify-content-between gap-2 my-3">
                        @can('اضافة خدمة انتاج')
                            <a class="btn btn-primary" href="{{ route('service.create') }}">
                                <i class="fa fa-plus"></i>&nbsp;&nbsp;إضافة خدمة
                            </a>
                        @endcan
                        <a href="javascript:history.back()" class="btn btn-warning">
                            <i class="fa fa-arrow-right"></i>&nbsp;&nbsp;رجوع
                        </a>
                    </div>
                </div>

                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped text-md-nowrap">
                            <thead>
                                <tr>
                                    <th style="width: 6%">#</th>
                                    <th>اسم الخدمة</th>
                                    <th>السعر</th>
                                    <th style="width: 12%">الحالة</th>
                                    <th style="width: 18%">العمليات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($services as $service)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $service->name }}</td>
                                        <td>{{ number_format($service->price, 4) }}</td>
                                        <td>
                                            <form action="{{ route('service.toggleStatus', $service->id) }}"
                                                method="POST">
                                                @csrf
                                                <button type="submit"
                                                    class="btn btn-sm btn-{{ $service->status ? 'success' : 'danger' }}">
                                                    {{ $service->status ? 'نشط' : 'غير نشط' }}
                                                </button>
                                            </form>
                                        </td>
                                        <td>
                                            @can('تعديل خدمة انتاج')
                                                <a href="{{ route('service.edit', $service->id) }}"
                                                    class="btn btn-outline-success btn-sm" title="تعديل">
                                                    <i class="fa fa-edit"></i>
                                                </a>
                                            @endcan
                                            @can('حذف خدمة انتاج')
                                                <form action="{{ route('service.destroy', $service->id) }}" method="POST"
                                                    class="d-inline"
                                                    onsubmit="return confirm('هل تريد حذف هذه الخدمة؟ لا يمكن حذف خدمة مستخدمة في وصفة إنتاج، يمكنك تعطيلها بدلاً من ذلك.');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-outline-danger btn-sm" title="حذف">
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                </form>
                                            @endcan
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center">لا توجد خدمات مسجلة.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
