<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Unit;
use App\Models\Stock;
use App\Models\Product;
use App\Models\Category;
use App\Models\Currency;
use App\Models\ProductType;

use Illuminate\View\View;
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
use App\Http\Controllers\Controller;
use App\Models\PurchaseReturnDetail;
use Illuminate\Support\Facades\Auth;
use App\Models\PurchaseInvoiceDetail;
use App\Models\PurchaseInvoiceReturn;
use Illuminate\Http\RedirectResponse;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        //////////////////   get product has quantity   ////////////////////////
        $product_stocks = ProductStock::get();
        $product_ids=[];
        foreach ($product_stocks as  $value) {
            if (!in_array($value->product_id,$product_ids)) {
                array_push($product_ids,$value->product_id);
            }
        }

        $products = Product::whereIn('id',$product_ids)
            ->where('category_id', '=',2)
            ->when($request->filled('product_type_id'), function ($query) use ($request) {
                $query->where('product_type_id', $request->product_type_id);
            })
            ->with('category','productType','stockDetails')
            ->orderBy('id', 'DESC')
            ->get();
    

         $products_array=[];
         foreach ($products as  $product) {
            // foreach ($product->stocks as  $value) {
            /// مبيعات + مشتريات
            $total_sader_from_product = StockDetail::where('product_id',$product->id)->sum('sader');
            $total_wared_to_product = StockDetail::where('product_id', $product->id)->sum('wared');
            $total = $total_wared_to_product - $total_sader_from_product;
            $product['available'] = $total;

         
         }
        //////////////////   get product has quantity   ////////////////////////

        $productTypes = ProductType::statusActive()->where('category_id', 2)->orderBy('name')->get();

        return view('product.index', compact('products', 'productTypes'));
    }

    public function create(): View
    {
        $categories = Category::statusActive()->where('id',  '=' ,2)->get();
        $stocks = Stock::get();
        $units = Unit::statusActive()->get();
        $productTypes = ProductType::statusActive()->orderBy('name')->get();
        $usdCurrencyId = Currency::where('code', 'USD')->value('id');
        return view('product.create', compact('categories', 'stocks', 'units', 'productTypes', 'usdCurrencyId'));
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        try {
            DB::beginTransaction();

            $barcode = $request->get('barcode') ?? rand(1000000, 999999999);

            // إنشاء المنتج
            $product = Product::create([
                'barcode' => $barcode,
                'name' => $request->name,
                'name_en' => $request->name_en,
                'category_id' => $request->category_id,
                'product_type_id' => $request->product_type_id,
                'expire_date' => $request->expire_date,
                'unit_reorder_level' => $request->unit_reorder_level,
                'unit_qty' => $request->unit_opening_balance,
            ]);
            // تجميع بيانات الوحدات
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

            // تعريف المتغيرات مسبقًا لتجنب الأخطاء
            $reorder_level = null;

            foreach ($request->units as $unit) {
                if ($unit['unit_id'] == $request->unit_reorder_level) {
                    $reorder_level = $request->reorder_level * $unit['conversion_factor'];
                }
            }

            // التحقق من أن جميع القيم المطلوبة موجودة
            $missingFields = [];
            if (is_null($reorder_level)) {
                $missingFields[] = 'الوحدة المستخدمة في حد الطلب غير متوفرة.';
            }

            if (!empty($missingFields)) {
                DB::rollBack();
                return redirect()
                    ->route('product.index')
                    ->withErrors(['error' => implode(' ', $missingFields)]);
            }

            // تحديث بيانات المنتج
            $product->update([
                'reorder_level' => $reorder_level,
            ]);

            // ربط المنتج مع الوحدات
            $product->units()->attach($units);

            $stocks = Stock::get();

            // إدراج بيانات المخازن لكل المخازن المرتبطة بالمنتج
            foreach ($stocks as $stock) {
                $product->stocks()->attach($stock->id, [
                    'quantity' => 0,
                    'unit_stock' => $product->units()->first()->pivot->unit_id,
                ]);
            }

            DB::commit();

            return redirect()->route('product.index')->with('success_created', 'تمت إضافة المنتج بنجاح.');
        } catch (\Exception $exception) {
            DB::rollBack();
            return redirect()
                ->route('product.index')
                ->withErrors(['error' => $exception->getMessage()]);
        }
    }

    public function edit($id): View
    {
        $product = Product::with(['category', 'productType', 'units', 'stocks'])->findOrFail($id);
        $categories = Category::statusActive()->where('id',  '=' ,2)->get();
        $stocks = Stock::statusActive()->get();
        $units = Unit::statusActive()->get();
        $productTypes = ProductType::statusActive()->orderBy('name')->get();
        $reorder_level = $product->reorder_level;
        foreach ($product->units as $unit) {
            if ($unit->pivot->unit_id == $product->unit_reorder_level) {
                $reorder_level = $product->reorder_level / $unit->pivot->conversion_factor;
            }
        }

        $usdCurrencyId = Currency::where('code', 'USD')->value('id');
        return view('product.edit', compact('product', 'categories', 'stocks', 'units', 'productTypes', 'reorder_level', 'usdCurrencyId'));
    }

    public function update(Product $product, UpdateProductRequest $request): RedirectResponse
    {
        try {
            DB::beginTransaction();
            $productStocks = DB::table('product_stocks')
                ->where(['product_id' => $product->id])
                ->get();

            ProductUnits::where('product_id',$product->id)->delete();

            $barcode = $request->get('barcode') ?? 'bayan_item' . rand(1000000, 999999999);
            // إنشاء المنتج
            $product->update([
                'barcode' => $barcode,
                'name' => $request->name,
                'name_en' => $request->name_en,
                'category_id' => $request->category_id,
                'product_type_id' => $request->product_type_id,
                'expire_date' => $request->expire_date,
                'unit_purchase_price' => $request->unit_purchase_price,
                'unit_reorder_level' => $request->unit_reorder_level,
                'unit_qty' => $request->unit_opening_balance,
            ]);

            // تجميع بيانات الوحدات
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
                $productStocks =ProductStock::where(['product_id' => $product->id])->first();
                // DB::table('product_stocks')
                // ->where(['product_id' => $product->id])->first();
                
                $productStocks->update([
                    'product_id' => $product->id,
                    // 'stock_id' => $stock->stock_id,
                    'quantity' => $stock->quantity,
                    'unit_stock' => $stock->unit_stock,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // تعريف المتغيرات مسبقًا لتجنب الأخطاء
            $reorder_level = null;

            foreach ($request->units as $unit) {
               
                if ($unit['unit_id'] == $request->unit_reorder_level) {
                    $reorder_level = $request->reorder_level * $unit['conversion_factor'];
                }
            }

            // التحقق من أن جميع القيم المطلوبة موجودة
            $missingFields = [];
            if (is_null($reorder_level)) {
                $missingFields[] = 'الوحدة المستخدمة في حد الطلب غير متوفرة.';
            }

            if (!empty($missingFields)) {
                DB::rollBack();
                return redirect()
                    ->route('product.index')
                    ->withErrors(['error' => implode(' ', $missingFields)]);
            }

            // تحديث بيانات المنتج
            $product->update([
                'reorder_level' => $reorder_level,
            ]);

            // ربط المنتج مع الوحدات
            $product->units()->attach($units);

            DB::commit();

            return redirect()
                ->route('product.index')
                ->with(['success_updated' => 'Product updated successfully.']);
        } catch (\Exception $exception) {
            DB::rollBack();
            return redirect()->route('product.index')->withErrors('error', $exception->getMessage())->withInput();
        }
    }

    public function destroy(Product $product): RedirectResponse
    {
        $saleInvoice_count = SaleInvoiceDetail::where('product_id',$product->id)->count();
        $saleInvoiceReturn_count = SaleReturnDetail::where('product_id',$product->id)->count();
        $purchaseInvoice_count = PurchaseInvoiceDetail::where('product_id',$product->id)->count();
        $purchaseInvoiceReturn_count = PurchaseReturnDetail::where('product_id',$product->id)->count();
        $preliminaryInvoice =  PreliminaryInvoice::where('product_id',$product->id)->count();
        $preliminaryDetail =  PreliminaryDetail::where('product_id',$product->id)->count();
  
        if ($saleInvoice_count >=1 || $saleInvoiceReturn_count  >=1
        || $purchaseInvoice_count  >=1 || $purchaseInvoiceReturn_count >=1 
        || $preliminaryInvoice >= 1 || $preliminaryDetail >= 1) {
            return back()->with('error', 'يوجد فواتير لهذا المنتج و لايمكن حذفة!');
        }else{
            ProductUnits::where('product_id',$product->id)->delete();
            ProductStock::where('product_id',$product->id)->delete();
            StockDetail::where('product_id',$product->id)->delete();
         
            $product->delete();
            return back()->with('success_deleted', 'تم الحذف بنجاح ');
        }
    }

    public function toggleStatus(Product $product): JsonResponse
    {
        $product->update(['status' => !$product->status]);
        return response()->json(['success' => 'Product updated successfully']);
    }

    public function checkBarcode(Request $request): JsonResponse
    {
        $id = $request->input('id');
        $exists = Product::where('id', '!=', $id)->where('barcode', $request->barcode)->exists(); // تحقق من وجود الباركود في قاعدة البيانات
        return response()->json(['isUnique' => !$exists]);
    }

    public function checkName(Request $request): JsonResponse
    {
        $id = $request->input('id');
        $exists = Product::where(['name' => $request->name])
            ->where('id', '!=', $id)
            ->exists(); // تحقق من وجود الاسم في قاعدة البيانات
        return response()->json(['isUnique' => !$exists]); // إذا كانت النتيجة false تعني أن الاسم فريد
    }

    public function checkNameEn(Request $request): JsonResponse
    {
        $id = $request->input('id');
        $exists = Product::where(['name_en' => $request->name_en])
            ->where('id', '!=', $id)
            ->exists(); // تحقق من وجود الاسم في قاعدة البيانات
        return response()->json(['isUnique' => !$exists]); // إذا كانت النتيجة false تعني أن الاسم فريد
    }

    public function getProduct(Request $request): JsonResponse
    {
        $productName = $request->input('name'); // استخدام الاسم في الطلب

        // البحث عن المنتج مع الوحدات المرتبطة
        $product = Product::with(['units:id,name', 'stocks:id,name'])
            ->where(function ($query) use ($productName) {
                $query
                    ->where(column: 'name', operator: $productName) // البحث عن الاسم
                    ->orWhere(column: 'barcode', operator: $productName); // أو البحث عن الباركود
            })
            ->whereStatus(1)
            ->first(); // جلب أول منتج مطابق

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'لا يتوقر هذا المنتج',
            ]);
        }

        return response()->json([
            'success' => true,
            'product' => $product,
            'units' => $product->units,
            'has_recipe' => $product->recipe()->exists(),
            'quantity' => $product->convertQuantity($product->stocks()->where('stock_id', $request->stock_id)->sum('quantity')),
            'stocks' => Stock::statusActive()->get(),

            // 'stocks' => Stock::where('id', '!=', $product->stocks()->where('quantity', '!=', 0)->first()->id)
            //     ->statusActive()
            //     ->get(),
            'stock_from' => $product->stocks()->where('quantity', '>=', 0)->get(),
        ]);
    }

    public function getUnitPrice(Request $request): JsonResponse
    {
        $productId = $request->input('productId');
        $unitId = $request->input('unitId');

        $product = Product::with('units')->whereId($productId)->first();

        foreach ($product->units as $unit) {
            if ($unit->id == $unitId) {
                return response()->json([
                    'success' => true,
                    'price' => $unit->pivot->price,
                    'price_purchase' => $unit->pivot->price_purchase,
                    'firstPrice' => $product->units[0]->pivot->price,
                ]);
            }
        }
        return response()->json([
            'success' => false,
            'message' => 'الوحدة غير متوفرة',
        ]);
    }

    public function checkQty(Request $request): JsonResponse
    {
        $unit_id = $request->input('unit_id');
        $product_id = $request->input('product_id');
        $qty = $request->input('qty', 1);

        // التحقق من وجود المنتج
        $product = Product::with(relations: 'units')->find($product_id);

        if (!Auth::user()->can('بيع منتجات غير متوفرة')) {
            if (!$product) {
                return response()->json(
                    data: [
                        'success' => false,
                        'message' => 'المنتج غير موجود.',
                        'product' => $product,
                    ],
                );
            }

            $unit = $product->units->firstWhere('id', $unit_id);

            if ($unit) {
                $qty = $qty * $unit->pivot->conversion_factor;

                $product_qty = $product->stocks->firstWhere('id', $request->stock_id)->pivot->quantity;

                if ($qty > $product_qty) {
                    return response()->json(
                        data: [
                            'success' => false,
                            'message' => 'الكمية غير متوفرة.',
                            'product' => $product,
                        ],
                    );
                }

                if (!$product) {
                    return response()->json([
                        'success' => false,
                        'message' => 'هذا المنتج غير متوفر .',
                    ]);
                }
            }

            if (!empty($request->stock_id) && ($product->stocks->firstWhere('id', $request->stock_id)->pivot->quantity = 0)) {
                return response()->json([
                    'success' => false,
                    'message' => 'هذا المنتج اقل من المتوفر.',
                ]);
            }
        }

        // إذا كان تاريخ الصلاحية قد انتهى
        if ($product->expire_date && $product->expire_date < now()) {
            return response()->json([
                'success' => false,
                'message' => 'هذا المنتج منتهي الصلاحية .',
            ]);
        }

        return response()->json(
            data: [
                'success' => true,
                'qty' => $qty,
                'product' => $product,
            ],
        );
    }

    public function opening(): View
    {
        $products = Product::with('stocks', 'units')->orderBy('id','desc')->get();
        $stock_details = StockDetail::where('type', 7)
            ->whereYear('created_at', Carbon::now()->year)
            ->get();
        $stocks = Stock::statusActive()->get();
        foreach ($stock_details as $value) {
            $product = Product::with('units')->find($value->product_id);
            $conversion_factor = $product->units()->firstWhere('unit_id', $value->unit_id)->pivot->conversion_factor ?? 1;
            $qty = $value->wared / $conversion_factor;
            $value->qty = $qty;
        }
        return view('product.open', compact('products', 'stock_details', 'stocks'));
    }

    public function opening_store(Request $request): RedirectResponse
    {
        $request->validate([
            'product_id' => 'required|array',
            'product_id.*' => 'exists:products,id',
            'unit_id' => 'required|array',
            'unit_id.*' => 'exists:units,id',
            'stock_id' => 'required|array',
            'stock_id.*' => 'exists:stocks,id',
            'qty' => 'required|array',
            'qty.*' => 'numeric',
        ]);

        $product_ids = array_values($request->product_id);
        $unit_ids = array_values($request->unit_id);
        $qtys = array_values($request->qty);
        $stock_ids = array_values($request->stock_id);

        $count = count($product_ids);
        $entries = [];

        // جمع السطور المتكررة للمنتج والمخزن
        for ($i = 0; $i < $count; $i++) {
            $key = $product_ids[$i] . '_' . $stock_ids[$i] . '_' . $unit_ids[$i];

            if (!isset($entries[$key])) {
                $entries[$key] = [
                    'product_id' => $product_ids[$i],
                    'unit_id' => $unit_ids[$i],
                    'qty' => $qtys[$i],
                    'stock_id' => $stock_ids[$i],
                ];
            } else {
                $entries[$key]['qty'] += $qtys[$i];
            }
        }

        $stock_details = [];
        $card = [];

        foreach ($entries as $entry) {
            $product = Product::find($entry['product_id']);
            if (!$product) {
                continue;
            }

            // حذف الأرصدة الافتتاحية للمخزن المحدد فقط
            StockDetail::where([
                'type' => 7,
                'product_id' => $entry['product_id'],
                'stock_id' => $entry['stock_id'],
            ])->delete();

            $unitIds = $product->units()->pluck('unit_id')->toArray();

            $units = collect($product->units)->mapWithKeys(function ($unit) {
                return [
                    $unit->pivot['unit_id'] => [
                        'price' => $unit->pivot['price'],
                        'conversion_factor' => $unit->pivot['conversion_factor'],
                    ],
                ];
            });

            $unitId = $entry['unit_id'];
            $quantity = $entry['qty'];
            $stockId = $entry['stock_id'];

            if (!in_array($unitId, $unitIds)) {
                return redirect()
                    ->route('product.index')
                    ->withErrors(['error' => 'خطأ! بعض الوحدات غير موجودة للمنتج.']);
            }

            $conversion_factor = $units[$unitId]['conversion_factor'] ?? 1;
            $new_quantity = $quantity * $conversion_factor;

            // تحديث المنتج في المخزن (نضع الكمية مباشرة)
            $product->stocks()->syncWithoutDetaching([
                $stockId => [
                    'quantity' => $new_quantity,
                    'unit_stock' => $unitId,
                ],
            ]);

            // لا نجمع كل المخازن - فقط هذا المخزن
            $balance = $product->stocks()->sum('quantity');

            $card[] = [
                'product_id' => $product->id,
                'note' => 'أرصدة افتتاحية للمنتج',
                'quantity_in' => $new_quantity,
                'quantity_out' => 0,
                'balance' => $balance,
                'type' => 7,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $stock_details[] = [
                'product_id' => $product->id,
                'wared' => $new_quantity,
                'sader' => 0,
                'stock_id' => $stockId,
                'type' => 7,
                'unit_id' => $unitId,
                'user_id' => Auth::id(),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        StockDetail::insert($stock_details);
        ProductCard::insert($card);

        return redirect()->back()->with('success_created', 'تمت الإضافة بنجاح');
    }

    public function updateQty(Request $request)
    {
        foreach ($request->deleted_products as $product) {
            StockDetail::where(['type' => 7, 'product_id' => $product['id'], 'stock_id' => $product['stockId']])
                ->whereYear('created_at', Carbon::now()->year)
                ->delete();
            $productqty = Product::with('units', 'stocks')->firstWhere('id', $product['id']);
            $conversion_factor = $productqty->units()->firstWhere('unit_id', $product['unitId'])->pivot->conversion_factor;
            $qty = $product['qty'] * $conversion_factor;
            $productStock = $productqty->stocks->where('id', $product['stockId'])->first();
            $lastProductCard = ProductCard::where('product_id', $productqty->id)->latest()->first();
            $blance = $lastProductCard->balance ?? 0;
            $productCard = new ProductCard(); // تأكد من موديل ProductCard
            $productCard->product_id = $productqty->id;
            $productCard->note = 'حذف قيمة اولية للمنتج'; // وصف الحركة
            $productCard->quantity_in = 0; // الكمية الواردة
            $productCard->quantity_out = $qty; // لا يوجد صرف في هذه الحركة
            $productCard->balance = $blance - $qty; // الرصيد بعد الحركة
            $productCard->type = 7; // نوع الحركة (قاتورة مشتريات)
            $productCard->save();
            $newQuantity = $productStock->pivot->quantity - $qty;
            $productqty->stocks()->syncWithoutDetaching([
                $product['stockId'] => ['quantity' => $newQuantity],
            ]);
        }
        return response()->json(['success' => true, 'message' => 'تم تحديث الكمية بنجاح']);
    }
}
