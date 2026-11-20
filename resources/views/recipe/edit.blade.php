@extends('layouts.app')

@section('css')
    <link rel="stylesheet" href="{{ asset('assets/plugins/select2/css/select2.min.css') }}" rel="stylesheet">
    @include('recipe.partials.styles')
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

    <div class="recipe-page">
        <div class="rc-head">
            <div class="rc-head-title">
                <div class="rc-head-icon"><i class="fas fa-edit"></i></div>
                <div>
                    <h5>تعديل وصفة إنتاج</h5>
                    <span>حدّث بيانات الوصفة أو المواد الخام والمبالغ المرتبطة بها</span>
                </div>
            </div>
            <a href="{{ route('recipe.index') }}" class="rc-btn rc-btn-soft">
                <i class="fas fa-arrow-right"></i> رجوع للقائمة
            </a>
        </div>

        <div class="rc-card">
            <div class="rc-card-head">
                <h6>بيانات الوصفة</h6>
                <p>الأسعار تُجلب تلقائيًا من سعر وحدة المادة الخام ويمكن تعديلها يدويًا.</p>
            </div>

            <div class="rc-body">
                @if ($errors->any())
                    <div class="rc-alert" role="alert">
                        <i class="fas fa-exclamation-circle"></i>
                        <span>
                            @foreach ($errors->all() as $error)
                                {{ $error }}<br>
                            @endforeach
                        </span>
                    </div>
                @endif

                @if ($rawProducts->isEmpty())
                    <div class="rc-alert" role="alert">
                        <i class="fas fa-exclamation-circle"></i>
                        <span>لا توجد مواد خام متاحة، أضف المواد الخام أولًا.</span>
                    </div>
                @endif

                <form id="recipeForm" action="{{ route('recipe.update', $recipe->id) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="rc-section">
                        <span class="rc-step">1</span>
                        <h6>المنتج النهائي</h6>
                    </div>

                    <div class="row">
                        <div class="col-md-7">
                            <div class="form-group">
                                <label class="rc-label" for="product_select">المنتج النهائي <span class="req">*</span></label>
                                <select id="product_select" name="product_id" class="rc-control select2" required>
                                    @foreach ($products as $product)
                                        <option value="{{ $product->id }}"
                                            @selected(old('product_id', $recipe->product_id) == $product->id)>
                                            {{ $product->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-5">
                            <div class="form-group">
                                <label class="rc-label" for="notes">ملاحظات الوصفة</label>
                                <input type="text" name="notes" id="notes" class="rc-control"
                                    value="{{ old('notes', $recipe->notes) }}" placeholder="ملاحظات اختيارية على الوصفة">
                            </div>
                        </div>
                    </div>

                    <div class="rc-divider"></div>

                    <div class="rc-section">
                        <span class="rc-step">2</span>
                        <h6>المواد الخام</h6>
                        <small>— عدّل الوحدات والكميات والأسعار حسب الحاجة</small>
                    </div>

                    <div class="rc-table-wrap">
                        <table class="rc-table">
                            <thead>
                                <tr>
                                    <th style="width: 5%">#</th>
                                    <th style="width: 28%">المادة الخام</th>
                                    <th style="width: 16%">الوحدة</th>
                                    <th style="width: 14%">الكمية</th>
                                    <th style="width: 15%">السعر</th>
                                    <th style="width: 16%">الإجمالي</th>
                                    <th style="width: 6%"></th>
                                </tr>
                            </thead>
                            <tbody id="recipe-rows"></tbody>
                        </table>
                    </div>

                    <div id="rc-empty" class="rc-empty">
                        <i class="fas fa-box-open"></i>
                        لا توجد مواد خام بعد، اضغط على "إضافة مادة خام" للبدء.
                    </div>

                    <div class="rc-hint">
                        <i class="fas fa-info-circle"></i>
                        يتم حساب إجمالي كل بند تلقائيًا من حاصل ضرب الكمية في السعر.
                    </div>

                    <div class="rc-footer">
                        <div>
                            <span class="rc-total-label">إجمالي تكلفة الوحدة</span>
                            <div class="rc-total-value"><span id="grand_total">0.0000</span></div>
                        </div>
                        <div class="rc-actions">
                            <button type="button" id="add-row" class="rc-btn rc-btn-add">
                                <i class="fas fa-plus"></i> إضافة مادة خام
                            </button>
                            <button type="submit" class="rc-btn rc-btn-primary">
                                <i class="fas fa-save"></i> تحديث الوصفة
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <script src="{{ URL::asset('assets/plugins/select2/js/select2.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/select2/js/i18n/ar.js') }}"></script>
    <script>
        (function() {
            const rawData = @json($rawData);
            const itemsData = @json($recipeItems);
            const tbody = document.getElementById('recipe-rows');
            const emptyState = document.getElementById('rc-empty');
            const addBtn = document.getElementById('add-row');
            const form = document.getElementById('recipeForm');
            let rowIndex = 0;

            const select2Options = {
                width: '100%',
                dir: 'rtl',
                language: 'ar'
            };

            function escapeHtml(value) {
                return String(value).replace(/[&<>"']/g, function(char) {
                    return {
                        '&': '&amp;',
                        '<': '&lt;',
                        '>': '&gt;',
                        '"': '&quot;',
                        "'": '&#39;'
                    } [char];
                });
            }

            function rawOptions(rawId) {
                return rawData.map(p =>
                    `<option value="${p.id}" ${String(p.id) === String(rawId) ? 'selected' : ''}>${escapeHtml(p.name)}</option>`
                ).join('');
            }

            function unitOptions(rawId, unitId) {
                const raw = rawData.find(p => String(p.id) === String(rawId));
                if (!raw) return '';
                return raw.units.map(u =>
                    `<option value="${u.id}" ${String(u.id) === String(unitId) ? 'selected' : ''}>${escapeHtml(u.name)}</option>`
                ).join('');
            }

            function findUnit(rawId, unitId) {
                const raw = rawData.find(p => String(p.id) === String(rawId));
                if (!raw) return null;
                return raw.units.find(u => String(u.id) === String(unitId)) || null;
            }

            function updateRowNumbers() {
                tbody.querySelectorAll('tr').forEach((tr, index) => {
                    tr.querySelector('.rc-row-num').textContent = index + 1;
                });
            }

            function toggleEmptyState() {
                const hasRows = tbody.querySelectorAll('tr').length > 0;
                emptyState.style.display = hasRows ? 'none' : 'block';
                emptyState.classList.remove('is-error');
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
                document.getElementById('grand_total').textContent = total.toFixed(4);
            }

            function addRow(item = null) {
                if (!rawData.length) {
                    toggleEmptyState();
                    return;
                }

                const idx = rowIndex++;
                const rawId = item ? item.raw_product_id : rawData[0].id;
                const unitId = item ? item.unit_id : (rawData[0].units[0] ? rawData[0].units[0].id : '');

                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td class="text-center"><span class="rc-row-num"></span></td>
                    <td>
                        <select name="items[${idx}][raw_product_id]" class="rc-control raw-select" required>
                            ${rawOptions(rawId)}
                        </select>
                    </td>
                    <td>
                        <select name="items[${idx}][unit_id]" class="rc-control unit-select" required>
                            ${unitOptions(rawId, unitId)}
                        </select>
                    </td>
                    <td>
                        <input type="number" name="items[${idx}][qty]" class="rc-control qty" step="0.0001" min="0.0001"
                            value="${item ? item.qty : 1}" required>
                    </td>
                    <td>
                        <input type="number" name="items[${idx}][price]" class="rc-control price" step="0.0001" min="0"
                            value="0" required>
                    </td>
                    <td>
                        <input type="text" class="rc-control rc-row-total row-total" value="0.0000" readonly>
                    </td>
                    <td class="text-center">
                        <button type="button" class="rc-del remove-row" title="حذف المادة">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                `;
                tbody.appendChild(tr);

                const rawSelect = tr.querySelector('.raw-select');
                const unitSelect = tr.querySelector('.unit-select');
                const priceInput = tr.querySelector('.price');

                $(rawSelect).select2(select2Options);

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
                    updateRowNumbers();
                    toggleEmptyState();
                    recalc();
                });

                updateRowNumbers();
                toggleEmptyState();
                recalc();
            }

            addBtn.addEventListener('click', function() {
                addRow();
                const lastRow = tbody.querySelector('tr:last-child');
                if (lastRow) {
                    lastRow.scrollIntoView({
                        behavior: 'smooth',
                        block: 'nearest'
                    });
                }
            });

            form.addEventListener('submit', function(event) {
                if (!tbody.querySelector('tr')) {
                    event.preventDefault();
                    emptyState.classList.add('is-error');
                    emptyState.style.display = 'block';
                    emptyState.scrollIntoView({
                        behavior: 'smooth',
                        block: 'center'
                    });
                }
            });

            $('#product_select').select2(select2Options);

            if (itemsData.length) {
                itemsData.forEach(item => addRow(item));
            } else if (rawData.length) {
                addRow();
            } else {
                toggleEmptyState();
            }
        })();
    </script>
@endsection
