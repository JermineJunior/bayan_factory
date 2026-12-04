<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Branch;
use App\Models\Product;
use App\Models\SaleInvoice;
use App\Models\PurchaseInvoice;
use App\Models\SaleInvoiceReturn;
use App\Models\PurchaseInvoiceReturn;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index()
    {
        $branchId = session('branch_id');
        $now = Carbon::now();
        $year = $now->year;
        $month = $now->month;
        $previousMonth = $now->copy()->subMonthNoOverflow();

        $arabicMonths = [
            1 => 'يناير',
            2 => 'فبراير',
            3 => 'مارس',
            4 => 'أبريل',
            5 => 'مايو',
            6 => 'يونيو',
            7 => 'يوليو',
            8 => 'أغسطس',
            9 => 'سبتمبر',
            10 => 'أكتوبر',
            11 => 'نوفمبر',
            12 => 'ديسمبر',
        ];

        $salesBase = SaleInvoice::query()
            ->where('branch_id', $branchId)
            ->whereNull('entag_ERF_id');

        $purchaseBase = PurchaseInvoice::query()
            ->where('branch_id', $branchId)
            ->whereNotNull('supplier_id');

        $salesByMonth = (clone $salesBase)
            ->whereYear('created_at', $year)
            ->selectRaw('MONTH(created_at) as month, SUM(total_amount) as total')
            ->groupBy('month')
            ->pluck('total', 'month');

        $purchasesByMonth = (clone $purchaseBase)
            ->whereYear('created_at', $year)
            ->selectRaw('MONTH(created_at) as month, SUM(total_amount) as total')
            ->groupBy('month')
            ->pluck('total', 'month');

        $monthLabels = [];
        $monthlySales = [];
        $monthlyPurchases = [];

        for ($i = 1; $i <= 12; $i++) {
            $sales = (float) ($salesByMonth[$i] ?? 0);

            $monthLabels[] = $arabicMonths[$i];
            $monthlySales[] = $sales;
            $monthlyPurchases[] = (float) ($purchasesByMonth[$i] ?? 0);
        }

        $currentSales = (float) (clone $salesBase)
            ->whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->sum('total_amount');
        $lastSales = (float) (clone $salesBase)
            ->whereYear('created_at', $previousMonth->year)
            ->whereMonth('created_at', $previousMonth->month)
            ->sum('total_amount');
        $currentSalesCount = (clone $salesBase)
            ->whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->count();

        $currentPurchases = (float) (clone $purchaseBase)
            ->whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->sum('total_amount');
        $lastPurchases = (float) (clone $purchaseBase)
            ->whereYear('created_at', $previousMonth->year)
            ->whereMonth('created_at', $previousMonth->month)
            ->sum('total_amount');
        $currentPurchasesCount = (clone $purchaseBase)
            ->whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->count();

        $currentSalesReturns = (float) SaleInvoiceReturn::query()
            ->where('branch_id', $branchId)
            ->whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->sum('total_amount');
        $lastSalesReturns = (float) SaleInvoiceReturn::query()
            ->where('branch_id', $branchId)
            ->whereYear('created_at', $previousMonth->year)
            ->whereMonth('created_at', $previousMonth->month)
            ->sum('total_amount');
        $currentSalesReturnsCount = SaleInvoiceReturn::query()
            ->where('branch_id', $branchId)
            ->whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->count();

        $currentPurchaseReturns = (float) PurchaseInvoiceReturn::query()
            ->where('branch_id', $branchId)
            ->whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->sum('total_amount');
        $currentPurchaseReturnsCount = PurchaseInvoiceReturn::query()
            ->where('branch_id', $branchId)
            ->whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->count();

        $currentNetSales = $currentSales - $currentSalesReturns;
        $lastNetSales = $lastSales - $lastSalesReturns;

        $salesTrend = $this->percentageChange($currentSales, $lastSales);
        $purchasesTrend = $this->percentageChange($currentPurchases, $lastPurchases);
        $netSalesTrend = $this->percentageChange($currentNetSales, $lastNetSales);

        $yearSales = (float) (clone $salesBase)->whereYear('created_at', $year)->sum('total_amount');
        $yearPurchases = (float) (clone $purchaseBase)->whereYear('created_at', $year)->sum('total_amount');
        $yearSalesCount = (clone $salesBase)->whereYear('created_at', $year)->count();
        $yearPurchasesCount = (clone $purchaseBase)->whereYear('created_at', $year)->count();

        $productionBase = PurchaseInvoice::query()
            ->where('branch_id', $branchId)
            ->whereNull('supplier_id');

        $talabUnderProcess = (clone $productionBase)->where('entag_status_purchase', 0)->count();
        $talabFinished = (clone $productionBase)->where('entag_status_purchase', 1)->count();

        $lowStockCount = Product::query()
            ->where('products.status', 1)
            ->where('products.reorder_level', '>', 0)
            ->whereRaw('(SELECT COALESCE(SUM(ps.quantity), 0) FROM product_stocks ps WHERE ps.product_id = products.id) < products.reorder_level')
            ->count();

        $lowStockProducts = Product::query()
            ->select('products.id', 'products.name', 'products.reorder_level')
            ->selectRaw('COALESCE(SUM(product_stocks.quantity), 0) as total_quantity')
            ->leftJoin('product_stocks', 'product_stocks.product_id', '=', 'products.id')
            ->where('products.status', 1)
            ->where('products.reorder_level', '>', 0)
            ->groupBy('products.id', 'products.name', 'products.reorder_level')
            ->havingRaw('COALESCE(SUM(product_stocks.quantity), 0) < products.reorder_level')
            ->orderBy('total_quantity')
            ->limit(6)
            ->get();

        $topProductRows = DB::table('sale_invoice_details as sid')
            ->join('sale_invoices as si', 'si.id', '=', 'sid.sale_invoice_id')
            ->join('products', 'products.id', '=', 'sid.product_id')
            ->where('si.branch_id', $branchId)
            ->whereNull('si.entag_ERF_id')
            ->whereYear('si.created_at', $year)
            ->selectRaw('products.name as name, SUM(sid.row_sub_total) as total')
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('total')
            ->limit(6)
            ->get();

        $topCustomers = DB::table('sale_invoices as si')
            ->join('tree4s', 'tree4s.id', '=', 'si.customer_id')
            ->where('si.branch_id', $branchId)
            ->whereNull('si.entag_ERF_id')
            ->whereYear('si.created_at', $year)
            ->selectRaw('tree4s.tree4_name as name, SUM(si.total_amount) as total, COUNT(si.id) as invoices')
            ->groupBy('tree4s.id', 'tree4s.tree4_name')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        $chartData = [
            'months' => $monthLabels,
            'sales' => $monthlySales,
            'purchases' => $monthlyPurchases,
            'production' => [$talabUnderProcess, $talabFinished],
            'topProducts' => [
                'labels' => $topProductRows->pluck('name')->values(),
                'values' => $topProductRows->pluck('total')->map(fn ($value) => (float) $value)->values(),
            ],
        ];

        $branchName = Branch::whereKey($branchId)->value('name') ?? 'الفرع الحالي';
        $today = $now->copy()->locale('ar')->translatedFormat('l، j F Y');

        return view('dashboard.index', compact(
            'branchName',
            'today',
            'year',
            'currentSales',
            'currentSalesCount',
            'currentPurchases',
            'currentPurchasesCount',
            'currentNetSales',
            'currentSalesReturns',
            'currentSalesReturnsCount',
            'currentPurchaseReturns',
            'currentPurchaseReturnsCount',
            'salesTrend',
            'purchasesTrend',
            'netSalesTrend',
            'yearSales',
            'yearSalesCount',
            'yearPurchases',
            'yearPurchasesCount',
            'talabUnderProcess',
            'talabFinished',
            'lowStockCount',
            'lowStockProducts',
            'topCustomers',
            'chartData'
        ));
    }

    private function percentageChange(float $current, float $previous): float
    {
        if ($previous == 0.0) {
            return $current > 0 ? 100.0 : 0.0;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }
}
