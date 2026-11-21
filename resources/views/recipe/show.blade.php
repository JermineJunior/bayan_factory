@extends('layouts.app')

@section('css')
    @include('recipe.partials.styles')
@endsection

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
    <div class="recipe-page">
        <div class="rc-head">
            <div class="rc-head-title">
                <div class="rc-head-icon"><i class="fas fa-eye"></i></div>
                <div>
                    <h5>معاينة الوصفة</h5>
                    <span>تفاصيل المنتج النهائي والمواد الخام والخدمات وتكلفة الوحدة</span>
                </div>
            </div>
            <div class="rc-actions">
                <a href="{{ route('recipe.edit', $recipe->id) }}" class="rc-btn rc-btn-primary">
                    <i class="fas fa-edit"></i> تعديل الوصفة
                </a>
                <a href="{{ route('recipe.index') }}" class="rc-btn rc-btn-soft">
                    <i class="fas fa-arrow-right"></i> رجوع للقائمة
                </a>
            </div>
        </div>

        <div class="rc-card">
            <div class="rc-card-head">
                <h6>تفاصيل الوصفة</h6>
                <p>ملخص تكلفة إنتاج وحدة واحدة من المنتج النهائي.</p>
            </div>

            <div class="rc-body">
                <div class="rc-hero">
                    <div class="rc-hero-main">
                        <div class="rc-hero-icon"><i class="fas fa-blender"></i></div>
                        <div>
                            <span class="rc-eyebrow">المنتج النهائي</span>
                            <h4>{{ $recipe->product->name ?? '-' }}</h4>
                            @if ($recipe->notes)
                                <div class="rc-note">
                                    <i class="fas fa-sticky-note"></i>
                                    <span>{{ $recipe->notes }}</span>
                                </div>
                            @else
                                <div class="rc-note">
                                    <i class="fas fa-info-circle"></i>
                                    <span>لا توجد ملاحظات مسجلة على هذه الوصفة.</span>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="rc-stats">
                        <div class="rc-stat">
                            <span>عدد المواد الخام</span>
                            <strong>{{ $recipe->items->count() }}</strong>
                        </div>
                        <div class="rc-stat">
                            <span>عدد الخدمات</span>
                            <strong>{{ $recipe->services->count() }}</strong>
                        </div>
                        <div class="rc-stat">
                            <span>تكلفة المواد</span>
                            <strong>{{ number_format($recipe->materials_cost, 4) }}</strong>
                        </div>
                        <div class="rc-stat">
                            <span>تكلفة الخدمات</span>
                            <strong>{{ number_format($recipe->services_cost, 4) }}</strong>
                        </div>
                        <div class="rc-stat is-primary">
                            <span>إجمالي تكلفة الوحدة</span>
                            <strong>{{ number_format($recipe->total_cost, 4) }}</strong>
                        </div>
                    </div>
                </div>

                <div class="rc-section">
                    <span class="rc-step"><i class="fas fa-clipboard-list"></i></span>
                    <h6>المواد الخام</h6>
                    <small>— {{ $recipe->items->count() }} مادة</small>
                </div>

                <div class="rc-table-wrap">
                    <table class="rc-table">
                        <thead>
                            <tr>
                                <th style="width: 6%">#</th>
                                <th style="width: 30%">المادة الخام</th>
                                <th style="width: 16%">الوحدة</th>
                                <th style="width: 14%">الكمية</th>
                                <th style="width: 16%">السعر</th>
                                <th style="width: 18%">الإجمالي</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recipe->items as $item)
                                @php
                                    $productUnit = \App\Models\ProductUnits::where([
                                        'product_id' => $item->raw_product_id,
                                        'unit_id' => $item->unit_id,
                                    ])->first();
                                    $price = $item->price_override ?? ($productUnit->price ?? 0);
                                @endphp
                                <tr>
                                    <td class="text-center"><span class="rc-row-num">{{ $loop->iteration }}</span></td>
                                    <td>{{ $item->rawProduct->name ?? '-' }}</td>
                                    <td>{{ $item->unit->name ?? '-' }}</td>
                                    <td>{{ number_format($item->qty, 4) }}</td>
                                    <td>{{ number_format($price, 4) }}</td>
                                    <td><span class="rc-amount">{{ number_format($item->qty * $price, 4) }}</span></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6">
                                        <div class="rc-empty" style="display:block">
                                            <i class="fas fa-box-open"></i>
                                            لا توجد مواد خام مسجلة في هذه الوصفة.
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($recipe->items->count())
                    <div class="rc-hint">
                        <i class="fas fa-info-circle"></i>
                        السعر المعروض يشمل أي تعديل يدوي محفوظ على بنود الوصفة.
                    </div>
                @endif

                <div class="rc-divider"></div>

                <div class="rc-section">
                    <span class="rc-step"><i class="fas fa-clipboard-list"></i></span>
                    <h6>الخدمات</h6>
                    <small>— {{ $recipe->services->count() }} خدمة</small>
                </div>

                <div class="rc-table-wrap">
                    <table class="rc-table">
                        <thead>
                            <tr>
                                <th style="width: 6%">#</th>
                                <th style="width: 46%">الخدمة</th>
                                <th style="width: 14%">الكمية</th>
                                <th style="width: 16%">السعر</th>
                                <th style="width: 18%">الإجمالي</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recipe->services as $line)
                                @php
                                    $price = $line->price_override ?? ($line->service->price ?? 0);
                                @endphp
                                <tr>
                                    <td class="text-center"><span class="rc-row-num">{{ $loop->iteration }}</span></td>
                                    <td>{{ $line->service->name ?? '-' }}</td>
                                    <td>{{ number_format($line->qty, 4) }}</td>
                                    <td>{{ number_format($price, 4) }}</td>
                                    <td><span class="rc-amount">{{ number_format($line->qty * $price, 4) }}</span></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5">
                                        <div class="rc-empty" style="display:block">
                                            <i class="fas fa-clipboard-list"></i>
                                            لا توجد خدمات مسجلة في هذه الوصفة.
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
