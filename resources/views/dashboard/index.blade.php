@extends('layouts.app')

@section('css')
    <style>
        body.main-body,
        .main-content.app-content {
            background: #F7F8FA !important;
        }

        .dashboard-page {
            color: #101828;
            font-family: 'Cairo', sans-serif;
            padding-bottom: 1rem;
        }

        .dashboard-page .tabular {
            font-variant-numeric: tabular-nums;
            font-feature-settings: 'tnum';
        }

        .dashboard-header {
            align-items: center;
            display: flex;
            gap: 1rem;
            justify-content: space-between;
            margin-bottom: 1.15rem;
        }

        .dashboard-eyebrow {
            color: #667085;
            display: block;
            font-size: .72rem;
            font-weight: 600;
            letter-spacing: .02em;
            margin-bottom: .25rem;
        }

        .dashboard-header h1 {
            color: #101828;
            font-size: 1.35rem;
            font-weight: 700;
            line-height: 1.35;
            margin: 0;
        }

        .date-pill {
            align-items: center;
            background: #FFFFFF;
            border: 1px solid #E4E7EC;
            border-radius: 999px;
            color: #344054;
            display: inline-flex;
            font-size: .78rem;
            gap: .5rem;
            padding: .52rem .9rem;
            white-space: nowrap;
        }

        .date-pill i {
            color: #667085;
            font-size: .95rem;
        }

        .date-pill .date-chevron {
            color: #98A2B3;
            font-size: .65rem;
            margin-right: .15rem;
        }

        .metric-card,
        .section-card {
            background: #FFFFFF;
            border: 1px solid #E4E7EC;
            border-radius: 12px;
        }

        .metric-card {
            height: 100%;
            padding: 1.1rem 1.15rem 1rem;
        }

        .metric-head {
            align-items: flex-start;
            display: flex;
            gap: .75rem;
            justify-content: space-between;
            margin-bottom: 1.05rem;
        }

        .metric-label {
            color: #667085;
            font-size: .78rem;
            font-weight: 600;
            margin: 0 0 .5rem;
        }

        .metric-value {
            color: #101828;
            font-size: 1.5rem;
            font-variant-numeric: tabular-nums;
            font-weight: 700;
            letter-spacing: -.02em;
            line-height: 1.25;
            margin: 0;
            white-space: nowrap;
        }

        .metric-icon {
            color: #98A2B3;
            flex: 0 0 auto;
            font-size: 1.25rem;
            line-height: 1;
        }

        .metric-meta {
            align-items: center;
            display: flex;
            flex-wrap: wrap;
            gap: .45rem;
            margin-bottom: .9rem;
            min-height: 23px;
        }

        .trend-badge {
            align-items: center;
            border-radius: 999px;
            display: inline-flex;
            font-size: .7rem;
            font-variant-numeric: tabular-nums;
            font-weight: 700;
            gap: .15rem;
            padding: .2rem .48rem;
        }

        .trend-badge.up {
            background: #ECFDF3;
            color: #027A48;
        }

        .trend-badge.down {
            background: #FEF3F2;
            color: #B42318;
        }

        .trend-badge.neutral {
            background: #F2F4F7;
            color: #475467;
        }

        .metric-note {
            color: #98A2B3;
            font-size: .7rem;
        }

        .metric-footer {
            border-top: 1px solid #EAECF0;
            font-size: .75rem;
            padding-top: .8rem;
        }

        .metric-footer a {
            align-items: center;
            color: #1D4ED8;
            display: inline-flex;
            font-weight: 600;
            gap: .3rem;
            text-decoration: none;
        }

        .metric-footer a:hover {
            text-decoration: underline;
        }

        .metric-footer span {
            color: #98A2B3;
        }

        .section-card {
            display: flex;
            flex-direction: column;
            height: 100%;
        }

        .section-card-header {
            align-items: center;
            border-bottom: 1px solid #EAECF0;
            display: flex;
            gap: 1rem;
            justify-content: space-between;
            padding: 1rem 1.15rem;
        }

        .section-title {
            color: #101828;
            font-size: .95rem;
            font-weight: 700;
            margin: 0 0 .12rem;
        }

        .section-subtitle {
            color: #667085;
            font-size: .72rem;
            margin: 0;
        }

        .section-link {
            color: #1D4ED8;
            font-size: .72rem;
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
        }

        .section-link:hover {
            text-decoration: underline;
        }

        .section-body {
            padding: 1.15rem;
        }

        .chart-wrap {
            height: 350px;
            position: relative;
            width: 100%;
        }

        .chart-wrap-sm {
            height: 265px;
        }

        .chart-legend {
            align-items: center;
            display: flex;
            flex-wrap: wrap;
            gap: .8rem;
        }

        .chart-legend-item {
            align-items: center;
            color: #667085;
            display: inline-flex;
            font-size: .7rem;
            font-weight: 600;
            gap: .35rem;
            white-space: nowrap;
        }

        .legend-swatch {
            border-radius: 2px;
            display: inline-block;
            height: 8px;
            width: 8px;
        }

        .summary-card .section-body {
            display: flex;
            flex: 1;
            flex-direction: column;
            justify-content: space-between;
            padding-bottom: .45rem;
            padding-top: .45rem;
        }

        .summary-row {
            align-items: center;
            border-bottom: 1px solid #EAECF0;
            display: flex;
            gap: 1rem;
            justify-content: space-between;
            padding: .95rem 0;
        }

        .summary-row:last-child {
            border-bottom: 0;
        }

        .summary-label {
            align-items: center;
            color: #475467;
            display: flex;
            font-size: .78rem;
            font-weight: 600;
            gap: .5rem;
        }

        .summary-dot {
            background: #1D4ED8;
            border-radius: 50%;
            flex: 0 0 6px;
            height: 6px;
            width: 6px;
        }

        .summary-dot.muted {
            background: #98A2B3;
        }

        .summary-dot.danger {
            background: #D92D20;
        }

        .summary-dot.success {
            background: #039855;
        }

        .summary-value {
            flex: 0 0 auto;
            text-align: left;
        }

        .summary-value strong {
            color: #101828;
            display: block;
            font-size: .92rem;
            font-variant-numeric: tabular-nums;
            font-weight: 700;
            line-height: 1.3;
        }

        .summary-value span {
            color: #98A2B3;
            display: block;
            font-size: .66rem;
            font-variant-numeric: tabular-nums;
            margin-top: .12rem;
        }

        .donut-shell {
            height: 238px;
            margin: 0 auto;
            max-width: 260px;
            position: relative;
            width: 100%;
        }

        .donut-center {
            left: 50%;
            pointer-events: none;
            position: absolute;
            text-align: center;
            top: 50%;
            transform: translate(-50%, -50%);
        }

        .donut-center strong {
            color: #101828;
            display: block;
            font-size: 1.55rem;
            font-variant-numeric: tabular-nums;
            font-weight: 700;
            line-height: 1.2;
        }

        .donut-center span {
            color: #667085;
            font-size: .68rem;
        }

        .production-legend {
            border-top: 1px solid #EAECF0;
            margin-top: .8rem;
        }

        .production-legend-row {
            align-items: center;
            border-bottom: 1px solid #EAECF0;
            color: #475467;
            display: flex;
            font-size: .76rem;
            justify-content: space-between;
            padding: .72rem 0;
        }

        .production-legend-row:last-child {
            border-bottom: 0;
        }

        .production-legend-row span {
            align-items: center;
            display: inline-flex;
            gap: .45rem;
        }

        .production-legend-row strong {
            color: #101828;
            font-variant-numeric: tabular-nums;
            font-weight: 700;
        }

        .data-table {
            border-collapse: collapse;
            margin: 0;
            width: 100%;
        }

        .data-table th {
            border-bottom: 1px solid #EAECF0;
            color: #667085;
            font-size: .68rem;
            font-weight: 600;
            padding: .55rem .35rem;
            white-space: nowrap;
        }

        .data-table td {
            border-bottom: 1px solid #EAECF0;
            color: #475467;
            font-size: .8rem;
            padding: .78rem .35rem;
            vertical-align: middle;
        }

        .data-table tbody tr:last-child td {
            border-bottom: 0;
        }

        .data-table .cell-primary {
            color: #101828;
            font-weight: 600;
        }

        .data-table .cell-number {
            font-variant-numeric: tabular-nums;
        }

        .align-end {
            text-align: left;
        }

        .rank-number {
            color: #98A2B3;
            font-variant-numeric: tabular-nums;
            font-weight: 600;
        }

        .status-pill {
            background: #FEF3F2;
            border-radius: 999px;
            color: #B42318;
            display: inline-block;
            font-size: .66rem;
            font-weight: 700;
            padding: .2rem .5rem;
            white-space: nowrap;
        }

        .empty-state {
            color: #98A2B3;
            padding: 1.55rem .5rem;
            text-align: center;
        }

        .empty-state i {
            display: block;
            font-size: 1.65rem;
            margin-bottom: .4rem;
        }

        @media (max-width: 991.98px) {
            .dashboard-header {
                align-items: flex-start;
                flex-direction: column;
            }

            .date-pill {
                align-self: flex-start;
            }
        }

        @media (max-width: 575.98px) {
            .dashboard-header h1 {
                font-size: 1.15rem;
            }

            .metric-value {
                font-size: 1.35rem;
            }

            .chart-wrap {
                height: 300px;
            }

            .section-card-header,
            .section-body {
                padding-left: .95rem;
                padding-right: .95rem;
            }

            .chart-legend {
                display: none;
            }
        }
    </style>
@endsection

@section('page-header')
    &nbsp;
@endsection

@section('content')
    @php
        $trendClass = fn ($trend) => $trend < 0 ? 'down' : ($trend > 0 ? 'up' : 'neutral');
        $trendIcon = fn ($trend) => $trend < 0 ? 'la-arrow-down' : ($trend > 0 ? 'la-arrow-up' : 'la-minus');
    @endphp

    <div class="dashboard-page">
        <div class="dashboard-header">
            <div>
                <span class="dashboard-eyebrow">لوحة التحكم</span>
                <h1>نظرة سريعة على أداء {{ $branchName }}</h1>
            </div>
            <div class="date-pill">
                <i class="las la-calendar-alt"></i>
                <span>{{ $today }}</span>
                <i class="las la-angle-down date-chevron"></i>
            </div>
        </div>

        <div class="row row-sm">
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="metric-card">
                    <div class="metric-head">
                        <div>
                            <p class="metric-label">مبيعات هذا الشهر</p>
                            <h3 class="metric-value">{{ number_format($currentSales, 2) }}</h3>
                        </div>
                        <i class="las la-shopping-cart metric-icon"></i>
                    </div>
                    <div class="metric-meta">
                        <span class="trend-badge {{ $trendClass($salesTrend) }}">
                            <i class="las {{ $trendIcon($salesTrend) }}"></i>
                            {{ number_format(abs($salesTrend), 1) }}%
                        </span>
                        <span class="metric-note">مقارنة بالشهر الماضي</span>
                    </div>
                    <div class="metric-footer">
                        <span>{{ number_format($currentSalesCount) }} فاتورة</span>
                        <a href="{{ route('sale_invoice.index') }}">عرض الفواتير <i class="las la-angle-left"></i></a>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6 mb-3">
                <div class="metric-card">
                    <div class="metric-head">
                        <div>
                            <p class="metric-label">مشتريات هذا الشهر</p>
                            <h3 class="metric-value">{{ number_format($currentPurchases, 2) }}</h3>
                        </div>
                        <i class="las la-truck metric-icon"></i>
                    </div>
                    <div class="metric-meta">
                        <span class="trend-badge {{ $trendClass($purchasesTrend) }}">
                            <i class="las {{ $trendIcon($purchasesTrend) }}"></i>
                            {{ number_format(abs($purchasesTrend), 1) }}%
                        </span>
                        <span class="metric-note">مقارنة بالشهر الماضي</span>
                    </div>
                    <div class="metric-footer">
                        <span>{{ number_format($currentPurchasesCount) }} فاتورة</span>
                        <a href="{{ route('purchase_invoice.index') }}">عرض الفواتير <i class="las la-angle-left"></i></a>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6 mb-3">
                <div class="metric-card">
                    <div class="metric-head">
                        <div>
                            <p class="metric-label">صافي المبيعات هذا الشهر</p>
                            <h3 class="metric-value">{{ number_format($currentNetSales, 2) }}</h3>
                        </div>
                        <i class="las la-chart-line metric-icon"></i>
                    </div>
                    <div class="metric-meta">
                        <span class="trend-badge {{ $trendClass($netSalesTrend) }}">
                            <i class="las {{ $trendIcon($netSalesTrend) }}"></i>
                            {{ number_format(abs($netSalesTrend), 1) }}%
                        </span>
                        <span class="metric-note">مقارنة بالشهر الماضي</span>
                    </div>
                    <div class="metric-footer">
                        <span>مردودات {{ number_format($currentSalesReturns, 2) }}</span>
                        <a href="{{ route('sale_invoice_return.index') }}">عرض المردودات <i class="las la-angle-left"></i></a>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6 mb-3">
                <div class="metric-card">
                    <div class="metric-head">
                        <div>
                            <p class="metric-label">أوامر إنتاج قيد التنفيذ</p>
                            <h3 class="metric-value">{{ number_format($talabUnderProcess) }}</h3>
                        </div>
                        <i class="las la-industry metric-icon"></i>
                    </div>
                    <div class="metric-meta">
                        <span class="trend-badge neutral">
                            <i class="las la-check-circle"></i>
                            {{ number_format($talabFinished) }} منجز
                        </span>
                        <span class="metric-note">من إجمالي {{ number_format($talabUnderProcess + $talabFinished) }} أمر</span>
                    </div>
                    <div class="metric-footer">
                        <span>متابعة الإنتاج</span>
                        <a href="{{ route('entag-purchase-invoice-privew', 0) }}">فتح الطلبات <i class="las la-angle-left"></i></a>
                    </div>
                </div>
            </div>
        </div>

        <div class="row row-sm">
            <div class="col-xl-8 mb-3">
                <div class="section-card">
                    <div class="section-card-header">
                        <div>
                            <h4 class="section-title">حركة المبيعات والمشتريات</h4>
                            <p class="section-subtitle">مقارنة شهرية خلال سنة {{ $year }}</p>
                        </div>
                        <div class="chart-legend">
                            <span class="chart-legend-item">
                                <i class="legend-swatch" style="background:#1D4ED8;"></i>
                                المبيعات
                            </span>
                            <span class="chart-legend-item">
                                <i class="legend-swatch" style="background:#98A2B3;"></i>
                                المشتريات
                            </span>
                        </div>
                    </div>
                    <div class="section-body">
                        <div class="chart-wrap">
                            <canvas id="performanceChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-4 mb-3">
                <div class="section-card summary-card">
                    <div class="section-card-header">
                        <div>
                            <h4 class="section-title">ملخص سريع</h4>
                            <p class="section-subtitle">أرقام السنة الحالية</p>
                        </div>
                    </div>
                    <div class="section-body">
                        <div class="summary-row">
                            <div class="summary-label"><i class="summary-dot"></i> إجمالي مبيعات السنة</div>
                            <div class="summary-value">
                                <strong>{{ number_format($yearSales, 2) }}</strong>
                                <span>{{ number_format($yearSalesCount) }} فاتورة</span>
                            </div>
                        </div>
                        <div class="summary-row">
                            <div class="summary-label"><i class="summary-dot muted"></i> إجمالي مشتريات السنة</div>
                            <div class="summary-value">
                                <strong>{{ number_format($yearPurchases, 2) }}</strong>
                                <span>{{ number_format($yearPurchasesCount) }} فاتورة</span>
                            </div>
                        </div>
                        <div class="summary-row">
                            <div class="summary-label"><i class="summary-dot danger"></i> مردودات المبيعات هذا الشهر</div>
                            <div class="summary-value">
                                <strong>{{ number_format($currentSalesReturns, 2) }}</strong>
                                <span>{{ number_format($currentSalesReturnsCount) }} فاتورة</span>
                            </div>
                        </div>
                        <div class="summary-row">
                            <div class="summary-label"><i class="summary-dot danger"></i> مردودات المشتريات هذا الشهر</div>
                            <div class="summary-value">
                                <strong>{{ number_format($currentPurchaseReturns, 2) }}</strong>
                                <span>{{ number_format($currentPurchaseReturnsCount) }} فاتورة</span>
                            </div>
                        </div>
                        <div class="summary-row">
                            <div class="summary-label"><i class="summary-dot success"></i> منتجات تحت حد الطلب</div>
                            <div class="summary-value">
                                <strong>{{ number_format($lowStockCount) }}</strong>
                                <span>تحتاج مراجعة المخزون</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row row-sm">
            <div class="col-xl-7 mb-3">
                <div class="section-card">
                    <div class="section-card-header">
                        <div>
                            <h4 class="section-title">أفضل المنتجات مبيعاً</h4>
                            <p class="section-subtitle">حسب قيمة المبيعات خلال سنة {{ $year }}</p>
                        </div>
                    </div>
                    <div class="section-body">
                        @if ($chartData['topProducts']['labels']->isNotEmpty())
                            <div class="chart-wrap chart-wrap-sm">
                                <canvas id="topProductsChart"></canvas>
                            </div>
                        @else
                            <div class="empty-state">
                                <i class="las la-chart-bar"></i>
                                لا توجد مبيعات منتجات لهذه السنة بعد.
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-xl-5 mb-3">
                <div class="section-card">
                    <div class="section-card-header">
                        <div>
                            <h4 class="section-title">حالة أوامر الإنتاج</h4>
                            <p class="section-subtitle">قيد التنفيذ مقابل المنجزة</p>
                        </div>
                    </div>
                    <div class="section-body">
                        @if (($talabUnderProcess + $talabFinished) > 0)
                            <div class="donut-shell">
                                <canvas id="productionChart"></canvas>
                                <div class="donut-center">
                                    <strong>{{ number_format($talabUnderProcess + $talabFinished) }}</strong>
                                    <span>أمر إنتاج</span>
                                </div>
                            </div>
                            <div class="production-legend">
                                <div class="production-legend-row">
                                    <span><i class="legend-swatch" style="background:#1D4ED8;"></i> قيد التنفيذ</span>
                                    <strong>{{ number_format($talabUnderProcess) }}</strong>
                                </div>
                                <div class="production-legend-row">
                                    <span><i class="legend-swatch" style="background:#D0D5DD;"></i> تم التنفيذ</span>
                                    <strong>{{ number_format($talabFinished) }}</strong>
                                </div>
                            </div>
                        @else
                            <div class="empty-state">
                                <i class="las la-industry"></i>
                                لا توجد أوامر إنتاج حالياً.
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="row row-sm">
            <div class="col-xl-6 mb-3">
                <div class="section-card">
                    <div class="section-card-header">
                        <div>
                            <h4 class="section-title">أفضل العملاء</h4>
                            <p class="section-subtitle">حسب قيمة المبيعات خلال سنة {{ $year }}</p>
                        </div>
                        <a href="{{ route('customer.index') }}" class="section-link">كل العملاء</a>
                    </div>
                    <div class="section-body">
                        @if ($topCustomers->isNotEmpty())
                            <div class="table-responsive">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>العميل</th>
                                            <th>الفواتير</th>
                                            <th class="align-end">قيمة المبيعات</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($topCustomers as $customer)
                                            <tr>
                                                <td class="rank-number">{{ $loop->iteration }}</td>
                                                <td class="cell-primary">{{ $customer->name }}</td>
                                                <td class="cell-number">{{ number_format($customer->invoices) }}</td>
                                                <td class="cell-primary cell-number align-end">{{ number_format($customer->total, 2) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="empty-state">
                                <i class="las la-users"></i>
                                لا توجد مبيعات عملاء لهذه السنة بعد.
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-xl-6 mb-3">
                <div class="section-card">
                    <div class="section-card-header">
                        <div>
                            <h4 class="section-title">مخزون يحتاج متابعة</h4>
                            <p class="section-subtitle">منتجات وصلت إلى حد إعادة الطلب</p>
                        </div>
                        <a href="{{ route('product.index') }}" class="section-link">كل المنتجات</a>
                    </div>
                    <div class="section-body">
                        @if ($lowStockProducts->isNotEmpty())
                            <div class="table-responsive">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>المنتج</th>
                                            <th>الكمية المتاحة</th>
                                            <th>حد الطلب</th>
                                            <th class="align-end">الحالة</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($lowStockProducts as $product)
                                            <tr>
                                                <td class="cell-primary">{{ $product->name }}</td>
                                                <td class="cell-number">{{ number_format($product->total_quantity, 2) }}</td>
                                                <td class="cell-number">{{ number_format($product->reorder_level, 2) }}</td>
                                                <td class="align-end"><span class="status-pill">منخفض</span></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="empty-state">
                                <i class="las la-check-circle"></i>
                                مستويات المخزون بحالة جيدة.
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <script src="{{ URL::asset('assets/plugins/chart.js/Chart.bundle.min.js') }}"></script>
    <script>
        (function () {
            var dashboardData = @json($chartData);
            var formatNumber = function (value) {
                return new Intl.NumberFormat('en-US', { maximumFractionDigits: 0 }).format(value || 0);
            };
            var formatMoney = function (value) {
                return new Intl.NumberFormat('en-US', {
                    minimumFractionDigits: 0,
                    maximumFractionDigits: 2
                }).format(value || 0);
            };

            var tooltipOptions = {
                backgroundColor: '#101828',
                titleFontColor: '#F9FAFB',
                bodyFontColor: '#F2F4F7',
                borderColor: '#344054',
                borderWidth: 1,
                cornerRadius: 8,
                displayColors: true,
                boxWidth: 8,
                boxHeight: 8,
                padding: 12
            };

            Chart.defaults.global.defaultFontFamily = "'Cairo', sans-serif";
            Chart.defaults.global.defaultFontColor = '#667085';

            var performanceCanvas = document.getElementById('performanceChart');

            if (performanceCanvas) {
                new Chart(performanceCanvas, {
                    type: 'bar',
                    data: {
                        labels: dashboardData.months,
                        datasets: [
                            {
                                label: 'المبيعات',
                                data: dashboardData.sales,
                                backgroundColor: '#1D4ED8',
                                hoverBackgroundColor: '#1E40AF',
                                borderWidth: 0,
                                maxBarThickness: 22
                            },
                            {
                                label: 'المشتريات',
                                data: dashboardData.purchases,
                                backgroundColor: '#98A2B3',
                                hoverBackgroundColor: '#667085',
                                borderWidth: 0,
                                maxBarThickness: 22
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        legend: {
                            display: false
                        },
                        tooltips: {
                            backgroundColor: tooltipOptions.backgroundColor,
                            titleFontColor: tooltipOptions.titleFontColor,
                            bodyFontColor: tooltipOptions.bodyFontColor,
                            borderColor: tooltipOptions.borderColor,
                            borderWidth: tooltipOptions.borderWidth,
                            cornerRadius: tooltipOptions.cornerRadius,
                            displayColors: tooltipOptions.displayColors,
                            boxWidth: tooltipOptions.boxWidth,
                            boxHeight: tooltipOptions.boxHeight,
                            padding: tooltipOptions.padding,
                            callbacks: {
                                label: function (tooltipItem, chartData) {
                                    var label = chartData.datasets[tooltipItem.datasetIndex].label || '';
                                    return label + ': ' + formatMoney(tooltipItem.yLabel);
                                }
                            }
                        },
                        scales: {
                            yAxes: [{
                                ticks: {
                                    beginAtZero: true,
                                    callback: formatNumber,
                                    fontColor: '#98A2B3',
                                    padding: 8
                                },
                                gridLines: {
                                    borderDash: [4, 4],
                                    color: '#EAECF0',
                                    drawBorder: false,
                                    zeroLineColor: '#D0D5DD'
                                }
                            }],
                            xAxes: [{
                                barPercentage: .62,
                                categoryPercentage: .72,
                                gridLines: {
                                    display: false,
                                    drawBorder: false
                                },
                                ticks: {
                                    fontColor: '#667085'
                                }
                            }]
                        }
                    }
                });
            }

            var topProductsCanvas = document.getElementById('topProductsChart');

            if (topProductsCanvas) {
                new Chart(topProductsCanvas, {
                    type: 'horizontalBar',
                    data: {
                        labels: dashboardData.topProducts.labels,
                        datasets: [{
                            label: 'قيمة المبيعات',
                            data: dashboardData.topProducts.values,
                            backgroundColor: '#1D4ED8',
                            hoverBackgroundColor: '#1E40AF',
                            borderWidth: 0,
                            maxBarThickness: 18
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        legend: {
                            display: false
                        },
                        tooltips: {
                            backgroundColor: tooltipOptions.backgroundColor,
                            titleFontColor: tooltipOptions.titleFontColor,
                            bodyFontColor: tooltipOptions.bodyFontColor,
                            borderColor: tooltipOptions.borderColor,
                            borderWidth: tooltipOptions.borderWidth,
                            cornerRadius: tooltipOptions.cornerRadius,
                            displayColors: tooltipOptions.displayColors,
                            boxWidth: tooltipOptions.boxWidth,
                            boxHeight: tooltipOptions.boxHeight,
                            padding: tooltipOptions.padding,
                            callbacks: {
                                label: function (tooltipItem, chartData) {
                                    return chartData.datasets[tooltipItem.datasetIndex].label + ': ' + formatMoney(tooltipItem.xLabel);
                                }
                            }
                        },
                        scales: {
                            xAxes: [{
                                ticks: {
                                    beginAtZero: true,
                                    callback: formatNumber,
                                    fontColor: '#98A2B3',
                                    padding: 8
                                },
                                gridLines: {
                                    borderDash: [4, 4],
                                    color: '#EAECF0',
                                    drawBorder: false
                                }
                            }],
                            yAxes: [{
                                gridLines: {
                                    display: false,
                                    drawBorder: false
                                },
                                ticks: {
                                    fontColor: '#475467'
                                }
                            }]
                        }
                    }
                });
            }

            var productionCanvas = document.getElementById('productionChart');

            if (productionCanvas) {
                new Chart(productionCanvas, {
                    type: 'doughnut',
                    data: {
                        labels: ['قيد التنفيذ', 'تم التنفيذ'],
                        datasets: [{
                            data: dashboardData.production,
                            backgroundColor: ['#1D4ED8', '#D0D5DD'],
                            borderWidth: 0,
                            hoverBorderWidth: 0
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutoutPercentage: 72,
                        legend: {
                            display: false
                        },
                        tooltips: {
                            backgroundColor: tooltipOptions.backgroundColor,
                            titleFontColor: tooltipOptions.titleFontColor,
                            bodyFontColor: tooltipOptions.bodyFontColor,
                            borderColor: tooltipOptions.borderColor,
                            borderWidth: tooltipOptions.borderWidth,
                            cornerRadius: tooltipOptions.cornerRadius,
                            displayColors: tooltipOptions.displayColors,
                            boxWidth: tooltipOptions.boxWidth,
                            boxHeight: tooltipOptions.boxHeight,
                            padding: tooltipOptions.padding
                        }
                    }
                });
            }
        })();
    </script>
@endsection
