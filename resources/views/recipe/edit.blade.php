@extends('layouts.app')
@section('css')
    <link rel="stylesheet" href="{{ asset('assets/plugins/select2/css/select2.min.css') }}" rel="stylesheet">
@endsection
@section('page-header')
    <div class="breadcrumb-header justify-content-between">
        <div class="my-auto">
            <div class="d-flex">
                <h5 class="content-title mb-0 my-auto">وصفات الإنتاج</h5>
                <span class="text-muted mt-1 tx-13 mr-2 mb-0">/ تعديل وصفة</span>
            </div>
        </div>
    </div>
@endsection

@section('content')
    @php
        $rawData = $rawProducts->map(function ($product) {
            return [
                'id' => $product->id,
                'name' => $product->name,
                'units' => $product->units->map(function ($unit) {
                    return [
                        'id' => $unit->id,
                        'name' => $unit->name,
                        'price' => (float) ($unit->pivot->price ?? 0),
                    ];
                })->values(),
            ];
        })->values();

        $recipeItems = $recipe->items->map(function ($item) {
            $productUnit = \App\Models\ProductUnits::where([
                'product_id' => $item->raw_product_id,
                'unit_id' => $item->unit_id,
            ])->first();

            return [
                'raw_product_id' => $item->raw_product_id,
                'unit_id' => $item->unit_id,
                'qty' => (float) $item->qty,
                'price' => (float) ($item->price_override ?? ($productUnit->price ?? 0)),
            ];
        })->values();
    @endphp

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
                    <form id="recipeForm" action="{{ route('recipe.update', $recipe->id) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="product_id" id="product_id" value="{{ $recipe->product_id }}">

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <span class="tx-danger">*</span><label for="product_select">المنتج النهائي</label>
                                    <select id="product_select" class="form-control" required>
                                        @foreach ($products as $product)
                                            <option @selected($recipe->product_id == $product->id)
                                                value="{{ $product->id }}">{{ $product->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="notes">ملاحظات</label>
                                    <input type="text" name="notes" id="notes" class="form-control"
                                        value="{{ $recipe->notes }}" placeholder="ملاحظات على الوصفة">
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th style="width: 30%">المادة الخام</th>
                                        <th style="width: 18%">الوحدة</th>
                                        <th style="width: 15%">الكمية</th>
                                        <th style="width: 17%">السعر</th>
                                        <th style="width: 15%">الإجمالي</th>
                                        <th style="width: 5%"></th>
                                    </tr>
                                </thead>
                                <tbody id="recipe-rows"></tbody>
                            </table>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <button type="button" id="add-row" class="btn btn-secondary">إضافة مادة خام</button>
                            <div class="d-flex align-items-center">
                                <label class="mb-0 ml-2">إجمالي تكلفة الوحدة</label>
                                <input type="text" id="grand_total" class="form-control" style="width: 180px"
                                    value="0.0000" readonly>
                            </div>
                        </div>

                        <div class="col-12 text-center">
                            <button type="submit" class="btn btn-primary">حفظ</button>
                            <a href="{{ route('recipe.index') }}" class="btn btn-warning">رجوع</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <script>
        const rawData = @json($rawData);
        const itemsData = @json($recipeItems);
        const tbody = document.getElementById('recipe-rows');
        let rowIndex = 0;

        function rawOptions(rawId) {
            return rawData.map(p =>
                `<option value="${p.id}" ${String(p.id) === String(rawId) ? 'selected' : ''}>${p.name}</option>`
            ).join('');
        }

        function unitOptions(rawId, unitId) {
            const raw = rawData.find(p => String(p.id) === String(rawId));
            if (!raw) return '';
            return raw.units.map(u =>
                `<option value="${u.id}" ${String(u.id) === String(unitId) ? 'selected' : ''}>${u.name}</option>`
            ).join('');
        }

        function findUnit(rawId, unitId) {
            const raw = rawData.find(p => String(p.id) === String(rawId));
            if (!raw) return null;
            return raw.units.find(u => String(u.id) === String(unitId)) || null;
        }

        function recalc() {
            let total = 0;
            tbody.querySelectorAll('tr').forEach(tr => {
                const qty = parseFloat(tr.querySelector('.qty').value) || 0;
                const price = parseFloat(tr.querySelector('.price').value) || 0;
                const rowTotal = qty * price;
                tr.querySelector('.row-total').value = rowTotal.toFixed(4);
                total += rowTotal;
            });
            document.getElementById('grand_total').value = total.toFixed(4);
        }

        function addRow(item = null) {
            const idx = rowIndex++;
            const rawId = item ? item.raw_product_id : (rawData[0] ? rawData[0].id : '');
            const unitId = item ? item.unit_id : (rawData[0] && rawData[0].units[0] ? rawData[0].units[0].id : '');

            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>
                    <select name="items[${idx}][raw_product_id]" class="form-control raw-select" required>
                        ${rawOptions(rawId)}
                    </select>
                </td>
                <td>
                    <select name="items[${idx}][unit_id]" class="form-control unit-select" required>
                        ${unitOptions(rawId, unitId)}
                    </select>
                </td>
                <td>
                    <input type="number" name="items[${idx}][qty]" class="form-control qty" step="0.0001" min="0.0001"
                        value="${item ? item.qty : 1}" required>
                </td>
                <td>
                    <input type="number" name="items[${idx}][price]" class="form-control price" step="0.0001" min="0"
                        value="0" required>
                </td>
                <td>
                    <input type="text" class="form-control row-total" value="0.0000" readonly>
                </td>
                <td>
                    <button type="button" class="btn btn-danger remove-row"><i class="fa fa-trash"></i></button>
                </td>
            `;
            tbody.appendChild(tr);

            const rawSelect = tr.querySelector('.raw-select');
            const unitSelect = tr.querySelector('.unit-select');
            const priceInput = tr.querySelector('.price');

            if (item) {
                priceInput.value = item.price;
            } else {
                const unit = findUnit(rawId, unitId);
                priceInput.value = unit ? unit.price : 0;
            }

            rawSelect.addEventListener('change', function() {
                const newRawId = this.value;
                const firstUnit = (rawData.find(p => String(p.id) === String(newRawId)) || {}).units?.[0];
                unitSelect.innerHTML = unitOptions(newRawId, firstUnit ? firstUnit.id : '');
                priceInput.value = firstUnit ? firstUnit.price : 0;
                recalc();
            });

            unitSelect.addEventListener('change', function() {
                const unit = findUnit(rawSelect.value, this.value);
                priceInput.value = unit ? unit.price : 0;
                recalc();
            });

            tr.querySelector('.qty').addEventListener('input', recalc);
            priceInput.addEventListener('input', recalc);
            tr.querySelector('.remove-row').addEventListener('click', function() {
                tr.remove();
                recalc();
            });

            recalc();
        }

        document.getElementById('add-row').addEventListener('click', function() {
            addRow();
        });

        const productSelect = document.getElementById('product_select');
        productSelect.addEventListener('change', function() {
            document.getElementById('product_id').value = this.value;
        });

        if (itemsData.length) {
            itemsData.forEach(item => addRow(item));
        } else {
            addRow();
        }
    </script>
@endsection
