<?php

namespace App\Http\Controllers;

use Illuminate\View\View;
use App\Models\Unit;
use App\Models\Stock;
use App\Models\Product;
use App\Models\ProductType;
use App\Models\ProductCard;
use App\Models\SaleInvoice;
use App\Models\StockDetail;
use App\Models\ProductStock;
use App\Models\ProductUnits;
use Illuminate\Http\Request;
use App\Models\PurchaseInvoice;
use App\Models\SaleReturnDetail;
use App\Models\PreliminaryDetail;
use App\Models\SaleInvoiceDetail;
use App\Models\SaleInvoiceReturn;
use Illuminate\Http\JsonResponse;
use App\Models\PreliminaryInvoice;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use App\Models\PurchaseReturnDetail;
use Illuminate\Support\Facades\Auth;
use App\Models\PurchaseInvoiceDetail;
use App\Models\PurchaseInvoiceReturn;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;

class RawMaterialController extends Controller
{
    public function index(): View
    {
        //////////////////   get raw material has quantity   ////////////////////////
        $product_stocks = ProductStock::get();
        $product_ids = [];
        foreach ($product_stocks as $value) {
            if (!in_array($value->product_id, $product_ids)) {
                array_push($product_ids, $value->product_id);
            }
        }

        $products = Product::where('category_id', 1)->whereIn('id', $product_ids)
            ->with('category', 'stockDetails')->orderBy('id', 'DESC')->get();

        foreach ($products as $product) {
            /// مبيعات + مشتريات
            $total_sader_from_product = StockDetail::where('product_id', $product->id)->sum('sader');
            $total_wared_to_product = StockDetail::where('product_id', $product->id)->sum('wared');
            $product['available'] = $total_wared_to_product - $total_sader_from_product;
        }
        //////////////////   get raw material has quantity   ////////////////////////

        return view('raw_material.index', compact('products'));
    }

    public function create(): View
    {
        $stocks = Stock::get();
        $units = Unit::statusActive()->get();
        $productTypes = ProductType::statusActive()->orderBy('name')->get();
        return view('raw_material.create', compact('stocks', 'units', 'productTypes'));
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        try {
            DB::beginTransaction();

            $barcode = $request->get('barcode') ?? rand(1000000, 999999999);

            $product = Product::create([
                'barcode' => $barcode,
                'name' => $request->name,
                'name_en' => $request->name_en,
                'category_id' => 1,
                'product_type_id' => $request->product_type_id,
                'expire_date' => $request->expire_date,
                'unit_reorder_level' => $request->unit_reorder_level,
                'unit_qty' => $request->unit_opening_balance,
            ]);

            $units = collect($request->units)->mapWithKeys(function ($unit) {
                return [
                    $unit['unit_id'] => [
                        'price_usd' => $unit['price_usd'] ?? null,
                        'price_purchase_usd' => $unit['price_purchase_usd'] ?? null,
                        'price' => $unit['price'],
                        'conversion_factor' => $unit['conversion_factor'],
                        'price_purchase' => $unit['price_purchase'],
                    ],
                ];
            });

            $reorder_level = null;

            foreach ($request->units as $unit) {
                if ($unit['unit_id'] == $request->unit_reorder_level) {
                    $reorder_level = $request->reorder_level * $unit['conversion_factor'];
                }
            }

            if (is_null($reorder_level)) {
                DB::rollBack();
                return redirect()
                    ->route('raw-material.index')
                    ->withErrors(['error' => 'الوحدة المستخدمة في حد الطلب غير متوفرة.']);
            }

            $product->update([
                'reorder_level' => $reorder_level,
            ]);

            $product->units()->attach($units);

            $stocks = Stock::get();

            foreach ($stocks as $stock) {
                $product->stocks()->attach($stock->id, [
                    'quantity' => 0,
                    'unit_stock' => $product->units()->first()->pivot->unit_id,
                ]);
            }

            DB::commit();

            return redirect()->route('raw-material.index')->with('success_created', 'تمت إضافة المادة الخام بنجاح.');
        } catch (\Exception $exception) {
            DB::rollBack();
            return redirect()
                ->route('raw-material.index')
                ->withErrors(['error' => $exception->getMessage()]);
        }
    }

    public function edit($id): View
    {
        $product = Product::with(['category', 'productType', 'units', 'stocks'])->where('category_id', 1)->findOrFail($id);
        $stocks = Stock::statusActive()->get();
        $units = Unit::statusActive()->get();
        $productTypes = ProductType::statusActive()->where('category_id', 1)->orderBy('name')->get();
        $reorder_level = $product->reorder_level;

        foreach ($product->units as $unit) {
            if ($unit->pivot->unit_id == $product->unit_reorder_level) {
                $reorder_level = $product->reorder_level / $unit->pivot->conversion_factor;
            }
        }

        return view('raw_material.edit', compact('product', 'stocks', 'units', 'productTypes', 'reorder_level'));
    }

    public function update(Product $product, UpdateProductRequest $request): RedirectResponse
    {
        try {
            DB::beginTransaction();

            if ($product->category_id != 1) {
                DB::rollBack();
                return redirect()->route('raw-material.index')->withErrors(['error' => 'هذا المنتج ليس مادة خام.']);
            }

            $productStocks = DB::table('product_stocks')
                ->where(['product_id' => $product->id])
                ->get();

            ProductUnits::where('product_id', $product->id)->delete();

            $barcode = $request->get('barcode') ?? 'bayan_item' . rand(1000000, 999999999);

            $product->update([
                'barcode' => $barcode,
                'name' => $request->name,
                'name_en' => $request->name_en,
                'category_id' => 1,
                'product_type_id' => $request->product_type_id,
                'expire_date' => $request->expire_date,
                'unit_purchase_price' => $request->unit_purchase_price,
                'unit_reorder_level' => $request->unit_reorder_level,
                'unit_qty' => $request->unit_opening_balance,
            ]);

            $units = collect($request->units)->mapWithKeys(function ($unit) {
                return [
                    $unit['unit_id'] => [
                        'price_usd' => $unit['price_usd'] ?? null,
                        'price_purchase_usd' => $unit['price_purchase_usd'] ?? null,
                        'price' => $unit['price'],
                        'price_purchase' => $unit['price_purchase'],
                        'conversion_factor' => $unit['conversion_factor'],
                    ],
                ];
            });

            foreach ($productStocks as $stock) {
                $productStocks = ProductStock::where(['product_id' => $product->id])->first();

                $productStocks->update([
                    'product_id' => $product->id,
                    'quantity' => $stock->quantity,
                    'unit_stock' => $stock->unit_stock,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $reorder_level = null;

            foreach ($request->units as $unit) {
                if ($unit['unit_id'] == $request->unit_reorder_level) {
                    $reorder_level = $request->reorder_level * $unit['conversion_factor'];
                }
            }

            if (is_null($reorder_level)) {
                DB::rollBack();
                return redirect()
                    ->route('raw-material.index')
                    ->withErrors(['error' => 'الوحدة المستخدمة في حد الطلب غير متوفرة.']);
            }

            $product->update([
                'reorder_level' => $reorder_level,
            ]);

            $product->units()->attach($units);

            DB::commit();

            return redirect()
                ->route('raw-material.index')
                ->with(['success_updated' => 'Product updated successfully.']);
        } catch (\Exception $exception) {
            DB::rollBack();
            return redirect()->route('raw-material.index')->withErrors('error', $exception->getMessage())->withInput();
        }
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ($product->category_id != 1) {
            return back()->with('error', 'هذا المنتج ليس مادة خام.');
        }

        $saleInvoice_count = SaleInvoiceDetail::where('product_id', $product->id)->count();
        $saleInvoiceReturn_count = SaleReturnDetail::where('product_id', $product->id)->count();
        $purchaseInvoice_count = PurchaseInvoiceDetail::where('product_id', $product->id)->count();
        $purchaseInvoiceReturn_count = PurchaseReturnDetail::where('product_id', $product->id)->count();
        $preliminaryInvoice = PreliminaryInvoice::where('product_id', $product->id)->count();
        $preliminaryDetail = PreliminaryDetail::where('product_id', $product->id)->count();

        if ($saleInvoice_count >= 1 || $saleInvoiceReturn_count >= 1
            || $purchaseInvoice_count >= 1 || $purchaseInvoiceReturn_count >= 1
            || $preliminaryInvoice >= 1 || $preliminaryDetail >= 1) {
            return back()->with('error', 'يوجد فواتير لهذا المنتج و لايمكن حذفة!');
        } else {
            ProductUnits::where('product_id', $product->id)->delete();
            ProductStock::where('product_id', $product->id)->delete();
            StockDetail::where('product_id', $product->id)->delete();

            $product->delete();
            return back()->with('success_deleted', 'تم الحذف بنجاح ');
        }
    }

    public function toggleStatus(Product $product): JsonResponse
    {
        $product->update(['status' => !$product->status]);
        return response()->json(['success' => 'Product updated successfully']);
    }
}
