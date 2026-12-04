@extends('layouts.app')
@section('css')
    <!-- Internal Data table css -->
@endsection
<link rel="stylesheet" href="{{ asset('assets/plugins/select2/css/select2.min.css') }}" rel="stylesheet">
@section('page-header')
    <!-- breadcrumb -->
    <div class="breadcrumb-header justify-content-between">
        <div class="my-auto">
            <div class="d-flex">
                <h5 class="content-title mb-0 my-auto">المواد الخام</h5>
                <span class="text-muted mt-1 tx-13 mr-2 mb-0">/ تعديل مادة خام</span>
            </div>
        </div>
    </div>
    <!-- breadcrumb -->
@endsection

@section('content')
    <div class="row row-sm">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header pb-0">
                    @if ($errors->any())
                        <div class="alert alert-outline-danger" role="alert">
                            <button aria-label="Close" class="close" data-dismiss="alert" type="button">
                                <span aria-hidden="true">&times;</span>
                            </button>
                            @foreach ($errors->all() as $error)
                                <strong>خطأ!</strong> {{ $error }}
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="card-body">
                    <form id="productForm" action="{{ route('raw-material.update', $product->id) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="category_id" value="1">
                        <div class="row">
                            <!-- Barcode -->
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label for="barcode">باركود المادة الخام</label>
                                    <input type="text" name="barcode" id="barcode" class="form-control"
                                        value="{{ $product->barcode }}" placeholder="ادخل باركود المادة الخام" autocomplete="off">
                                </div>
                            </div>
                            <!-- Name -->
                            <div class="col-md-4">
                                <div class="form-group">
                                    <span class="tx-danger">*</span><label for="name">اسم المادة الخام</label>
                                    <input type="text" name="name" id="name" class="form-control"
                                        value="{{ $product->name }}" placeholder="ادخل اسم المادة الخام" autocomplete="off"
                                        required>
                                </div>
                            </div>
                            <!-- Product Type -->
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="product_type_id">نوع المادة الخام</label>
                                    <select class="form-control" name="product_type_id" id="product_type_id">
                                        <option value="">بدون نوع</option>
                                        @foreach ($productTypes->where('category_id', 1) as $productType)
                                            <option value="{{ $productType->id }}"
                                                {{ old('product_type_id', $product->product_type_id) == $productType->id ? 'selected' : '' }}>
                                                {{ $productType->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <!-- Reorder Level -->
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="reorder_level">إعادة الطلب </label>
                                    <div class="input-group">
                                        <input type="number" name="reorder_level" id="reorder_level" class="form-control"
                                            value="{{ $reorder_level }}" style="flex: 2" placeholder="ادخل اعادة حد الطلب">
                                        <select name="unit_reorder_level" id="unit_reorder_level" class="form-control"
                                            style="flex: 1">
                                            @foreach ($units as $unit)
                                                <option @selected($product->unit_reorder_level == $unit->id)
                                                    value="{{ $unit->id }}">{{ $unit->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <!-- Units Section -->
                            <div id="unit-rows" class="col-12">
                                <br>
                                <br>
                                <br>
                                @foreach ($product->units as $item)
                                    <div class="unit-row mb-3">
                                        <div class="row align-items-end">
                                            <div class="col-md-2">
                                                <label class="form-label">الوحدة</label>
                                                <select name="units[{{ $loop->index }}][unit_id]"
                                                    class="form-control product_unit">
                                                    @foreach ($units as $unit)
                                                        <option @selected($item->id == $unit->id)
                                                            value="{{ $unit->id }}">{{ $unit->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div class="col-md-2">
                                                <label class="form-label">سعر الشراء (دولار)</label>
                                                <input type="text" name="units[{{ $loop->index }}][price_purchase_usd]"
                                                    class="form-control product_price_purchase_usd"
                                                    value="{{ number_format($item->pivot->price_purchase_usd ?? 0) }}">
                                            </div>

                                            <div class="col-md-2">
                                                <label class="form-label">سعر البيع (دولار)</label>
                                                <input type="text" name="units[{{ $loop->index }}][price_usd]"
                                                    class="form-control product_price_usd"
                                                    value="{{ number_format($item->pivot->price_usd ?? 0) }}">
                                            </div>

                                            <div class="col-md-2">
                                                <label class="form-label">سعر الشراء (جنيه)</label>
                                                <input type="text" name="units[{{ $loop->index }}][price_purchase]"
                                                    class="form-control product_price_purchase"
                                                    value="{{ number_format($item->pivot->price_purchase ?? 0) }}">
                                            </div>

                                            <div class="col-md-2">
                                                <label class="form-label">سعر البيع او الاستهلاك (جنيه)</label>
                                                <input type="text" name="units[{{ $loop->index }}][price]"
                                                    class="form-control product_price"
                                                    value="{{ number_format($item->pivot->price ?? 0) }}">
                                            </div>

                                            <div class="col-md-2">
                                                <label class="form-label">معامل الوحدة</label>
                                                <div class="d-flex gap-2">
                                                    <input type="text" name="units[{{ $loop->index }}][conversion_factor]"
                                                        class="form-control product_conversion_factor"
                                                        value="{{ number_format($item->pivot->conversion_factor ?? 0) }}"
                                                        {{ $loop->first ? 'readonly' : '' }}>
                                                    @if (!$loop->first)
                                                        <button type="button" class="btn btn-danger remove-unit-row"
                                                            title="حذف"><i class="fa fa-trash"></i></button>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <div class="col-12">
                                <button type="button" id="add-unit-row" class="btn btn-secondary mb-3">إضافة وحدة</button>
                            </div>
                            <div class="col-12 text-center">
                                <button type="submit" class="btn btn-primary">حفظ</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <script src="{{ URL::asset('assets/plugins/select2/js/select2.min.js') }}"></script>

    <script>
        $(document).ready(function() {
            $('select').select2();
            let unitIndex = {{ $product->units->count() }};

            $('#add-unit-row').click(function() {
                let unitRow = `<div class="unit-row mb-3">
                                    <div class="row align-items-end">
                                        <div class="col-md-2">
                                            <label class="form-label">الوحدة</label>
                                            <select name="units[${unitIndex}][unit_id]" class="form-control product_unit">
                                                @foreach ($units as $unit)
                                                    <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label">سعر الشراء (دولار)</label>
                                            <input type="text" name="units[${unitIndex}][price_purchase_usd]" class="form-control product_price_purchase_usd" value="0">
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label">سعر البيع (دولار)</label>
                                            <input type="text" name="units[${unitIndex}][price_usd]" class="form-control product_price_usd" value="0">
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label">سعر الشراء (جنيه)</label>
                                            <input type="text" name="units[${unitIndex}][price_purchase]" class="form-control product_price_purchase" value="0">
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label">سعر البيع او الاستهلاك (جنيه)</label>
                                            <input type="text" name="units[${unitIndex}][price]" class="form-control product_price" value="0">
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label">معامل الوحدة</label>
                                            <div class="d-flex gap-2">
                                                <input type="text" name="units[${unitIndex}][conversion_factor]" class="form-control product_conversion_factor" required placeholder="كم تساوي">
                                                <button type="button" class="btn btn-danger remove-unit-row" title="حذف"><i class="fa fa-trash"></i></button>
                                            </div>
                                        </div>
                                    </div>
                                </div>`;

                $('#unit-rows').append(unitRow);
                $('#unit-rows .unit-row').last().find('select').select2();
                unitIndex++;
            });

            $(document).on('click', '.remove-unit-row', function() {
                $(this).closest('.unit-row').remove();
            });

            document.getElementById('productForm').addEventListener('submit', function(e) {
                document.querySelectorAll('.product_price, .product_price_purchase, .product_price_usd, .product_price_purchase_usd, .product_conversion_factor')
                    .forEach(el => {
                        if (el.value) {
                            el.value = el.value.replace(/,/g, '');
                        }
                    });
            });
        });
    </script>
@endsection
