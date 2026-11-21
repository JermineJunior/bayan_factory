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
use App\Models\PurchaseInvoiceServiceLine;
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
        $purchase_invoices = PurchaseInvoice::with('details.product')
            ->where('branch_id', session('branch_id'))
            ->findOrFail($id);

        $sarf_invoices = SaleInvoice::with(['details.product', 'details.unit'])
            ->where('entag_ERF_id', $purchase_invoices->id)
            ->where('sale_invoice_type', 4)
            ->get();

        $total_cost = (float) $sarf_invoices->sum('total_amount');
        $total_qty_base = 0;
        $estimated_recipe_cost = 0;
        $estimated_services_cost = 0;
        $estimated_service_lines = [];

        foreach ($purchase_invoices->details as $detail) {
            $finalUnit = ProductUnits::where([
                'product_id' => $detail->product_id,
                'unit_id' => $detail->unit_id,
            ])->first();

            $finalFactor = (float) ($finalUnit->conversion_factor ?? 1);
            if ($finalFactor <= 0) {
                $finalFactor = 1;
            }

            $orderQtyBase = (float) $detail->qty * $finalFactor;
            $total_qty_base += $orderQtyBase;

            $recipe = ProductRecipe::with(['items', 'services.service'])
                ->where('product_id', $detail->product_id)->first();

            if ($recipe) {
                foreach ($recipe->items as $item) {
                    $rawUnit = ProductUnits::where([
                        'product_id' => $item->raw_product_id,
                        'unit_id' => $item->unit_id,
                    ])->first();

                    $price = $item->price_override !== null
                        ? (float) $item->price_override
                        : (float) ($rawUnit->price ?? 0);

                    $estimated_recipe_cost += (float) $item->qty * $price * $orderQtyBase;
                }

                foreach ($recipe->services as $line) {
                    $price = $line->price_override !== null
                        ? (float) $line->price_override
                        : (float) ($line->service->price ?? 0);

                    $service_qty = (float) $line->qty * $orderQtyBase;
                    $service_total = $service_qty * $price;

                    $estimated_service_lines[] = [
                        'product_name' => $detail->product->name ?? '-',
                        'service_name' => $line->service->name ?? '-',
                        'qty' => $service_qty,
                        'price' => $price,
                        'total' => $service_total,
                    ];

                    $estimated_services_cost += $service_total;
                }
            }
        }

        $price_unit = $total_qty_base > 0 ? $total_cost / $total_qty_base : 0;

        return view('eatmad_talab/review', compact(
            'purchase_invoices',
            'sarf_invoices',
            'total_cost',
            'estimated_recipe_cost',
            'estimated_services_cost',
            'estimated_service_lines',
            'price_unit',
            'total_qty_base'
        ));
    }

    function publishTalab($id) {
        DB::beginTransaction();

        $purchase_invoice = PurchaseInvoice::with(['details.product'])->findOrFail($id);

        $sale_invoices = SaleInvoice::where('entag_ERF_id', $purchase_invoice->id)
            ->where('sale_invoice_type', 4)->get();

        if ($sale_invoices->count() == 0) {
            DB::rollback();
            return back()->withErrors(['error' => 'لا يوجد صرف خام لهذا الطلب']);
        }

        $purchase_invoice->update(['entag_status_purchase' => 1]);

        foreach ($sale_invoices as $sale_invoice) {
            $sale_invoice->update(['entage_status' => 1]);
        }

        $materials_total = (float) $sale_invoices->sum('total_amount');

        $qty_base_by_detail = [];
        $weight_by_detail = [];
        $total_qty_base = 0;
        $total_weight = 0;

        foreach ($purchase_invoice->details as $detail) {
            $finalUnit = ProductUnits::where([
                'product_id' => $detail->product_id,
                'unit_id' => $detail->unit_id,
            ])->first();

            $finalFactor = (float) ($finalUnit->conversion_factor ?? 1);
            if ($finalFactor <= 0) {
                $finalFactor = 1;
            }

            $qty_base = (float) $detail->qty * $finalFactor;
            $qty_base_by_detail[$detail->id] = $qty_base;
            $total_qty_base += $qty_base;

            $materials_per_unit = $this->recipeMaterialsCostPerUnit($detail->product_id);
            $weight = $qty_base * $materials_per_unit;
            $weight_by_detail[$detail->id] = $weight;
            $total_weight += $weight;
        }

        $invoice_total_cost = 0;
        $price_befor = 0;
        $price_after = 0;

        foreach ($purchase_invoice->details as $value) {
            $qty_base = $qty_base_by_detail[$value->id] ?? 0;

            if ($total_weight > 0) {
                $materials_cost = $materials_total * ($weight_by_detail[$value->id] / $total_weight);
            } elseif ($total_qty_base > 0) {
                $materials_cost = $materials_total * ($qty_base / $total_qty_base);
            } else {
                $materials_cost = 0;
            }

            $services_cost = 0;

            PurchaseInvoiceServiceLine::where('purchase_invoice_detail_id', $value->id)->delete();

            $recipe = ProductRecipe::with('services.service')
                ->where('product_id', $value->product_id)->first();

            if ($recipe) {
                foreach ($recipe->services as $line) {
                    $price = $line->price_override !== null
                        ? (float) $line->price_override
                        : (float) ($line->service->price ?? 0);

                    $service_qty = (float) $line->qty * $qty_base;
                    $service_total = $service_qty * $price;

                    PurchaseInvoiceServiceLine::create([
                        'purchase_invoice_detail_id' => $value->id,
                        'service_id' => $line->service_id,
                        'service_name' => $line->service->name ?? '',
                        'qty' => $service_qty,
                        'price' => $price,
                        'total' => $service_total,
                    ]);

                    $services_cost += $service_total;
                }
            }

            $detail_total_cost = $materials_cost + $services_cost;
            $unit_cost = $qty_base > 0 ? $detail_total_cost / $qty_base : 0;

            $value->update([
                'materials_cost' => $materials_cost,
                'services_cost' => $services_cost,
                'total_cost' => $detail_total_cost,
                'unit_cost' => $unit_cost,
            ]);

            $invoice_total_cost += $detail_total_cost;

            $product = Product::with('stocks', 'units')->find($value->product_id);
            $product_units = ProductUnits::where('product_id', $value->product_id)->get();

            foreach ($product_units as $unit) {
                if ($unit->id == $value->unit_id) {
                    $price_befor = $unit->price_purchase;
                }

                $unit->update([
                    'price_purchase' => $unit_cost * (float) $unit->conversion_factor,
                ]);

                if ($unit->id == $value->unit_id) {
                    $price_after = $unit->price_purchase;
                }
            }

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
                $productCard->note = 'فاتورة إعتماد طلبيه رقم' . ' ' . $purchase_invoice->invoice_number;
                $productCard->quantity_in = $qty;
                $productCard->quantity_out = 0;
                $productCard->balance = $blance + $qty;
                $productCard->type = 10;
                $productCard->save();
            }
        }

        $purchase_invoice->update([
            'total_cost' => $invoice_total_cost,
            'price_befor' => $price_befor,
            'price_after' => $price_after,
        ]);

        DB::commit();

        return back()->with('success_deleted', 'تم إعتماد الطلب بنجاح');
    }

    private function recipeMaterialsCostPerUnit($productId): float
    {
        $recipe = ProductRecipe::with('items')->where('product_id', $productId)->first();

        if (!$recipe) {
            return 0;
        }

        $total = 0;

        foreach ($recipe->items as $item) {
            $price = $item->price_override !== null
                ? (float) $item->price_override
                : $this->unitPurchasePrice($item->raw_product_id, $item->unit_id);

            $total += (float) $item->qty * $price;
        }

        return $total;
    }

    private function unitPurchasePrice($productId, $unitId): float
    {
        $productUnit = ProductUnits::where([
            'product_id' => $productId,
            'unit_id' => $unitId,
        ])->first();

        return (float) ($productUnit->price ?? 0);
    }
}
