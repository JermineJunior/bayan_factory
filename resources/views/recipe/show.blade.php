@extends('layouts.app')
@section('page-header')
    <div class="breadcrumb-header justify-content-between">
        <div class="my-auto">
            <div class="d-flex">
                <h5 class="content-title mb-0 my-auto">وصفات الإنتاج</h5>
                <span class="text-muted mt-1 tx-13 mr-2 mb-0">/ معاينة وصفة</span>
            </div>
        </div>
    </div>
@endsection

@section('content')
    <div class="row row-sm">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-3">
                        <h4 class="mb-0">المنتج النهائي: {{ $recipe->product->name ?? '-' }}</h4>
                        <div>
                            <a class="btn btn-outline-success btn-sm"
                                href="{{ route('recipe.edit', $recipe->id) }}">تعديل</a>
                            <a class="btn btn-warning btn-sm" href="{{ route('recipe.index') }}">رجوع</a>
                        </div>
                    </div>

                    @if ($recipe->notes)
                        <p class="text-muted">ملاحظات: {{ $recipe->notes }}</p>
                    @endif

                    <div class="table-responsive">
                        <table class="table table-bordered text-md-nowrap">
                            <thead>
                                <tr>
                                    <th style="width: 7%">#</th>
                                    <th>المادة الخام</th>
                                    <th>الوحدة</th>
                                    <th>الكمية</th>
                                    <th>السعر</th>
                                    <th>الإجمالي</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($recipe->items as $item)
                                    @php
                                        $productUnit = \App\Models\ProductUnits::where([
                                            'product_id' => $item->raw_product_id,
                                            'unit_id' => $item->unit_id,
                                        ])->first();
                                        $price = $item->price_override ?? ($productUnit->price ?? 0);
                                    @endphp
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $item->rawProduct->name ?? '-' }}</td>
                                        <td>{{ $item->unit->name ?? '-' }}</td>
                                        <td>{{ number_format($item->qty, 4) }}</td>
                                        <td>{{ number_format($price, 4) }}</td>
                                        <td>{{ number_format($item->qty * $price, 4) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="5" class="text-center">إجمالي تكلفة الوحدة</th>
                                    <th>{{ number_format($recipe->total_cost, 4) }}</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
