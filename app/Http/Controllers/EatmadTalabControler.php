<?php

namespace App\Http\Controllers;

use Auth;
use App\Models\Bank;
use App\Models\Stock;
use App\Models\Tree4;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Unit;
use App\Models\ProductCard;
use App\Models\ProductStock;
use App\Models\ProductUnits;
use App\Models\ProductRecipe;
use App\Models\Restriction;
use App\Models\SaleInvoice;
use App\Models\StockDetail;
use Illuminate\Http\Request;
use App\Models\Representative;
use App\Models\PurchaseInvoice;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;

class EatmadTalabControler extends Controller
{
    function index() {
     
        $purchase_invoices = PurchaseInvoice::where('supplier_id',null)->orderBy('id','desc')
        ->where('branch_id', session('branch_id'))->get();
        return view('eatmad_talab/index', compact('purchase_invoices'));
    }

    public function create()
    {

        $invoice_number = PurchaseInvoice::max('invoice_number') + 1;
        $suppliers = Tree4::whereTree3_code(2301)->whereStatus(1)->get();
        $representatives = Representative::statusActive()->get();
        $stocks = Stock::statusActive()->get();
        $safes = Tree4::where('tree3_code', '1202')->get();
        $banks = Tree4::where('tree3_code', '1203')->get();
        $products = Product::with('stocks', 'units')->inRandomOrder()->take(5)->get();
        foreach ($banks as $bank) {
            $bank_no = Bank::where('name', $bank->tree4_name)->first();
            $bank->no_bank = $bank_no->no_bank;
        }
        return view('eatmad_talab/create', compact('suppliers', 'representatives', 'invoice_number', 'stocks', 'safes', 'banks', 'products'));
    }    


    function review($id) {
        $purchase_invoices = PurchaseInvoice::with('details.product')->where('branch_id', session('branch_id'))
        ->orderByDesc('invoice_number')->find($id);

        // الكود القديم الخاص بفواتير صرف الخام والمصروفات (غير مستخدم في التكلفة حالياً)
        $sale_invoices = SaleInvoice::with('details')->where('entag_ERF_id',$purchase_invoices->id)->get();
        $total_amount = SaleInvoice::with('details')->where('entag_ERF_id',$purchase_invoices->id)->sum('total_amount');;
        $total_expenses_cash = Expense::with('purchaseInvoice')
        ->where('entag_ERF_id',$purchase_invoices->id)->sum('cach_name');
        $total_expenses_bank = Expense::with('purchaseInvoice')
        ->where('entag_ERF_id',$purchase_invoices->id)->sum('bank_name');

        $expenses = Expense::with('purchaseInvoice')->where('entag_ERF_id',$purchase_invoices->id)
        ->where('branch_id', session('branch_id'))->get();

        $required_materials = [];
        $missing_recipes = [];
        $total_cost = 0;
        $total_qty_base = 0;

        foreach ($purchase_invoices->details as $detail) {
            $finalUnit = ProductUnits::where([
                'product_id' => $detail->product_id,
                'unit_id' => $detail->unit_id,
            ])->first();

            $finalFactor = (float) ($finalUnit->conversion_factor ?? 1);
            if ($finalFactor <= 0) {
                $finalFactor = 1;
            }

            $order_qty_base = (float) $detail->qty * $finalFactor;
            $total_qty_base += $order_qty_base;

            $recipe = ProductRecipe::with(['items.rawProduct', 'items.unit'])
                ->where('product_id', $detail->product_id)->first();

            if (!$recipe) {
                $missing_recipes[] = $detail->product->name ?? $detail->product_id;
                continue;
            }

            foreach ($this->materialLines($recipe, $order_qty_base) as $line) {
                $key = $line['raw_product_id'] . '_' . $line['unit_id'];

                if (!isset($required_materials[$key])) {
                    $required_materials[$key] = [
                        'raw_product_name' => $line['raw_product_name'],
                        'unit_name' => $line['unit_name'],
                        'qty_base' => 0,
                        'price_base' => $line['price_base'],
                        'total' => 0,
                    ];
                }

                $required_materials[$key]['qty_base'] += $line['qty_base'];
                $required_materials[$key]['total'] += $line['total'];
                $total_cost += $line['total'];
            }
        }

        $price_unit = $total_qty_base > 0 ? $total_cost / $total_qty_base : 0;

        return view('eatmad_talab/review', compact('purchase_invoices',
        'sale_invoices','expenses','total_cost','price_unit','required_materials','missing_recipes','total_qty_base'));

    }

    function publishTalab($id) {
 
        DB::beginTransaction();
        $purchase_invoice = PurchaseInvoice::with(['details.product'])->findOrFail($id);
        $purchase_invoice->update(['entag_status_purchase'=>1]);

        ////////////// فواتير الخام المصروف للطلبية القديمة (لا تدخل في التكلفة) /////////////
        $sale_invoices = SaleInvoice::with('details')->where('entag_ERF_id',$purchase_invoice->id)->get();

        foreach ($sale_invoices as $key => $value) {
            $sale_invoice = SaleInvoice::find($value->id);
            $sale_invoice->update(['entage_status'=>1]);         
        }

        $total_order_cost = 0;
        $total_order_qty_base = 0;
        $price_befor = 0;
        $price_after = 0;

        foreach ($purchase_invoice->details as $value) {

            $recipe = ProductRecipe::with(['items.rawProduct', 'items.unit'])
                ->where('product_id', $value->product_id)->first();

            if (!$recipe) {
                DB::rollback();
                return back()->withErrors([
                    'error' => 'لا توجد وصفة إنتاج للمنتج: ' . ($value->product->name ?? $value->product_id),
                ]);
            }

            $finalUnit = ProductUnits::where([
                'product_id' => $value->product_id,
                'unit_id' => $value->unit_id,
            ])->first();

            $finalFactor = (float) ($finalUnit->conversion_factor ?? 1);
            if ($finalFactor <= 0) {
                $finalFactor = 1;
            }

            $order_qty_base = (float) $value->qty * $finalFactor;
            $total_order_qty_base += $order_qty_base;

            $detail_cost = 0;

            foreach ($recipe->items as $item) {
                $productUnit = ProductUnits::where([
                    'product_id' => $item->raw_product_id,
                    'unit_id' => $item->unit_id,
                ])->first();

                $unitFactor = (float) ($productUnit->conversion_factor ?? 1);
                if ($unitFactor <= 0) {
                    $unitFactor = 1;
                }

                $price = $item->price_override !== null
                    ? (float) $item->price_override
                    : (float) ($productUnit->price ?? 0);

                $needed_base = (float) $item->qty * $unitFactor * $order_qty_base;

                $total_wared = (float) StockDetail::where('product_id', $item->raw_product_id)->sum('wared');
                $total_sader = (float) StockDetail::where('product_id', $item->raw_product_id)->sum('sader');
                $available = $total_wared - $total_sader;

                if ($needed_base > $available + 0.00005) {
                    DB::rollback();
                    $rawName = $item->rawProduct->name ?? $item->raw_product_id;

                    return back()->withErrors([
                        'error' => "الكمية غير كافية للمادة الخام: {$rawName}. المطلوب: {$needed_base} المتاح: {$available}",
                    ]);
                }

                StockDetail::create([
                    'product_id' => $item->raw_product_id,
                    'unit_id' => $item->unit_id,
                    'stock_id' => $purchase_invoice->stock_id,
                    'sader' => $needed_base,
                    'user_id' => Auth::id(),
                    'type' => 11, // صرف خام
                    'purchase_invoice_id' => $purchase_invoice->id,
                ]);

                $productStock = ProductStock::where([
                    'product_id' => $item->raw_product_id,
                    'stock_id' => $purchase_invoice->stock_id,
                ])->first();

                if ($productStock) {
                    $productStock->update([
                        'quantity' => $productStock->quantity - $needed_base,
                    ]);
                }

                $lastProductCard = ProductCard::where('product_id', $item->raw_product_id)->latest('id')->first();
                $blance = (float) ($lastProductCard->balance ?? 0);

                $productCard = new ProductCard();
                $productCard->document_number = $purchase_invoice->invoice_number;
                $productCard->product_id = $item->raw_product_id;
                $productCard->note = 'صرف خام لطلب إنتاج رقم ' . $purchase_invoice->invoice_number;
                $productCard->quantity_in = 0;
                $productCard->quantity_out = $needed_base;
                $productCard->balance = $blance - $needed_base;
                $productCard->type = 11; // صرف خام
                $productCard->save();

                $detail_cost += $needed_base * ($price / $unitFactor);
            }

            $total_order_cost += $detail_cost;

            $cost_per_unit = $order_qty_base > 0 ? $detail_cost / $order_qty_base : 0;

            $product = Product::with('stocks','units')->find($value->product_id);
            $product_units = ProductUnits::where('product_id', $value->product_id)->get();

            /////////// تحديث سعر الشراء للمنتج النهائي بدون المساس بسعر البيع /////////////
            foreach ($product_units as $unit) {
                if ($unit->id == $value->unit_id) {
                    $price_befor = $unit->price_purchase;
                }

                $unit->update([
                    'price_purchase' => $cost_per_unit * (float) $unit->conversion_factor,
                ]);

                if ($unit->id == $value->unit_id) {
                    $price_after = $unit->price_purchase;
                }
            }
            /////////// تحديث سعر الشراء للمنتج النهائي بدون المساس بسعر البيع /////////////

            $product_unit = $product->units()->where('unit_id', $value->unit_id)->first();
            
            $qty = ((float) str_replace(',', '', $value->qty) + 
            (float) str_replace(',', '', $value->bounce)) * $product_unit->pivot->conversion_factor;

            $productStock = $product->stocks()->where('stock_id', $product->stocks[0]->id)->first();

            StockDetail::create([
                'product_id' => $value->product_id,
                'unit_id' => $value->unit_id,
                'stock_id' => $product->stocks[0]->id,
                'wared' => $qty,
                'user_id' => Auth::id(),
                'type' => 2,
                'branch_id' => session('branch_id'),
                'purchase_invoice_id' => $purchase_invoice->id,
            ]);

            if ($productStock) {
                $productCard =
                    ProductCard::where('product_id', $product->id)
                        ->latest()
                        ->first() ?? null;

                $blance = $productCard->balance ?? 0;
                $newQuantity = $productStock->pivot->quantity + $qty;
                $product->stocks()->syncWithoutDetaching([
                    $product->stocks[0]->id => ['quantity' => $newQuantity],
                ]);
                $productCard = new ProductCard();
                $productCard->document_number = $purchase_invoice->invoice_number;
                $productCard->product_id = $product->id;
                $productCard->note = 'فاتورة إعتماد طلبيه رقم'.' '.$purchase_invoice->invoice_number;
                $productCard->quantity_in = $qty;
                $productCard->quantity_out = 0;
                $productCard->balance = $blance + $qty;
                $productCard->type = 10;
                $productCard->save();
            }

        }

        $purchase_invoice->update([
            'total_cost' => $total_order_cost,
            'price_befor' => $price_befor,
            'price_after' => $price_after,
        ]);

        DB::commit();
  
      return back()->with('success_deleted', 'تم إعتماد الطلب بنجاح');
    }

    private function materialLines(ProductRecipe $recipe, float $orderQtyBase): array
    {
        $lines = [];

        foreach ($recipe->items as $item) {
            $productUnit = ProductUnits::where([
                'product_id' => $item->raw_product_id,
                'unit_id' => $item->unit_id,
            ])->first();

            $unitFactor = (float) ($productUnit->conversion_factor ?? 1);
            if ($unitFactor <= 0) {
                $unitFactor = 1;
            }

            $price = $item->price_override !== null
                ? (float) $item->price_override
                : (float) ($productUnit->price ?? 0);

            $qtyBase = (float) $item->qty * $unitFactor * $orderQtyBase;
            $priceBase = $price / $unitFactor;

            $lines[] = [
                'raw_product_id' => $item->raw_product_id,
                'raw_product_name' => $item->rawProduct->name ?? '-',
                'unit_id' => $item->unit_id,
                'unit_name' => $item->unit->name ?? '-',
                'qty_base' => $qtyBase,
                'price_base' => $priceBase,
                'total' => $qtyBase * $priceBase,
            ];
        }

        return $lines;
    }
}
