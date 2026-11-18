<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use Carbon\Carbon;
use App\Models\Stock;
use App\Models\Tree3;
use App\Models\Tree4;
use App\Models\Product;
use App\Models\Category;
use Illuminate\View\View;
use App\Models\Restriction;
use App\Models\SaleInvoice;
use App\Models\StockDetail;
use Illuminate\Http\Request;
use App\Models\Representative;
use App\Models\PurchaseInvoice;
use App\Models\SaleInvoiceDetail;
use App\Models\SaleInvoiceReturn;
use Illuminate\Support\Facades\Auth;
use App\Models\PurchaseInvoiceReturn;

class ReportController extends Controller
{
    public function create_statement(): View
    {
        $trees = Tree4::whereStatus(1)->get();
        return view('report.account_statement.index', compact('trees'));
    }

    public function show_statement(Request $request): View
    {
        $tree4Id = $request->tree4 == 'عام' ? null : $request->tree4;
        $start = $request->start;
        $end = $request->end;
        $tree4 = Tree4::find($tree4Id) ?? null;

        // القيود
        $tree4Constants = Restriction::when($tree4Id, fn($q) => $q->where('tree4_id', $tree4Id))->where('branch_id', session('branch_id'))->when($start, fn($q) => $q->whereDate('created_at', '>=', $start))->when($end, fn($q) => $q->whereDate('created_at', '<=', $end))->pluck('constant_number')->unique()->toArray();

        $operations = Restriction::with('tree4')->whereIn('constant_number', $tree4Constants)->where('branch_id', session('branch_id'))->when($tree4Id, fn($q) => $q->where('tree4_id', $tree4Id))->when($start, fn($q) => $q->whereDate('created_at', '>=', $start))->when($end, fn($q) => $q->whereDate('created_at', '<=', $end))->orderBy('created_at', 'asc')->orderBy('id', 'asc')->get();

        // الرصيد الافتتاحي
        $madin_opening = Restriction::when($tree4Id, fn($q) => $q->where('tree4_id', $tree4Id))->where('branch_id', session('branch_id'))->when($start, fn($q) => $q->whereDate('created_at', '<', $start))->sum('madin');

        $dain_opening = Restriction::when($tree4Id, fn($q) => $q->where('tree4_id', $tree4Id))->where('branch_id', session('branch_id'))->when($start, fn($q) => $q->whereDate('created_at', '<', $start))->sum('dain');

        $blance = $madin_opening - $dain_opening;
        $current_balance = $blance;

        // نقسم العمليات حسب constant_number
        $grouped = $operations->groupBy('constant_number');
        $newOperations = collect();

        foreach ($grouped as $constant_number => $group) {
            $count = $group->count();

            if ($count == 4) {
                $subset = $group->slice(0, 2); // أول سطرين فقط
            } elseif ($count == 6) {
                $subset = $group->slice(0, 4); // أول 4 أسطر
            } else {
                $subset = $group; // الافتراضي: كل السطور
            }

            foreach ($subset as $operation) {
                // الطرف الآخر
                $others = Restriction::with('tree4')->where('constant_number', $operation->constant_number)->where('branch_id', session('branch_id'))->where('id', '!=', $operation->id)->get();

                $otherNames = $others
                    ->pluck('tree4') // نجيب الكائنات
                    ->filter()
                    ->pluck('tree4_name')
                    ->reject(function ($name) use ($tree4, $others) {
                        // استبعاد الحساب الحالي
                        if ($tree4 && $name === $tree4->tree4_name) {
                            return true;
                        }

                        // لو "المبيعات" أو "المشتريات" ومعاها غيرها → نشيلها
                        $isSalesOrPurchase = in_array($name, ['المبيعات', 'المشتريات']);
                        $moreThanOne = $others->count() > 1;

                        return $isSalesOrPurchase && $moreThanOne;
                    })
                    ->unique()
                    ->toArray();

                $operationName = count($otherNames) > 0 ? implode(' + ', $otherNames) : 'غير محدد';

                $row = clone $operation;
                $row->madin_value = $operation->madin > 0 ? $operation->madin : 0;
                $row->dain_value = $operation->dain > 0 ? $operation->dain : 0;
                $row->name = $operationName;

                $current_balance += $operation->madin - $operation->dain;
                $row->balance = $current_balance;

                $newOperations->push($row);
            }
        }

        $operations = $newOperations;

        return view('report.account_statement.show', compact('operations', 'start', 'end', 'blance', 'tree4'));
    }

    public function journal(): View
    {
        return view('report.journal.index');
    }

    public function show_journal(Request $request): View
    {
        $start = $request->start;
        $end = $request->end;
        $restrictions = Restriction::with(['tree4', 'user'])
            ->where('branch_id', session('branch_id'))
            ->whereDate('created_at', '>=', $start)
            ->whereDate('created_at', '<=', $end)
            ->orderByDesc('id')
            ->get();

        // نجمع القيود بحسب رقم المعاملة
        $grouped = $restrictions->groupBy('constant_number');

        $results = $grouped
            ->map(function ($group) {
                // كل عناصر هذا القيد
                $madinAccounts = [];
                $dainAccounts = [];
                $id = null;
                $date = null;
                $user = null;
                $type = null;
                $node = null;
                $constant_number = null;

                foreach ($group as $entry) {
                    $name = $entry->tree4->tree4_name ?? '';
                    if ($entry->dain > 0) {
                        $madinAccounts[] = $name . ' (' . number_format($entry->dain, 2) . ')';
                    }
                    if ($entry->madin > 0) {
                        $dainAccounts[] = $name . ' (' . number_format($entry->madin, 2) . ')';
                    }
                    $id = $entry->id;
                    $date = $entry->created_at->format('Y-m-d');
                    $user = $entry->user->name ?? '';
                    $type = $entry->type;
                    $node = $entry->node;
                    $constant_number = $entry->constant_number;
                }

                return (object) [
                    'id' => $id,
                    'constant_number' => $constant_number,
                    'date' => $date,
                    'madin_name' => implode(' + ', $madinAccounts),
                    'dain_name' => implode(' + ', $dainAccounts),
                    'user' => $user,
                    'type' => $type,
                    'node' => $node,
                    'price' => $group->sum('madin') ?? $group->sum('dain'),
                ];
            })
            ->values(); // ترتيب النتائج

        return view('report.journal.show', ['operations' => $results, 'start' => $start, 'end' => $end]);
    }

    public function journalEntry(): View
    {
        $restrictions = Restriction::with(['tree4', 'user'])
            ->where('branch_id', session('branch_id'))
            ->whereIn('type', [5, 6])
            ->orderByDesc('id')
            ->get();

        // نجمع القيود بحسب رقم المعاملة
        $grouped = $restrictions->groupBy('constant_number');

        $results = $grouped
            ->map(function ($group) {
                // كل عناصر هذا القيد
                $madinAccounts = [];
                $dainAccounts = [];
                $id = null;
                $date = null;
                $user = null;
                $type = null;
                $node = null;
                $constant_number = null;

                foreach ($group as $entry) {
                    $name = $entry->tree4->tree4_name ?? '';
                    if ($entry->madin > 0) {
                        $madinAccounts[] = $name . ' (' . number_format($entry->madin, 2) . ')';
                    }
                    if ($entry->dain > 0) {
                        $dainAccounts[] = $name . ' (' . number_format($entry->dain, 2) . ')';
                    }
                    $id = $entry->id;
                    $date = $entry->created_at->format('Y-m-d');
                    $user = $entry->user->name ?? '';
                    $type = $entry->type;
                    $node = $entry->node;
                    $constant_number = $entry->constant_number;
                }

                return (object) [
                    'id' => $id,
                    'constant_number' => $constant_number,
                    'date' => $date,
                    'madin_name' => implode(' + ', $madinAccounts),
                    'dain_name' => implode(' + ', $dainAccounts),
                    'user' => $user,
                    'type' => $type,
                    'node' => $node,
                    'price' => $group->sum('madin') ?? $group->sum('dain'),
                ];
            })
            ->values();

        return view('report.journalEntry.index', ['operations' => $results]);
    }

    public function show_journalEntry($id): View
    {
        $operation = Restriction::with('tree4')->find($id);
        $restrictions = Restriction::where('constant_number', $operation->constant_number)->get();
        $grouped = $restrictions->groupBy('constant_number');

        $results = $grouped
            ->map(function ($group) {
                // كل عناصر هذا القيد
                $madinAccounts = [];
                $dainAccounts = [];
                $id = null;
                $date = null;
                $user = null;
                $type = null;
                $node = null;
                $constant_number = null;

                foreach ($group as $entry) {
                    $name = $entry->tree4->tree4_name ?? '';
                    if ($entry->madin > 0) {
                        $madinAccounts[] = $name . ' (' . number_format($entry->madin, 2) . ')';
                    }
                    if ($entry->dain > 0) {
                        $dainAccounts[] = $name . ' (' . number_format($entry->dain, 2) . ')';
                    }
                    $id = $entry->id;
                    $date = $entry->created_at->format('Y-m-d');
                    $user = $entry->user->name ?? '';
                    $type = $entry->type;
                    $node = $entry->node;
                    $constant_number = $entry->constant_number;
                }
                return (object) [
                    'id' => $id,
                    'constant_number' => $constant_number,
                    'date' => $date,
                    'madin_name' => implode(' + ', $madinAccounts),
                    'dain_name' => implode(' + ', $dainAccounts),
                    'user' => $user,
                    'type' => $type,
                    'node' => $node,
                    'price' => $group->sum('madin') ?? $group->sum('dain'),
                ];
            })
            ->values();
        return view('report.journalEntry.show', ['operation' => $results[0]]);
    }

    public function accountingBooks(): View
    {
        $trees = Tree3::get();
        return view('report.book.index', compact('trees'));
    }

    public function show_accountingBooks(Request $request): View
    {
        $tree3 = Tree3::where('id', $request->tree3)->first();
        $one = Restriction::where('tree4_code', 'like', $tree3->tree3_code . '%')
            ->where('branch_id', session('branch_id'))
            ->whereDate('created_at', '>=', $request->start)
            ->whereDate('created_at', '<=', $request->end)
            ->get();
        $Madin = Restriction::where('tree4_code', 'like', $tree3->tree3_code . '%')
            ->where('branch_id', session('branch_id'))
            ->whereDate('created_at', '>=', $request->start)
            ->whereDate('created_at', '<=', $request->end)
            ->sum('madin');
        $Dain = Restriction::where('tree4_code', 'like', $tree3->tree3_code . '%')
            ->where('branch_id', session('branch_id'))
            ->whereDate('created_at', '>=', $request->start)
            ->whereDate('created_at', '<=', $request->end)
            ->sum('dain');
        $start = $request->start;
        $end = $request->end;
        return view('report.book.show', compact('one', 'start', 'end', 'Madin', 'Dain'));
    }

    public function topProducts(): View
    {
       
        // جلب المنتجات الأكثر مبيعًا بناءً على عدد مرات الطلب
        $topProducts = SaleInvoiceDetail::whereHas('sale_invoice', function ($query) {
            $query->where('branch_id', session('branch_id'))
            ->where('entag_ERF_id', null);
        })
            ->select('product_id')
            ->selectRaw('sum(qty) as total_qty')
            ->groupBy('product_id')
            ->orderByDesc('total_qty')
            ->with('product') // جلب بيانات المنتج
            ->get();

        return view('report.product.top_products', compact('topProducts'));
    }

    public function downProducts(): View
    {
        // جلب المنتجات الأكثر مبيعًا بناءً على عدد مرات الطلب
        $topProducts = SaleInvoiceDetail::whereHas('sale_invoice', function ($query) {
            $query->where('branch_id', session('branch_id'))
            ->where('entag_ERF_id', null);
        })
            ->select('product_id')
            ->selectRaw('sum(qty) as total_qty')
            ->groupBy('product_id')
            ->orderBy('total_qty', 'asc')
            ->with('product') // جلب بيانات المنتج
            ->get();

        return view('report.product.down_products', compact('topProducts'));
    }

    public function customerSales(): View
    {
        return view('report.customer.index');
    }

    public function show_customerSales(Request $request): View
    {
        $start = $request->start;
        $end = $request->end;
        $sales = SaleInvoice::where('entag_ERF_id', null)
        ->where('branch_id', session('branch_id'))
        ->whereDate('created_at', '>=', $request->start)
        ->whereDate('created_at', '<=', $request->end)
        ->whereCustomer_id($request->tree4)->orderByDesc('id')->get();
        return view('report.customer.show', compact('sales', 'start', 'end'));
    }

    public function supplierPurchases(): View
    {
        return view('report.supplier.index');
    }

    public function show_supplierPurchases(Request $request): View
    {
        $start = $request->start;
        $end = $request->end;
        $purchases = PurchaseInvoice::
        where('supplier_id','!=',null)
        ->where('branch_id', session('branch_id'))->whereDate('created_at', '>=', $request->start)->whereDate('created_at', '<=', $request->end)->whereSupplier_id($request->tree4)->orderByDesc('id')->get();
        return view('report.supplier.show', compact('purchases', 'start', 'end'));
    }

    public function expiringProducts(): View
    {
        $today = Carbon::today();
        $nextWeek = $today->copy()->addWeek(); // تاريخ بعد 7 أيام

        // جلب المنتجات التي ستنتهي صلاحيتها خلال أسبوع، مع استبعاد المنتجات المنتهية الصلاحية
        $products = Product::where('category_id',2)->whereBetween('expire_date', [$today, $nextWeek])->get();

        return view('report.product.expiring-products', compact('products'));
    }

    public function expiredProducts(): View
    {
        $today = Carbon::today();

        // جلب المنتجات التي انتهت صلاحيتها
        $products = Product::where('category_id',2)->where('expire_date', '<=', $today)->get();

        return view('report.product.expired_products', compact('products'));
    }

    public function lowStockProducts(): View
    {
        $products = Product::where('category_id',2)->with('stocks')
            ->get()
            ->filter(function ($product) {
                $totalQuantity = $product->stocks->sum('pivot.quantity'); // جمع كميات المنتج عبر جميع المخازن
                return $totalQuantity < $product->reorder_level;
            });

        return view('report.product.low_stock_products', compact('products'));
    }

    public function sale(): View
    {
        return view('report.sale.index');
    }

    public function show_sale(Request $request): View
    {
        $start = $request->start;
        $end = $request->end;
        $sales = SaleInvoice::where('entag_ERF_id',null)->where('branch_id', session('branch_id'))->whereDate('created_at', '>=', $request->start)->whereDate('created_at', '<=', $request->end)->get();
        return view('report.sale.show', compact('sales', 'start', 'end'));
    }

    public function purchase(): View
    {
        return view('report.purchase.index');
    }

    public function show_purchase(Request $request): View
    {
        $start = $request->start;
        $end = $request->end;
        $purchase_returns = PurchaseInvoice::where('supplier_id','!=',null)
        ->where('branch_id', session('branch_id'))->whereDate('created_at', '>=', $request->start)->whereDate('created_at', '<=', $request->end)->get();
        return view('report.purchase.show', compact('purchase_returns', 'start', 'end'));
    }

    public function saleReturn(): View
    {
        return view('report.sale_return.index');
    }

    public function showSaleReturn(Request $request): View
    {
        $start = $request->start;
        $end = $request->end;
        $sale_returns = SaleInvoiceReturn::where('entag_ERF_id',null)->where('branch_id', session('branch_id'))->whereDate('created_at', '>=', $request->start)->whereDate('created_at', '<=', $request->end)->get();
        return view('report.sale_return.show', compact('sale_returns', 'start', 'end'));
    }

    public function purchaseReturn(): View
    {
        return view('report.purchase_return.index');
    }

    public function showPurchaseReturn(Request $request): View
    {
        $start = $request->start;
        $end = $request->end;
        $pruchase_returns = PurchaseInvoiceReturn::where('supplier_id','!=',null)
        ->where('branch_id', session('branch_id'))->whereDate('created_at', '>=', $request->start)->whereDate('created_at', '<=', $request->end)->get();
        return view('report.purchase_return.show', compact('pruchase_returns', 'start', 'end'));
    }

    public function customerAccount(): View
    {
        $customers = Tree4::where('tree3_code', 1205)->get();
        if(Auth::user()->representative_id != null){
            $sale_invoice_ids = SaleInvoice::where('entag_ERF_id',null)->where('branch_id', session('branch_id'))->where('representative_id', Auth::user()->representative_id)->pluck('customer_id');
            $sale_invoice_return_ids = SaleInvoiceReturn::where('branch_id', session('branch_id'))->where('representative_id', Auth::user()->representative_id)->pluck('customer_id');

            // دمج وتصفية التكرارات
            $customer_ids = $sale_invoice_ids->merge($sale_invoice_return_ids)->unique();
            $customers = Tree4::whereIn('id',$customer_ids)->get();
        }
        return view('report.customer.account_index', compact('customers'));
    }

    public function customerAccountShow(Request $request)
    {
       
        $customerId = $request->customer_id;
        $start = $request->start;
        $end = $request->end;
        $current_balance = 0;
        $customer = Tree4::find($customerId);

        // الخطوة 1: جيب كل أرقام العمليات (constant_number) للعميل فقط
        $customerConstants = Restriction::where('tree4_id', $customerId)
        ->where('branch_id', session('branch_id'))
        ->whereDate('created_at', '>=', $start)
        ->whereDate('created_at', '<=', $end)->pluck('constant_number')->unique()->toArray();

        // الخطوة 2: جيب العمليات التي لها نفس constant_number، لكن ليست للعميل
        // $operations = Restriction::with('tree4')->whereIn('constant_number', $customerConstants)->where('tree4_id', '!=', $customerId)->whereDate('created_at', '>=', $start)->whereDate('created_at', '<=', $end)->orderBy('created_at', 'asc')->orderBy('id', 'asc')->get();
        $operations = Restriction::with('tree4')->where('tree4_id', $customerId)
        ->whereDate('created_at', '>=', $start)->whereDate('created_at', '<=', $end)
        ->orderBy('created_at', 'asc')->orderBy('id', 'asc')->get();
        
       
        $madin_opening = Restriction::where('branch_id', session('branch_id'))
        ->where('tree4_id',$customerId)
        ->whereDate('created_at', '>=', $start)
        ->whereDate('created_at', '<=', $end)->sum('madin');

        $dain_opening = Restriction::where('branch_id', session('branch_id'))
        ->where('tree4_id',$customerId)
        ->whereDate('created_at', '>=', $start)
        ->whereDate('created_at', '<=', $end)->sum('dain');

      
        // $dain_opening = Restriction::where('branch_id', session('branch_id'))->whereTree4_id($customerId)->whereDate('created_at', '<', $start)->sum('dain');
        $blance = $dain_opening - $madin_opening;
     
     
        foreach ($operations as $operation) {
            // قيمة المدين والدائن
            $madin_value = $operation->dain == 0 ? $operation->madin : 0;
            $dain_value = $operation->madin == 0 ? $operation->dain : 0;

            // فرق العملية وتحديث الرصيد
            $difference = $madin_value - $dain_value;
            $current_balance += $difference;

            // إضافة الحقول للحلقة
            $operation->madin_value = $madin_value;
            $operation->dain_value = $dain_value;
            $operation->balance = $current_balance;

                if ($operation->tree4_code) {
                $tree4 = Tree4::where('tree4_code',$operation->tree4_code)->first();
                $operation->name = $tree4->tree4_name; 
                }           

        }

        return view('report.customer.account_show', [
            'operations' => $operations,
            'start' => $start,
            'end' => $end,
            'blance' => $blance,
            'customer' => $customer,
        ]);
    }

    public function supplierAccount(): View
    {
        $suppliers = Tree4::where('tree3_code', 2301)->get();
        return view('report.supplier.account_index', compact('suppliers'));
    }

    public function supplierAccountShow(Request $request)
    {
        $supplierId = $request->supplier_id;
        $start = $request->start;
        $end = $request->end;
        $supplier = Tree4::find($supplierId);
        $current_balance = 0;

        $supplierConstants = Restriction::where('tree4_id', $supplierId)->where('branch_id', session('branch_id'))->whereDate('created_at', '>=', $start)->whereDate('created_at', '<=', $end)->pluck('constant_number')->unique()->toArray();

        // $operations = Restriction::with('tree4')->whereIn('constant_number', $supplierConstants)
        // ->where('tree4_id', '!=', $supplierId)->whereDate('created_at', '>=', $start)
        // ->whereDate('created_at', '<=', $end)->orderBy('created_at', 'asc')
        // ->orderBy('id', 'asc')->get();
        $operations = Restriction::with('tree4')->where('tree4_id', $supplierId)
        ->whereDate('created_at', '>=', $start)->whereDate('created_at', '<=', $end)
        ->orderBy('created_at', 'asc')->orderBy('id', 'asc')->get();  
            

        // $madin_opening = Restriction::where('branch_id', session('branch_id'))
        // ->whereTree4_id($request->supplier_id)->whereDate('created_at', '<', $start)->sum('madin');
        $madin_opening = Restriction::where('branch_id', session('branch_id'))
        ->where('tree4_id',$supplierId)
        ->whereDate('created_at', '>=', $start)
        ->whereDate('created_at', '<=', $end)->sum('madin');

        $dain_opening = Restriction::where('branch_id', session('branch_id'))
        ->where('tree4_id',$supplierId)
        ->whereDate('created_at', '>=', $start)
        ->whereDate('created_at', '<=', $end)->sum('dain');

        $blance = $dain_opening - $madin_opening;

        foreach ($operations as $operation) {
            // قيمة المدين والدائن
            $madin_value = $operation->dain == 0 ? $operation->madin : 0;
            $dain_value = $operation->madin == 0 ? $operation->dain : 0;

            // فرق العملية وتحديث الرصيد
            $difference =  $dain_value -$madin_value;
            $current_balance += $difference;

            // إضافة الحقول للحلقة
            $operation->madin_value = $madin_value;
            $operation->dain_value = $dain_value;
            $operation->balance = $current_balance;
        }

        return view('report.supplier.account_show', [
            'operations' => $operations,
            'start' => $start,
            'end' => $end,
            'blance' => $blance,
            'supplier' => $supplier,
        ]);
        // }
    }

    public function safeAccount(): View
    {
        $safes = Tree4::where('tree3_code', 1202)->get();
        return view('report.safe.index', compact('safes'));
    }

    public function safeAccountShow(Request $request)
    {
        $safeId = $request->safe_id;
        $start = $request->start;
        $end = $request->end;

        $safe = Tree4::find($safeId);
        $current_balance = 0;

        // نحسب الرصيد الافتتاحي من القيود الحقيقية
        $madin_opening = Restriction::where('branch_id', session('branch_id'))->where('tree4_id', $safeId)->whereDate('created_at', '<', $start)->sum('madin');

        $dain_opening = Restriction::where('branch_id', session('branch_id'))->where('tree4_id', $safeId)->whereDate('created_at', '<', $start)->sum('dain');

        $opening_balance = $madin_opening - $dain_opening;
        $current_balance = $opening_balance;

        // القيود داخل الفترة فقط
        $safeConstants = Restriction::where('branch_id', session('branch_id'))->where('tree4_id', $safeId)->whereDate('created_at', '>=', $start)->whereDate('created_at', '<=', $end)->pluck('constant_number')->unique()->toArray();

        $operations = Restriction::with('tree4')->whereIn('constant_number', $safeConstants)->where('tree4_id', $safeId)->whereDate('created_at', '>=', $start)->whereDate('created_at', '<=', $end)->orderBy('created_at', 'asc')->orderBy('id', 'asc')->get();

        foreach ($operations as $operation) {
            $madin_value = $operation->madin;
            $dain_value = $operation->dain;

            $others = Restriction::with('tree4')
                ->where('constant_number', $operation->constant_number)
                ->where('tree4_id', '!=', $safeId)
                ->where(function ($q) use ($madin_value, $dain_value) {
                    if ($madin_value > 0) {
                        $q->where('dain', '>', 0);
                    } else {
                        $q->where('madin', '>', 0);
                    }
                })
                ->get();

                if ($operation->tree4_code) {
                $tree4 = Tree4::where('tree4_code',$operation->tree4_code)->first();
                $operation->name = $tree4->tree4_name; 
                }else{
                    $operation->name = 'طياري';
                }

            // $names = $others->pluck('tree4.tree4_name')->filter()->unique()->toArray();
            // $operation->name = count($names) > 0 ? implode(' + ', $names) : 'غير محدد';

            $operation->madin_value = $madin_value > 0 ? $madin_value : 0;
            $operation->dain_value = $dain_value > 0 ? $dain_value : 0;

            $current_balance += $madin_value - $dain_value;
            $operation->balance = $current_balance;
        }

        return view('report.safe.show', [
            'operations' => $operations,
            'start' => $start,
            'end' => $end,
            'blance' => $opening_balance,
            'safe' => $safe,
        ]);
    }

    public function bankAccount(): View
    {
        $banks = Tree4::where('tree3_code', 1203)->get();
        return view('report.bank.index', compact('banks'));
    }

    public function bankAccountShow(Request $request)
    {
        $bankId = $request->bank_id;
        $start = $request->start;
        $end = $request->end;
        $current_balance = 0;
        $bank = Tree4::find($bankId);

        $madin_opening = Restriction::where('branch_id', session('branch_id'))->where('tree4_id', $bankId)->whereDate('created_at', '<', $start)->sum('madin');

        $dain_opening = Restriction::where('branch_id', session('branch_id'))->where('tree4_id', $bankId)->whereDate('created_at', '<', $start)->sum('dain');

        $opening_balance = $madin_opening - $dain_opening;
        $current_balance = $opening_balance;

        // القيود داخل الفترة فقط
        $bankConstants = Restriction::where('branch_id', session('branch_id'))->where('tree4_id', $bankId)->whereDate('created_at', '>=', $start)->whereDate('created_at', '<=', $end)->pluck('constant_number')->unique()->toArray();

        $operations = Restriction::with('tree4')->whereIn('constant_number', $bankConstants)->where('tree4_id', $bankId)->whereDate('created_at', '>=', $start)->whereDate('created_at', '<=', $end)->orderBy('created_at', 'asc')->orderBy('id', 'asc')->get();

        foreach ($operations as $operation) {
            $madin_value = $operation->madin;
            $dain_value = $operation->dain;

            $others = Restriction::with('tree4')
                ->where('constant_number', $operation->constant_number)
                ->where('tree4_id', '!=', $bankId)
                ->where(function ($q) use ($madin_value, $dain_value) {
                    if ($madin_value > 0) {
                        $q->where('dain', '>', 0);
                    } else {
                        $q->where('madin', '>', 0);
                    }
                })->get();

                if ($operation->tree4_code) {
                $tree4 = Tree4::where('tree4_code',$operation->tree4_code)->first();
                if( $tree4  != null){
                    $operation->name = $tree4->tree4_name; 
                }else{
                    $operation->name = '-'; 
                }
                }else{
                    $operation->name = 'طياري';
                }
               

            // $names = $others->pluck('tree4.tree4_name')->filter()->unique()->toArray();
            // $operation->name = count($names) > 0 ? implode(' + ', $names) : 'غير محدد';

            $operation->madin_value = $madin_value > 0 ? $madin_value : 0;
            $operation->dain_value = $dain_value > 0 ? $dain_value : 0;

            $current_balance += $madin_value - $dain_value;
            $operation->balance = $current_balance;
        }
        return view('report.bank.show', [
            'operations' => $operations,
            'start' => $start,
            'end' => $end,
            'blance' => $opening_balance,
            'bank' => $bank,
        ]);
    }

    public function representativeAccount(): View
    {
        $representatives = Representative::statusActive()->get();
        return view('report.representative.index', compact('representatives'));
    }

    public function representativeAccountShow(Request $request)
    {
        $name = $request->representative_id;
        $start = $request->start;
        $end = $request->end;

        $representative = Tree4::find($request->representative_id);
        $sale_invoices = SaleInvoice::where('entag_ERF_id',null)->whereRepresentative_id($request->representative_id)->where('branch_id', session('branch_id'))->whereDate('created_at', '>=', $request->start)->whereDate('created_at', '<=', $request->end)->latest()->get();
        $sale_invoices_return = SaleInvoiceReturn::whereRepresentative_id($request->representative_id)->where('branch_id', session('branch_id'))->whereDate('created_at', '>=', $request->start)->whereDate('created_at', '<=', $request->end)->latest()->get();
        $purchase_invoices = PurchaseInvoice::whereRepresentative_id($request->representative_id)->where('branch_id', session('branch_id'))->whereDate('created_at', '>=', $request->start)->whereDate('created_at', '<=', $request->end)->latest()->get();
        $purchase_invoices_return = PurchaseInvoiceReturn::whereRepresentative_id($request->representative_id)->where('branch_id', session('branch_id'))->whereDate('created_at', '>=', $request->start)->whereDate('created_at', '<=', $request->end)->latest()->get();
        $opening_amount = SaleInvoice::where('entag_ERF_id',null)->whereRepresentative_id($request->representative_id)->where('branch_id', session('branch_id'))->whereDate('created_at', '<', $start)->sum('total_price');
        $opening_amount += SaleInvoiceReturn::whereRepresentative_id($request->representative_id)->where('branch_id', session('branch_id'))->whereDate('created_at', '<', $start)->sum('total_price');
        $opening_amount -= PurchaseInvoice::whereRepresentative_id($request->representative_id)->where('branch_id', session('branch_id'))->whereDate('created_at', '<', $start)->sum('total_price');
        $opening_amount -= PurchaseInvoiceReturn::whereRepresentative_id($request->representative_id)->where('branch_id', session('branch_id'))->whereDate('created_at', '<', $start)->sum('total_price');
        foreach ($sale_invoices as $sale_invoice) {
            $sale_invoice->type = 1;
        }
        foreach ($sale_invoices_return as $sale_invoice_return) {
            $sale_invoice_return->type = 2;
        }
        foreach ($purchase_invoices as $purchase_invoice) {
            $purchase_invoice->type = 3;
        }
        foreach ($purchase_invoices_return as $purchase_invoice_return) {
            $purchase_invoice_return->type = 4;
        }
        $representatives = $purchase_invoices->concat($purchase_invoices_return)->concat($sale_invoices)->concat($sale_invoices_return)->sortByDesc('id')->values();
        return view('report.representative.invoice', compact('representatives', 'start', 'end', 'representative'));
    }

    public function select_representative()
    {
        if(Auth::user()->representative_id != null)
        {
            $representative = Representative::find(Auth::user()->representative_id);
            $branch = Branch::find(session('branch_id'));
            return view('report.product.price',compact('representative','branch'));
        }
        
        $representatives = Representative::whereStatus(1)->get();
        return view('report.product.select_representative',compact('representatives'));
    }

    public function price(Request $request)
    {
        $representative = Representative::where('id',$request->representative_id)->first() ?? null;
        $categories = Category::with(['products'=>function($q){
            // category_id =>2 منتج نهائي
            $q->where('category_id',2);
        }])->orderBy('order')->get();
        $branch = Branch::find(session('branch_id'));
        return view('report.product.price', compact('categories','representative','branch'));
    }

    public function revenueAccount()
    {
        return view('report.revenue.index');
    }

    public function revenueAccountShow(Request $request)
    {
        $start = $request->start;
        $end = $request->end;
        $operations = Restriction::with('tree4')->where('branch_id', session('branch_id'))->where('type', 8)->where('madin', '!=', 0)->whereDate('created_at', '>=', $start)->whereDate('created_at', '<=', $end)->get();
        return view('report.revenue.show', compact('start', 'end', 'operations'));
    }

    public function expenseAccount()
    {
        return view('report.expense.index');
    }

    public function expenseAccountShow(Request $request)
    {
        $start = $request->start;
        $end = $request->end;
        $operations = Restriction::with('tree4')->where('branch_id', session('branch_id'))->where('type', 9)->where('dain', '!=', 0)->whereDate('created_at', '>=', $start)->whereDate('created_at', '<=', $end)->get();
        return view('report.expense.show', compact('start', 'end', 'operations'));
    }

    public function stock_detail_index()
    {
        $stocks = Stock::get();
        return view('report.stock.index', compact('stocks'));
    }

    public function stock_detail_show(Request $request)
    {
     
        $start = $request->start;
        $end = $request->end;
        $grouped = StockDetail::with('product', 'unit', 'stock')
        ->where('stock_id', $request->stock_id)->whereDate('created_at', '>=', $start)
        ->whereDate('created_at', '<=', $end)->get()->groupBy('product_id');

        $product_ids=[];
        $operations = [];
        foreach ($grouped as $item) {
            foreach ($item as  $value) {
            if (!in_array($value->product_id,$product_ids)) {
                array_push($product_ids,$value->product_id);
            }                
        }
        }

        foreach ($product_ids as $value) {
  
            $total_sader_from_product = StockDetail::where('product_id',$value)->sum('sader');
            $total_wared_to_product = StockDetail::where('product_id', $value)->sum('wared');
            $total = $total_wared_to_product - $total_sader_from_product;

             $product = Product::find($value);
           
            $operations[] = [
                'product_name' => $product->name,
                'wared_total' => $total_wared_to_product,
                'sader_total' => $total_sader_from_product,                
                // 'wared_total' => $item->first()->product->convertQuantity($item->sum('wared')),
                // 'sader_total' => $item->first()->product->convertQuantity($item->sum('sader')),
                // 'balance' => $item->first()->product->convertQuantity($item->first()->product->stocks()->where('stock_id', $request->stock_id)->first()->pivot->quantity),
                'balance' => $total,
                'stock_name' => Stock::find($request->stock_id)->name,
            ];  
        }      

      
        return view('report.stock.show', compact('start', 'end', 'operations'));
    }

    public function burrenIndex()
    {
        $stocks = Stock::statusActive()->get();
        return view('report.burren.index', compact('stocks'));
    }

    public function burrenShow(Request $request)
    {
    
        $stock_id = $request->stock_id ?? null;
        $stock = Stock::find($stock_id);

        $burrens = StockDetail::with(['product', 'product.units'])
            ->selectRaw(
                '
                product_id,
                IFNULL(SUM(sader), 0) as sader,
                IFNULL(SUM(CASE WHEN type != 7 THEN wared ELSE 0 END), 0) as wared,
                IFNULL(SUM(CASE WHEN type = 7 THEN wared ELSE 0 END), 0) as opening_balance,
                (
                    IFNULL(SUM(CASE WHEN type != 7 THEN wared ELSE 0 END), 0) +
                    IFNULL(SUM(CASE WHEN type = 7 THEN wared ELSE 0 END), 0) -
                    IFNULL(SUM(sader), 0)
                ) as available_balance',
            )
            ->when($stock_id, fn($q) => $q->where('stock_id', $stock_id))
            ->groupBy('product_id')
            ->get();

        return view('report.burren.show', compact('burrens', 'stock'));
    }

    public function accountStatement()
    {
        $sale_invoice_ids = SaleInvoice::where('entag_ERF_id',null)->where('branch_id', session('branch_id'))->where('representative_id', $request->representative_id)->pluck('customer_id');
            $sale_invoice_return_ids = SaleInvoiceReturn::where('branch_id', session('branch_id'))->where('representative_id', $request->representative_id)->pluck('customer_id');

            // دمج وتصفية التكرارات
            $customer_ids = $sale_invoice_ids->merge($sale_invoice_return_ids)->unique();
    
    }
}
