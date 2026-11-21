<?php

namespace App\Http\Controllers;

use DB;
use Auth;
use App\Models\Bank;
use App\Models\Unit;
use App\Models\Stock;
use App\Models\Tree4;
use App\Models\Product;
use App\Models\ProductCard;
use App\Models\Restriction;
use App\Models\SaleInvoice;
use App\Models\StockDetail;
use App\Models\ProductStock;
use App\Models\ProductUnits;
use App\Models\ProductRecipe;
use Illuminate\Http\Request;
use App\Models\ProductStocks;
use App\Models\PurchaseInvoice;
use App\Models\SaleInvoiceDetail;
use Illuminate\Routing\Controller;

class SarfKhamEntagController extends Controller
{
    public function index()
    {
    
        $sale_invoices = SaleInvoice::with('stock','purchaseInvoice')
        ->where('entag_ERF_id','!=',null)
        ->where('branch_id', session('branch_id'))
        ->orderBy('entag_ERF_id', 'ASC')->get();

        $array_sale_invoices=[];
        foreach ($sale_invoices as $key => $value) {
            if ($value->purchaseInvoice != null) {
        $data = SaleInvoice::with('stock','purchaseInvoice')
        ->where('entag_ERF_id','!=',null)
        ->where('branch_id', session('branch_id'))
        ->orderBy('entag_ERF_id', 'ASC')->get();                
                array_push($array_sale_invoices,$value);
            }
        }

        $sale_invoices = $array_sale_invoices;
        // dd();
  
        return view('sarf_kham/index', compact('sale_invoices'));
    }

    public function show($id)
    {
        $sale_invoice = SaleInvoice::with(['details.product', 'details.unit', 'stock', 'purchaseInvoice', 'customer'])
            ->where('branch_id', session('branch_id'))
            ->findOrFail($id);

        return view('sarf_kham/show', compact('sale_invoice'));
    }

    public function create()
    {
        $purchase_invoices = PurchaseInvoice::where('supplier_id',null)
        ->where('entag_status_purchase',0)
        ->orderBy('id','desc')->get();
     
        $results = [];
        $invoice_number=0;
        $invoice = SaleInvoice::where('entag_ERF_id','=',null)->latest()->first();
        if ($invoice != null) {
            $invoice_number = $invoice->invoice_number +1;
        } else {
            $invoice_number ++;
        }
     

        $get_last_invoice = SaleInvoice::where('entag_ERF_id','!=',null)->latest('invoice_number') ->first();
        $customers = Tree4::whereTree3_code(1205)->whereStatus(1)->get();
        $representatives = Tree4::where('tree3_code', '1206')->get();
        $stocks = Stock::statusActive()->get();
        $safes = Tree4::where('tree3_code', '1202')->get();
        $banks = Tree4::where('tree3_code', '1203')->get();
        
        // $products = Product::where('category_id',1)->with('stocks', 'units')
        // ->where('status', 1)->orderBy('created_at','desc')->get();
        //////////////////   get product has quantity   ////////////////////////
        $product_stocks = ProductStock::get();
        $product_ids=[];
        foreach ($product_stocks as  $value) {
            if ($value->quantity >= 1) {
                array_push($product_ids,$value->product_id);
            }
        }

      
      
        // category_id = 1 صرف خام
        // $products = Product::where('category_id',1)
        // ->whereIn('id',$product_ids)
        // ->with('stocks', 'units')->orderBy('id','desc')
        // ->where('status', 1)->get();
       
        //  $products_array=[];
        //  foreach ($products as  $product) {
        //     foreach ($product->stocks as  $value) {
        //         if($value->pivot->quantity >= 1){
        //             $product['available'] = $value->pivot->quantity;
        //             array_push($products_array, $product);
        //         }
        //     }
        //  }
        //  $products = $products_array;
        // //////////////////   get product has quantity   ////////////////////////  
        
        // //////////////////   get product has quantity   ////////////////////////
        // $product_stocks = ProductStock::get();
        // $product_ids=[];
        // foreach ($product_stocks as  $value) {
        //     if (!in_array($value->product_id,$product_ids)) {
        //         array_push($product_ids,$value->product_id);
        //     }
        // }
    
        // category_id = 2  خام
        $products = Product::where('category_id',1)
        ->whereIn('id',$product_ids)
        ->with('stocks', 'units')->orderBy('id','desc')
        ->where('status', 1)->get();

         $products_array=[];
         foreach ($products as  $product) {
            // foreach ($product->stocks as  $value) {
            /// مبيعات - مشتريات
            $total_sader_from_product = StockDetail::where('product_id',$product->id)->sum('sader');
            $total_wared_to_product = StockDetail::where('product_id', $product->id)->sum('wared');
            $total = $total_wared_to_product - $total_sader_from_product;

                if($total >= 1){
                    $product['available'] = $total;
                    array_push($products_array, $product);
                }
         }
        //////////////////   get product has quantity   ////////////////////////  

         $products = $products_array;
         
        foreach ($banks as $bank) {
            $bank_no = Bank::where('name', $bank->tree4_name)->first();
            $bank->no_bank = $bank_no->no_bank;
        }

        return view('sarf_kham/create', compact('customers', 'representatives','purchase_invoices', 'invoice_number', 'stocks', 'safes', 'banks', 'products'));
    }

    public function store(Request $request)
    {
      
        // إذا لم يتم العثور على المنتج
        if ($request->entag_ERF_id == null) {
            return back()->with('error', 'الطلبية مطلوب');
        }
     
        
        // try {
            DB::beginTransaction();
            $invoice_status = $request->deferend_amount != '0.00' ? 0 : 1;
            $sale_invoice = SaleInvoice::create(
                attributes: [
                    'sale_invoice_type' => 4, // فاتورة صرف خام 
                    'entag_ERF_id' => $request->entag_ERF_id,
                    'customer_id' => $request->get('customer_id'),
                    'representative_id' => $request->get('representative_id'),
                    'invoice_number' => $request->get('invoice_number'),
                    'stock_id' => $request->get('stock_id'),
                    'invoice_date' => $request->get('invoice_date'),
                    'sub_total_amount' => $request->sub_total,
                    'discount_amount' => $request->get('discount'),
                    'tax_amount' => 0,
                    'tax_status' => $request->get('tax_status') ? 1 : 0,
                    'total_amount' =>$request->total,
                    'status' => 1,
                    'cash_name' => $request->get('cash_name'),
                    'bank_name' => $request->get('bank_name'),
                    'cash_amount_total' => $request->get('cash_amount_total'),
                    'bank_amount_total' => $request->get('bank_amount_total'),
                    'deferend_amount' => $request->get('deferend_amount'),
                    'process_no' => $request->get('process_no'),
                    'invoice_status' => $invoice_status,
                    'branch_id' => session('branch_id'),
                    'user_id' => Auth::id(),
                ],
            );
            foreach ($request->product_id as $index => $product_id) {
             
                $sale_invoice->details()->create(
                    attributes: [
                        'product_id' => $product_id,
                        'qty' => $request->qty[$index],
                        'bounce' => 0,
                        // 'expire_date' => $request->expire_date[$index],
                        'price' => $request->price[$index],
                        'unit_id' => $request->unit_id[$index],
                        'row_sub_total' => $request->qty[$index] * $request->price[$index],
                    ],
                );
                
                $product = Product::whereId($product_id)->first();
                $product_unit = $product->units()->where('unit_id', $request->unit_id[$index])->first();

                $total_sader_from_product = StockDetail::where('product_id',$product_id)->sum('sader');
                $total_wared_to_product = StockDetail::where('product_id', $product_id)->sum('wared');
                $total = $total_wared_to_product - $total_sader_from_product;        
                
                //$qty = ($request->qty[$index] + $request->bounce[$index]) * $product_unit->pivot->conversion_factor;
                $qty = $request->qty[$index];
                if ($qty > $total) {
                    DB::rollback();
                    return redirect()->route('sarf-kham-create')
                    ->with('error', 'الكمية  الطلوبة أكبر من الكمية الموجودة في المخزن.');

                }
                $productStock = $product->stocks()->where('stock_id', $request->stock_id)->first();

                StockDetail::create([
                    'product_id' => $product_id,
                    'unit_id' => $request->unit_id[$index],
                    'stock_id' => $request->stock_id,
                    'sader' => $qty,
                    'user_id' => Auth::id(),
                    'type' => 11, // sarfkham
                    'sale_invoice_id' => $sale_invoice->id,
                ]);

                if ($productStock) {
                    $productCard =
                        ProductCard::where('product_id', $product->id) // تأكد من استخدام product_id بدلاً من prodcut_id
                            ->latest()
                            ->first() ?? null;

                    $blance = $productCard->balance ?? 0;
                    $newQuantity = $productStock->pivot->quantity + $qty;
                    // $product->stocks()->syncWithoutDetaching([
                    //     $request->stock_id => ['quantity' => $newQuantity],
                    // ]);
                    $productCard = new ProductCard(); // تأكد من موديل ProductCard
                    $productCard->document_number = $sale_invoice->invoice_number;
                    $productCard->product_id = $product->id;
                    $productCard->note = 'فاتورة صرف خام'; // وصف الحركة
                    $productCard->quantity_in = 0; // الكمية الواردة
                    $productCard->quantity_out = $qty; // لا يوجد صرف في هذه الحركة
                    $productCard->balance = $blance - $qty; // الرصيد بعد الحركة
                    $productCard->type = 11; // نوع الحركة (قاتورة صرف خام)
                    // $productCard->save();
                }
            }

            //////////// يجب تحديث سعر الشراء للمنتج ///////////

            
            DB::commit();

            return redirect()->route('sarf-kham-print', $sale_invoice);
        // } catch (\Exception $exception) {
        //     DB::rollback();
        //     return redirect()
        //         ->route('sarf-kham-invoice')
        //         ->withErrors(['error' => $exception->getMessage()])
        //         ->withInput();
        // }
    }    


    public function recipeLines(PurchaseInvoice $purchase_invoice)
    {
        $purchase_invoice->load('details.product');

        $needs = [];
        $missing_recipes = [];

        foreach ($purchase_invoice->details as $detail) {
            $recipe = ProductRecipe::with(['items.rawProduct', 'items.unit'])
                ->where('product_id', $detail->product_id)->first();

            if (!$recipe) {
                $missing_recipes[] = $detail->product->name ?? $detail->product_id;
                continue;
            }

            $finalUnit = ProductUnits::where([
                'product_id' => $detail->product_id,
                'unit_id' => $detail->unit_id,
            ])->first();

            $finalFactor = (float) ($finalUnit->conversion_factor ?? 1);
            if ($finalFactor <= 0) {
                $finalFactor = 1;
            }

            $orderQtyBase = (float) $detail->qty * $finalFactor;

            foreach ($recipe->items as $item) {
                $rawUnit = ProductUnits::where([
                    'product_id' => $item->raw_product_id,
                    'unit_id' => $item->unit_id,
                ])->first();

                $key = $item->raw_product_id . '_' . $item->unit_id;

                if (!isset($needs[$key])) {
                    $needs[$key] = [
                        'product_id' => $item->raw_product_id,
                        'product_name' => $item->rawProduct->name ?? '-',
                        'unit_id' => $item->unit_id,
                        'unit_name' => $item->unit->name ?? '-',
                        'qty' => 0,
                        'price' => $item->price_override !== null
                            ? (float) $item->price_override
                            : (float) ($rawUnit->price ?? 0),
                        'available' => 0,
                        'units' => [],
                    ];
                }

                $needs[$key]['qty'] += (float) $item->qty * $orderQtyBase;
            }
        }

        $rows = array_values($needs);
        $productIds = array_unique(array_column($rows, 'product_id'));

        $availableByProduct = [];
        foreach ($productIds as $productId) {
            $totalWared = (float) StockDetail::where('product_id', $productId)->sum('wared');
            $totalSader = (float) StockDetail::where('product_id', $productId)->sum('sader');
            $availableByProduct[$productId] = $totalWared - $totalSader;
        }

        $productUnits = ProductUnits::whereIn('product_id', $productIds)->get();
        $unitNames = Unit::whereIn('id', $productUnits->pluck('unit_id')->unique())->pluck('name', 'id');

        $unitsByProduct = [];
        foreach ($productUnits as $productUnit) {
            $unitsByProduct[$productUnit->product_id][] = [
                'id' => $productUnit->unit_id,
                'name' => $unitNames[$productUnit->unit_id] ?? '',
                'price' => (float) $productUnit->price,
            ];
        }

        foreach ($rows as $index => $row) {
            $rows[$index]['available'] = $availableByProduct[$row['product_id']] ?? 0;
            $rows[$index]['units'] = $unitsByProduct[$row['product_id']] ?? [];
        }

        return response()->json([
            'success' => true,
            'rows' => $rows,
            'missing_recipes' => $missing_recipes,
        ]);
    }

    public function edit($id)
    {
        $purchase_invoices = PurchaseInvoice::where('supplier_id',null)
        ->where('entag_status_purchase',0)
        ->orderBy('id','desc')->get();

        $sale_invoice = SaleInvoice::with(['details'=>function($q){
            return $q->with('unit');
        }])->findOrFail($id);

        $customers = Tree4::whereTree3_code(1205)->whereStatus(1)->get();
        $stocks = Stock::statusActive()->get();
        $representatives = Tree4::where('tree3_code', '1206')->get();
        $safes = Tree4::where('tree3_code', '1202')->get();
        $banks = Tree4::where('tree3_code', '1203')->get();
        $products = Product::where('category_id',1)->with('stocks', 'units')->inRandomOrder()->take(7)->get();
        $units = Unit::where('status',1)->get();
   
        foreach ($banks as $bank) {
            $bank_no = Bank::where('name', $bank->tree4_name)->first();
            $bank->no_bank = $bank_no->no_bank;
        }

        return view('sarf_kham/edit', compact('sale_invoice', 'purchase_invoices','customers','units', 
        'representatives', 'stocks', 'safes', 'banks', 'products'));
    }

    public function update(Request $request)
    {
    
        // try {
        
        // $sale_invoice = SaleInvoice::where([
        //     'invoice_number'=>$request->invoice_number,
        //     'entag_ERF_id' =>$request->entag_ERF_id])->first();
        $sale_invoice = SaleInvoice::where([
            'invoice_number'=>$request->invoice_number])->first();            
            DB::beginTransaction();

            $invoice_status = $request->deferend_amount != '0.00' ? 0 : 1;
            
            $sale = $sale_invoice->details;

            ////////////////  Update ProductStocks //////////////////
            $StockDetail=StockDetail::where('sale_invoice_id',$sale_invoice->id)->get();
            foreach ($StockDetail as $value) {
                $ProductStocks=ProductStocks::where([
                    'product_id'=>$value->product_id,
                    'stock_id'=>$value->stock_id
                ])->first();
                $new_qty = $ProductStocks->quantity - $value->sader;
                $ProductStocks->update(['quantity'=>$new_qty]);
            }
            ////////////////  Update ProductStocks //////////////////
 
            /////////////  delete StockDetail  /////////////////
            StockDetail::where('sale_invoice_id',
            $sale_invoice->id)->delete();

            /////////////// Delete Product Card for this invoice ////////////////
            ProductCard::where('document_number',$sale_invoice->invoice_number)->delete();
            
            /////////// delete all details / //////////////
            SaleInvoiceDetail::where('sale_invoice_id',$sale_invoice->id)->delete();

            ///////////  delete Restriction for this supplier ///////////////
            Restriction::where('sale_invoice_id',$sale_invoice->id)
            ->whereIn('tree4_id',[$sale_invoice->supplier_id,3])->delete();

            $entag_ERF_id = $sale_invoice->entag_ERF_id;

            /////// delete main purchase_invoice_return /////////
            SaleInvoice::where(['invoice_number'=>$request->invoice_number])->delete();  

            StockDetail::where('sale_invoice_id', $sale_invoice->id)->delete();

            $final_total=0;
            foreach ($request->product_id as $index => $product_id) {
                $final_total += $request->price[$index] * $request->qty[$index];
            }
            $sale_invoice = SaleInvoice::create(
                attributes: [
                    'sale_invoice_type' => 4, // فاتورة صرف خام 
                    'entag_ERF_id' => $request->entag_ERF_id,
                    'customer_id' => $request->get('customer_id'),
                    'representative_id' => $request->get('representative_id'),
                    'invoice_number' => $request->get('invoice_number'),
                    'stock_id' => $request->get('stock_id'),
                    'invoice_date' => $request->get('invoice_date'),
                    'sub_total_amount' => $request->sub_total,
                    'discount_amount' => $request->get('discount'),
                    'tax_amount' => 0,
                    'tax_status' => $request->get('tax_status') ? 1 : 0,
                    'total_amount' =>$final_total,
                    'status' => 1,
                    'cash_name' => $request->get('cash_name'),
                    'bank_name' => $request->get('bank_name'),
                    'cash_amount_total' => $request->get('cash_amount_total'),
                    'bank_amount_total' => $request->get('bank_amount_total'),
                    'deferend_amount' => $request->get('deferend_amount'),
                    'process_no' => $request->get('process_no'),
                    'invoice_status' => $invoice_status,
                    'branch_id' => session('branch_id'),
                    'user_id' => Auth::id(),
                ],
            );

            foreach ($request->product_id as $index => $product_id) {
             
                $sale_invoice->details()->create(
                    attributes: [
                        'product_id' => $product_id,
                        'qty' => $request->qty[$index],
                        'bounce' => 0,
                        // 'expire_date' => $request->expire_date[$index],
                        'price' =>   $request->price[$index],
                        'unit_id' => $request->unit_id[$index],
                        'row_sub_total' =>  $request->qty[$index] * $request->price[$index],
                    ],
                );
             
                $product = Product::whereId($product_id)->first();
                $product_unit = $product->units()->where('unit_id', $request->unit_id[$index])->first();
                
                // $qty = ($request->qty[$index] + $request->bounce[$index]) * $product_unit->pivot->conversion_factor;
                $qty = $request->qty[$index];
                if ($qty < 0) {
                    return back()->withErrors(['error' => 'الكمية المدفوعة أكبر من الكمية الموجودة في المخزن.']);
                }
                $productStock = $product->stocks()->where('stock_id', $request->stock_id)->first();

                StockDetail::create([
                    'product_id' => $product_id,
                    'unit_id' => $request->unit_id[$index],
                    'stock_id' => $request->stock_id,
                    'sader' => $qty,
                    'user_id' => Auth::id(),
                    'type' => 11, // sarfkham
                    'sale_invoice_id' => $sale_invoice->id,
                ]);

                if ($productStock) {
                    $productCard =
                        ProductCard::where('product_id', $product->id) // تأكد من استخدام product_id بدلاً من prodcut_id
                            ->latest()
                            ->first() ?? null;

                    $blance = $productCard->balance ?? 0;
                    $newQuantity = $productStock->pivot->quantity - $qty;
                    // $product->stocks()->syncWithoutDetaching([
                    //     $request->stock_id => ['quantity' => $newQuantity],
                    // ]);
                    $productCard = new ProductCard(); // تأكد من موديل ProductCard
                    $productCard->document_number = $sale_invoice->invoice_number;
                    $productCard->product_id = $product->id;
                    $productCard->note = 'فاتورة صرف خام'; // وصف الحركة
                    $productCard->quantity_in = 0; // الكمية الواردة
                    $productCard->quantity_out = $qty; // لا يوجد صرف في هذه الحركة
                    $productCard->balance = $blance - $qty; // الرصيد بعد الحركة
                    $productCard->type = 2; // نوع الحركة (قاتورة صرف خام)
                    // $productCard->save();
                }
            }
            

            // $last_constant_number = Restriction::max('constant_number');
            // $constant_number = $last_constant_number ? $last_constant_number + 1 : 1;
            // if (($request->cash_amount_total != '' || $request->bank_amount_total != '') && $request->customer_id == null) {
            //     if ($request->cash_amount_total != '') {
            //         $tree4 = Tree4::find($request->cash_name);

            //         $this->restriction(3, 420100001, 0, $request->cash_amount_total, $constant_number, $sale_invoice, 'فاتورة صرف خام تم الدفع عن طريق الكاش');
            //         $this->restriction($tree4->id, $tree4->tree4_code, $request->cash_amount_total, 0, $constant_number, $sale_invoice, 'فاتورة صرف خام تم الدفع عن طريق الكاش');
            //     }

            //     if ($request->bank_amount_total != '') {
            //         $tree4 = Tree4::find($request->bank_name);

            //         $this->restriction(3, 420100001, 0, $request->bank_amount_total, $constant_number, $sale_invoice, 'فاتورة صرف خام تم الدفع عن طريق البنك');
            //         $this->restriction($tree4->id, $tree4->tree4_code, $request->bank_amount_total, 0, $constant_number, $sale_invoice, 'فاتورة صرف خام تم الدفع عن طريق البنك');
            //     }
            // } elseif (($request->cash_amount_total != '' || $request->bank_amount_total != '') && $request->customer_id != '') {
            //     $tree4_customer = Tree4::find($request->customer_id);
            //     $this->restriction($tree4_customer->id, $tree4_customer->tree4_code, $request->total, 0, $constant_number, $sale_invoice, 'فاتورة صرف خام عن طريق عميل');
            //     $this->restriction(3, 420100001, 0, $request->total, $constant_number, $sale_invoice, 'فاتورة صرف خام عن طريق عميل');

            //     if ($request->cash_amount_total != '') {
            //         $tree4 = Tree4::find($request->cash_name);

            //         $this->restriction($tree4->id, $tree4->tree4_code, $request->cash_amount_total, 0, $constant_number, $sale_invoice, 'فاتورة صرف خام تم الدفع بالكاش عن طريق عميل');
            //         $this->restriction($tree4_customer->id, $tree4_customer->tree4_code, 0, $request->cash_amount_total, $constant_number, $sale_invoice, 'فاتورة صرف خام تم الدفع بالكاش عن طريق عميل');
            //     }
            //     if ($request->bank_amount_total != '') {
            //         $tree4 = Tree4::find($request->bank_name);

            //         $this->restriction($tree4->id, $tree4->tree4_code, $request->bank_amount_total, 0, $constant_number, $sale_invoice, 'فاتورة صرف خام تم الدفع بالبنك عن طريق عميل');
            //         $this->restriction($tree4_customer->id, $tree4_customer->tree4_code, 0, $request->bank_amount_total, $constant_number, $sale_invoice, 'فاتورة صرف خام تم الدفع بالبنك عن طريق عميل');
            //     }
            // }

            // if (($request->cash_amount_total == '' || $request->bank_amount_total == '') && $request->deferend_amount != 0.0) {
            //     $tree4_customer = Tree4::find($request->customer_id);

            //     $this->restriction($tree4_customer->id, $tree4_customer->tree4_code, $request->total, 0, $constant_number, $sale_invoice, 'فاتورة صرف خام عن طريق الاجل ');
            //     $this->restriction(3, 420100001, 0, $request->total, $constant_number, $sale_invoice, 'فاتورة صرف خام عن طريق الاجل ');
            // }

            DB::commit();

            if ($request->invoice_save_type == null) {
                # حفظ و طباعة مباشر
                return view('sarf_kham/print_invoices/print', compact('sale_invoice'));
            } else {
                #   حفظ و معاينه
                return view('sarf_kham/print_invoices/print_from_index',  compact('sale_invoice'));
            }                 

            // return redirect()->route('sale_invoice.index')->with('success_updated', 'تم تحديث البيانات بنجاج');
        // } catch (\Exception $exception) {
        //     DB::rollback();
        //     return back()
        //         ->withErrors(['error' => $exception->getMessage()])
        //         ->withInput();
        // }
    }    

    public function destroy($id)
    {
        $sale_invoice = SaleInvoice::with(['details'=>function($q){
            return $q->with('unit');
        }])->findOrFail($id);   
    
        // try {
            DB::beginTransaction();
            // foreach ($sale_invoice->details as $item) {
            //     $product = Product::with('stocks', 'units')->find($item->product_id);
            //     $producStock = $product->stocks()->where('stock_id', $sale_invoice->stock_id)->first();
            //     $conversion_factor = $product->units()->firstWhere('unit_id', $item->unit_id)->pivot->conversion_factor;
            //     $qty = ($item->qty + $item->bounce) * $conversion_factor;
            //     $newQuantity = $producStock->pivot->quantity + $qty;
            //     $lastProductCard = ProductCard::where('product_id', $product->id)->latest()->first();
            //     $blance = $lastProductCard->balance ?? 0;
            //     $productCard = new ProductCard(); // تأكد من موديل ProductCard
            //     $productCard->document_number = $sale_invoice->invoice_number;
            //     $productCard->product_id = $product->id;
            //     $productCard->note = 'حذف فاتورة صرف خام'; // وصف الحركة
            //     $productCard->quantity_in = $qty; // الكمية الواردة
            //     $productCard->quantity_out = 0; // لا يوجد صرف في هذه الحركة
            //     $productCard->balance = $blance + $qty; // الرصيد بعد الحركة
            //     $productCard->type = 2; // نوع الحركة (قاتورة صرف خام)
            //     $productCard->save();
            //     $product->stocks()->syncWithoutDetaching([
            //         $sale_invoice->stock_id => ['quantity' => $newQuantity],
            //     ]);
            // }
            SaleInvoiceDetail::where('sale_invoice_id', $sale_invoice->id)->delete();
            StockDetail::where(['type' =>11,'sale_invoice_id' => $sale_invoice->id])->delete();            
            $sale_invoice->delete();
            DB::commit();
            return back()->with('success_deleted', 'تم الحذف بنجاح ');
        // } catch (\Exception $exception) {
        //     DB::rollback();
        //     return back()->with('error', 'حدث خطا ما يرحى المحاولة مرةاخرى');
        // }
    }  
    
    public function print($id)
    {
        $sale_invoice = SaleInvoice::find($id);
        return view('sarf_kham/print', compact('sale_invoice'));
    } 



    public function searchByStockId(Request $request)
    {
   
        //////////////////   get product has quantity   ////////////////////////
        $product_stocks = ProductStock::get();
        $product_ids=[];
        foreach ($product_stocks as  $value) {
            if ($value->quantity >= 1) {
                array_push($product_ids,$value->product_id);
            }
        }

      
      
        // category_id = 1 صرف خام
        // $products = Product::where('category_id',1)
        // ->whereIn('id',$product_ids)
        // ->with('stocks', 'units')->orderBy('id','desc')
        // ->where('status', 1)->get();
       
        //  $products_array=[];
        //  foreach ($products as  $product) {
        //     foreach ($product->stocks as  $value) {
        //         if($value->pivot->quantity >= 1){
        //             $product['available'] = $value->pivot->quantity;
        //             array_push($products_array, $product);
        //         }
        //     }
        //  }
        //  $products = $products_array;
        // //////////////////   get product has quantity   ////////////////////////  
        
        // //////////////////   get product has quantity   ////////////////////////
        // $product_stocks = ProductStock::get();
        // $product_ids=[];
        // foreach ($product_stocks as  $value) {
        //     if (!in_array($value->product_id,$product_ids)) {
        //         array_push($product_ids,$value->product_id);
        //     }
        // }
    
        // category_id = 2  خام
        $products = Product::where('category_id',1)
        ->whereIn('id',$product_ids)
        ->with('stocks', 'units')->orderBy('id','desc')
        ->where('status', 1)->get();

         $products_array=[];
         foreach ($products as  $product) {
            // foreach ($product->stocks as  $value) {
            /// مبيعات - مشتريات
            $total_sader_from_product = StockDetail::where('stock_id',$request->stock_id)
            ->where('product_id',$product->id)->sum('sader');
            $total_wared_to_product = StockDetail::where('stock_id',$request->stock_id)
            ->where('product_id', $product->id)->sum('wared');
            $total = $total_wared_to_product - $total_sader_from_product;

                if($total >= 1){
                    $product['available'] = $total;
                    array_push($products_array, $product);
                }
         }
        //////////////////   get product has quantity   ////////////////////////  

         $products = $products_array;

         $stock_id = $request->stock_id;

        return response()->json([
            'success' => false,
            'products' => $products,
            'stock_id' => $stock_id,
        ]);         
    }       

}
