<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Stock;
use App\Models\Product;
use Illuminate\View\View;
use App\Models\ProductCard;
use App\Models\StockDetail;
use Illuminate\Http\Request;
use App\Models\ProductStocks;
use App\Models\Transform_details;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use App\Http\Requests\Stock\StoreStockRequest;
use App\Http\Requests\Stock\UpdateStockRequest;
use App\Http\Requests\Transform\StoreTransformRequest;

class StockController extends Controller
{

    public function index(): View
    {
        $stocks = Stock::get();
        return view('stock.index', compact('stocks'));
    }

    public function indexTransform(): View
    {
      
        $transform_details = Transform_details::get();
  
        $productID=[]; 
        foreach ($transform_details as $value) {
            array_push($productID,$value->product_id);    
        }
        
        $products = Product::with(['stocks','stockDetails'=>function($q){
            return $q->where('type',6)->get();
        }])->whereIn('id',$productID)->get();

        
        foreach ($products as $item) {
            foreach ($item->stockDetails as $value) {
                $transform_detail = Transform_details::where('product_id',$value->product_id)->first();
            
                $product = Product::find($value->product_id);
                $stock_from = Stock::find($transform_detail->stock_id_from)->name;   
                $stock_to = Stock::find($transform_detail->stock_id_to)->name;   

                $value['stock_from'] = $stock_from;
                $value['stock_to'] = $stock_to;
        
            }
        }

        return view('stock.transform.index', compact('products'));
    }



    public function store(StoreStockRequest $request): RedirectResponse
    {
        $stock = Stock::create(attributes: ['name' => $request->name]);
        $products = Product::get();
        foreach ($products as $product) {
            $product->stocks()->attach($stock->id, [
                'quantity' => 0,
                'unit_stock' => $product->units()->first()->pivot->unit_id,
            ]);
        }
        return back()->with('success_created', 'تمت اضافة البيانات بنجاح');
    }

    public function show($id): View
    {
        $stock = Stock::with([
            'products' => fn($query) => $query->with(['units', 'category'])->orderBy('name'),
        ])->findOrFail($id);

        $totalProducts = $stock->products->count();
        $availableProducts = $stock->products->filter(fn($product) => $product->pivot->quantity > 0)->count();
        $unavailableProducts = $totalProducts - $availableProducts;

        return view('stock.show', compact(
            'stock',
            'totalProducts',
            'availableProducts',
            'unavailableProducts'
        ));
    }

    public function update(UpdateStockRequest $request, Stock $stock): RedirectResponse
    {
        $stock->update(['name' => $request->name]);
        return back()->with('success_updated', 'تم تحديث البيانات بنجاج');
    }

    public function destroy(Stock $stock): RedirectResponse
    {
        $stock->delete();
        return back()->with('success_deleted', 'تم الحذف بنجاح ');
    }

    public function toggleStatus(Stock $stock): JsonResponse
    {
        $stock->update(['status' => !$stock->status]);
        return response()->json(['status' => $stock->status]);
    }

    public function transform_create(): View
    {
        ///// category 2 منتج نهائي
        $products = Product::where('category_id',2)
        ->with('stocks', 'units')->orderBy('id','desc')->get();
        $stocks_from = Stock::statusActive()->get();
        $stocks_to = Stock::statusActive()
            ->where('id', '!=', $stocks_from->first()->id)->get();
           
        return view('stock.transform.create', compact('products', 'stocks_from', 'stocks_to'));
    }

    public function transform_store(StoreTransformRequest $request)
    {
        // try {
            DB::beginTransaction();
            $data = [];
            $cardFrom = [];
            $cardTo = [];

            $stock_from ="";
            $stock_to ="";

            
            foreach ($request->product_id as $index => $product_id) {
                $product = Product::with('stocks', 'units')->find($product_id);
                
                $conversion_factor = $product->units()->firstWhere('unit_id', $request->unit_id[$index])->pivot->conversion_factor;
                $qty = $request->qty[$index] * $conversion_factor;
                $stock_detail = StockDetail::create([
                    'product_id' => $product_id,
                    'unit_id' => $request->unit_id[$index],
                    'stock_id' => $request->stock_id_from,
                    'sader' => $qty,
                    'user_id' => Auth::id(),
                    'type' => 6,
                ]);

                StockDetail::create([
                    'product_id' => $product_id,
                    'unit_id' => $request->unit_id[$index],
                    'stock_id' => $request->stock_id_to,
                    'wared' => $qty,
                    'user_id' => Auth::id(),
                    'type' => 6,
                ]);

                // الحصول على المخازن المصدر والمخازن المستهدف من العلاقة
                $fromStock = $product->stocks()->where('stock_id', $request->stock_id_from)->first();
                $toStock = $product->stocks()->where('stock_id', $request->stock_id_to)->first();
                $newQuantityFrom = $fromStock->pivot->quantity - $qty;
                $product->stocks()->syncWithoutDetaching([
                    $request->stock_id_from => ['quantity' => $newQuantityFrom],
                ]);

                $newQuantityto = $toStock->pivot->quantity + $qty;
                $product->stocks()->syncWithoutDetaching([
                    $request->stock_id_to => ['quantity' => $newQuantityto],
                ]);

                
                $data[] = [
                    'product_id' => $product_id,
                    'quantity' => $qty,
                    'unit_id' => $request->unit_id[$index],
                    'stock_id_from' => $request->stock_id_from,
                    'stock_id_to' => $request->stock_id_to,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];


                $cardTo[] = [
                    'product_id' => $product->id,
                    'note' => 'التحويل بين المخازن', // وصف الحركة
                    'quantity_in' => $qty, // الكمية الواردة
                    'quantity_out' => 0, // لا يوجد صرف في هذه الحركة
                    'balance' => $newQuantityto, // الرصيد بعد الحركة
                    'type' => 6, // نوع الحركة
                ];

                $cardFrom[] = [
                    'product_id' => $product->id,
                    'note' => 'التحويل بين المخازن', // وصف الحركة
                    'quantity_in' => 0, // الكمية الواردة
                    'quantity_out' => $qty, // لا يوجد صرف في هذه الحركة
                    'balance' =>  $newQuantityFrom, // الرصيد بعد الحركة
                    'type' => 6, // نوع الحركة
                ];
            }

            // إدخال البيانات دفعة واحدة
            $transform_details = Transform_details::insert($data);
            ProductCard::insert($cardFrom);
            ProductCard::insert($cardTo);

            $transform_details = Transform_details::where($data[0])->get();
            $transform_data=[];
            foreach ($transform_details as $value) {

                $stock_from = Stock::find($request->stock_id_from)->name;   
                $stock_to = Stock::find($request->stock_id_to)->name;   


                $array=[
                    'id'=>  $value->id,
                    'name'=>  $product->name,
                    'stock_from'=>  $stock_from,
                    'stock_to'=>  $stock_to,
                    'quantity'=>  $value->quantity,
                    'created_at'=>  $value->created_at,
                ];      
                
                array_push($transform_data,$array);
            }

            DB::commit();

            if ($request->invoice_save_type == null) {
                # حفظ و طباعة مباشر
                 return view('stock/transform/transform_print',compact('transform_data','stock_from','stock_to'));
            } else {
               
                #   حفظ و معاينه
                return view('stock/transform/transform_print_form',compact('transform_data','stock_from','stock_to'));
            }      

            // return back()->with('success_created', 'Transformation successful');
        // } catch (\Exception $e) {
        //     DB::rollBack();
        //     return back()->withErrors($e->getMessage());
        // }
    }

    function printTransform($id)  {
        $product = Product::with(['stocks','stockDetails'=>function($q){
            return $q->where('type',6)->get();
        }])->find($id);

        $transform_data=[];
        foreach ($product->stockDetails as $value) {
            $transform_detail = Transform_details::where('product_id',$value->product_id)->first();
            $stock_from = Stock::find($transform_detail->stock_id_from)->name;   
            $stock_to = Stock::find($transform_detail->stock_id_to)->name;   

            $array=[
                'id'=>  $transform_detail->id,
                'name'=>  $product->name,
                'stock_from'=>  $stock_from,
                'stock_to'=>  $stock_to,
                'quantity'=>  $transform_detail->quantity,
                'created_at'=>  $transform_detail->created_at,
            ];
            array_push($transform_data,$array); 
        }

     
        return view('stock/transform/transform_print_form',compact('transform_data',
        'stock_from','stock_to','product'));
    }    


    function detailTransform( $id) {
        
        $product = Product::with(['stocks','stockDetails'=>function($q){
            return $q->where('type',6)->get();
        }])->find($id);

        $details=[];
            foreach ($product->stockDetails as $value) {
                $transform_detail = Transform_details::where('product_id',$value->product_id)->first();

                $user = User::find($value->user_id);
                $product = Product::find($value->product_id);
                $stock_from = Stock::find($transform_detail->stock_id_from)->name;   
                $stock_to = Stock::find($transform_detail->stock_id_to)->name;   

                $array=[
                    'id'=>  $transform_detail->id,
                    'stock_from'=>  $stock_from,
                    'stock_to'=>  $stock_to,
                    'quantity'=>  $transform_detail->quantity,
                    'created_at'=>  $transform_detail->created_at,
                    'user'=>  $user->name,
                ];
                array_push($details,$array);    
            }

    
        return view('stock.transform.detail', compact('product','details'));
    }  
    


    function deleteMainTransform(Request $request) {
        
        $product = Product::with('stocks', 'units')->find($request->id);
        $transform_detail = Transform_details::where('product_id',$product->id)->first();
        // DB::beginTransaction();

        // الحصول على المخازن المصدر والمخازن المستهدف من العلاقة
        $fromStock = $product->stocks()->where('stock_id', $transform_detail->stock_id_from)->first();
        $toStock = $product->stocks()->where('stock_id', $transform_detail->stock_id_to)->first();
        $newQuantityFrom = $fromStock->pivot->quantity - $transform_detail->quantity;
        $product->stocks()->syncWithoutDetaching([
            $fromStock->id => ['quantity' => $newQuantityFrom],
        ]);

        $newQuantityto = $toStock->pivot->quantity - $transform_detail->quantity;
        $product->stocks()->syncWithoutDetaching([
            $toStock->id => ['quantity' => $newQuantityto],
        ]);     
   
        $stock_detail = StockDetail::where([
            'product_id' => $transform_detail->product_id,
            'type' => 6,
        ])->delete(); 
      
        Transform_details::where('product_id',$product->id)->delete();

        // DB::commit();

        return back()->with('success_deleted', 'تم الحذف بنجاح');
    }

    function deleteSubTransform(Request $request) {
    
        $transform_detail = Transform_details::find($request->id);
          
        $product = Product::with('stocks', 'units')->find($transform_detail->product_id);
        DB::beginTransaction();

        // الحصول على المخازن المصدر والمخازن المستهدف من العلاقة
        $fromStock = $product->stocks()->where('stock_id', $transform_detail->stock_id_from)->first();
        $toStock = $product->stocks()->where('stock_id', $transform_detail->stock_id_to)->first();
        $newQuantityFrom = $fromStock->pivot->quantity - $transform_detail->quantity;
        $product->stocks()->syncWithoutDetaching([
            $fromStock->id => ['quantity' => $newQuantityFrom],
        ]);

        $newQuantityto = $toStock->pivot->quantity - $transform_detail->quantity;
        $product->stocks()->syncWithoutDetaching([
            $toStock->id => ['quantity' => $newQuantityto],
        ]);     
   
        $stock_detail = StockDetail::where([
            'product_id' => $transform_detail->product_id,
            'stock_id' => $transform_detail->stock_id_to,
            'type' => 6,
        ])->delete(); 
      
        // $transform_detail->delete();

        DB::commit();

        return back()->with('success_deleted', 'تم الحذف بنجاح');
    }    
    


    public function transform_index(): View
    {
        return view('stock.transform.index');
    }

    public function transform_show(Request $request)
    {
        $start = $request->start;
        $end = $request->end;
        $transforms = Transform_details::with('product.units', 'stockFrom', 'stockTo', 'unit')->whereDate('created_at', '>=', $request->start)->whereDate('created_at', '<=', $request->end)->get();
        return view('stock.transform.show', compact('transforms', 'start', 'end'));
    }

    public function select2(Request $request)
    {
        $stocks = Stock::whereNot('id', $request->stockId)->get();
        $stocks_from = Stock::with('products')->findOrFail($request->stockId)->products()->get();
        foreach ($stocks_from as $product) {
            $product->qty = $product->convertQuantity($product->pivot->quantity);
        }
        return response()->json([
            'stocks' => $stocks,
            'products' => $stocks_from,
            'success' => true,
        ]);
    }
}