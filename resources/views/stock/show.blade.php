@extends('layouts.app')
@section('css')
    <link href="{{ URL::asset('assets/plugins/datatable/css/dataTables.bootstrap4.min.css') }}" rel="stylesheet" />
    <link href="{{ URL::asset('assets/plugins/datatable/css/responsive.bootstrap4.min.css') }}" rel="stylesheet" />
    <link href="{{ URL::asset('assets/plugins/datatable/css/jquery.dataTables.min.css') }}" rel="stylesheet">
    <link href="{{ URL::asset('assets/plugins/datatable/css/responsive.dataTables.min.css') }}" rel="stylesheet">
@endsection

@section('page-header')
    <div class="breadcrumb-header justify-content-between">
        <div class="my-auto">
            <div class="d-flex">
                <h5 class="content-title mb-0 my-auto">ادارة المخزون</h5><span class="text-muted mt-1 tx-13 mr-2 mb-0">/
                    عرض المخزن</span>
            </div>
        </div>
        <a href="{{ route('stock.index') }}" class="btn btn-warning">
            <i class="fa fa-arrow-right"></i>&nbsp;&nbsp;رجوع
        </a>
    </div>
@endsection

@section('content')
    <div class="row row-sm">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header pb-0">
                    <div class="d-flex justify-content-between align-items-center">
                        <h4 class="content-title mb-0">{{ $stock->name }}</h4>
                        <span class="badge badge-{{ $stock->status ? 'success' : 'danger' }}">
                            {{ $stock->status ? 'نشط' : 'غير نشط' }}
                        </span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-3 mb-3">
                            <div class="border rounded p-3 h-100">
                                <span class="text-muted d-block mb-1">كود المخزن</span>
                                <strong>#{{ $stock->id }}</strong>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="border rounded p-3 h-100">
                                <span class="text-muted d-block mb-1">تاريخ الإنشاء</span>
                                <strong>{{ $stock->created_at->format('Y-m-d') }}</strong>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="border rounded p-3 h-100">
                                <span class="text-muted d-block mb-1">إجمالي الأصناف</span>
                                <strong>{{ $totalProducts }}</strong>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="border rounded p-3 h-100">
                                <span class="text-muted d-block mb-1">أصناف متوفرة / غير متوفرة</span>
                                <strong class="text-success">{{ $availableProducts }}</strong>
                                <span class="text-muted">/</span>
                                <strong class="text-danger">{{ $unavailableProducts }}</strong>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0">المنتجات الموجودة في المخزن</h5>
                        <label class="mb-0 d-flex align-items-center" style="gap: 8px; cursor: pointer;">
                            <input type="checkbox" id="availableOnly" style="margin: 0; position: static;">
                            <span>المتوفر فقط</span>
                        </label>
                    </div>
                    <div class="table-responsive">
                        <table class="table text-md-nowrap" id="example1">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>الباركود</th>
                                    <th>اسم المنتج</th>
                                    <th>التصنيف</th>
                                    <th>الكمية المتوفرة</th>
                                    <th>حد الطلب</th>
                                    <th>الحالة</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($stock->products as $product)
                                    <tr data-available="{{ $product->pivot->quantity > 0 ? 1 : 0 }}">
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $product->barcode }}</td>
                                        <td>{{ $product->name }}</td>
                                        <td>{{ $product->category?->name }}</td>
                                        <td data-order="{{ $product->pivot->quantity }}">
                                            {{ $product->units->isNotEmpty()
                                                ? $product->convertQuantity($product->pivot->quantity)
                                                : $product->pivot->quantity }}
                                        </td>
                                        <td>{{ $product->reorder_level }}</td>
                                        <td>
                                            @if ($product->pivot->quantity <= 0)
                                                <span class="badge badge-danger">غير متوفر</span>
                                            @elseif ($product->reorder_level > 0 && $product->pivot->quantity < $product->reorder_level)
                                                <span class="badge badge-warning">منخفض</span>
                                            @else
                                                <span class="badge badge-success">متوفر</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <script src="{{ URL::asset('assets/plugins/datatable/js/jquery.dataTables.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datatable/js/dataTables.bootstrap4.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datatable/js/dataTables.responsive.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datatable/js/responsive.bootstrap4.js') }}"></script>
    <script src="{{ URL::asset('assets/js/table-data.js') }}"></script>
    <script>
        $(function() {
            $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
                if (settings.nTable.id !== 'example1' || !$('#availableOnly').is(':checked')) {
                    return true;
                }

                return $(settings.aoData[dataIndex].nTr).data('available') === 1;
            });

            $('#availableOnly').on('change', function() {
                $('#example1').DataTable().draw();
            });
        });
    </script>
@endsection
