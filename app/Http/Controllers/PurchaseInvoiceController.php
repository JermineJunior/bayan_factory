<?php

namespace App\Http\Controllers;

use App\Models\Bank;
use App\Models\Currency;
use App\Models\ExchangeRate;
use App\Models\Stock;
use App\Models\Tree4;
use Carbon\Carbon;
use App\Models\Product;
use Illuminate\View\View;
use App\Models\ProductCard;
use App\Models\Restriction;
use App\Models\StockDetail;
use Illuminate\Http\Request;
use App\Models\Representative;
use App\Models\ProductUnits;
use App\Models\ProductRecipe;
use App\Models\PurchaseInvoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use App\Http\Requests\Purchase\StorePurchaseRequest;
use App\Http\Requests\Purchase\UpdatePurchaseRequest;

class PurchaseInvoiceController extends Controller
{
    public function index(): View
    {
        $purchase_invoices = PurchaseInvoice::with(['supplier', 'currency'])->
        where('supplier_id','!=',null)
        ->where('branch_id', session('branch_id'))->orderByDesc('id')->get();
        return view('purchase.index', compact('purchase_invoices'));
    }

    public function create(): View
    {
        $invoice_number=0;
        $invoice_number = PurchaseInvoice::max('invoice_number') +1;
	
		
  //       if ($invoice != null) {
		// 	$invoice = PurchaseInvoice::where('invoice_number',$invoice->invoice_number)->first();
		// 	dd($invoice->invoice_number);
  //           $invoice_number = $invoice->invoice_number +1;
  //       } else {
  //           $invoice_number ++;
  //       }

		
        
        $suppliers = Tree4::whereTree3_code(2301)->whereStatus(1)->get();
        $representatives = Representative::statusActive()->get();
        $stocks = Stock::statusActive()->get();
        $safes = Tree4::where('tree3_code', '1202')->get();
        $banks = Tree4::where('tree3_code', '1203')->get();
        // category_id 1 => خام
        $products = Product::where('category_id',1)->with('stocks', 'units')->orderByDesc('id')->get();
        $recipeProducts = Product::where('category_id', 2)
            ->where('status', 1)
            ->whereHas('recipe')
            ->with('units')
            ->orderBy('name')
            ->get();
        $recipeProductsData = $recipeProducts->map(function ($product) {
            return [
                'id' => $product->id,
                'name' => $product->name,
                'units' => $product->units->map(function ($unit) {
                    return [
                        'id' => $unit->id,
                        'name' => $unit->name,
                        'conversion_factor' => (float) $unit->pivot->conversion_factor,
                    ];
                })->values()->all(),
            ];
        })->values()->all();
        foreach ($banks as $bank) {
            $bank_no = Bank::where('name', $bank->tree4_name)->first();
            $bank->no_bank = $bank_no->no_bank;
        }
        $currencies = Currency::active()->orderBy('code')->get();
        $baseCurrency = Currency::base();

        return view('purchase.create', compact('suppliers', 'representatives', 'invoice_number', 'stocks', 'safes', 'banks', 'products', 'recipeProducts', 'recipeProductsData', 'currencies', 'baseCurrency'));
    }

    public function store(StorePurchaseRequest $request): RedirectResponse
    {
        if ($request->supplier_id == null) {
            return back()->withErrors(['error' => 'المورد مطلوب']);
        }

        $baseCurrency = Currency::base();
        $currencyId = (int) ($request->input('currency_id') ?: $baseCurrency?->id);
        $invoiceDate = $request->input('invoice_date') ?: today()->toDateString();
        $rate = ExchangeRate::rateFor($currencyId, $invoiceDate);

        if ($rate === null) {
            return back()->withErrors(['currency_id' => 'لا يوجد سعر صرف لهذه العملة في هذا التاريخ'])->withInput();
        }

        $rateFloat = (float) $rate;
        $usdCurrencyId = Currency::reference()?->id;
        $usdRate = ((int) $currencyId === (int) $usdCurrencyId) ? (string) $rate : ExchangeRate::usdRateFor($invoiceDate);
        $totalAmount = (float) str_replace(',', '', (string) $request->get('total'));
        $totalOriginal = $rateFloat > 0 ? round($totalAmount / $rateFloat, 2) : $totalAmount;
        
        // try {
            DB::beginTransaction();
            $invoice_status = $request->deferend_amount != '' ? 0 : 1;
            $purchase_invoice = PurchaseInvoice::create(
                attributes: [
                    'supplier_id' => $request->get('supplier_id'),
                    'representative_id' => $request->get('representative_id'),
                    'invoice_number' => $request->get('invoice_number'),
                    'invoice_date' => $request->get('invoice_date'),
                    'stock_id' => $request->get('stock_id'),
                    'sub_total_amount' => $request->get('sub_total'),
                    'discount_amount' => $request->get('discount'),
                    'tax_amount' => $request->get('tax'),
                    'tax_status' => $request->get('tax_status') ? 1 : 0,
                    'total_amount' => $request->get('total'),
                    'status' => 1,
                    'cash_name' => $request->get('cash_name'),
                    'bank_name' => $request->get('bank_name'),
                    'cash_amount_total' => $request->get('cash_amount_total'),
                    'bank_amount_total' => $request->get('bank_amount_total'),
                    'process_no' => $request->get('process_no'),
                    'deferend_amount' => $request->get('deferend_amount'),
                    'invoice_status' => $invoice_status,
                    'branch_id' => session('branch_id'),
                    'user_id' => Auth::id(),
                    'base_currency_id' => $baseCurrency?->id,
                    'currency_id' => $currencyId,
                    'exchange_rate' => $rate,
                    'usd_rate' => $usdRate,
                    'total_original' => $totalOriginal,
                ],
            );

            foreach ($request->product_id as $index => $product_id) {
                $purchase_invoice->details()->create(
                    attributes: [
                        'product_id' => $product_id,
                        'qty' => $request->qty[$index],
                        'bounce' => $request->bounce[$index],
                        'expire_date' => $request->expire_date[$index] ?? null,
                        'price' => $request->price[$index],
                        'unit_id' => $request->unit_id[$index],
                        'row_sub_total' => $request->row_sub_total[$index],
                    ],
                );

                $product = Product::whereId($product_id)->first();
                $product_unit = $product->units()->where('unit_id', $request->unit_id[$index])->first();
                $qty = ((float) str_replace(',', '', $request->qty[$index]) + (float) str_replace(',', '', $request->bounce[$index])) * $product_unit->pivot->conversion_factor;

                $productStock = $product->stocks()->where('stock_id', $request->stock_id)->first();

                StockDetail::create([
                    'product_id' => $product_id,
                    'unit_id' => $request->unit_id[$index],
                    'stock_id' => $request->stock_id,
                    'wared' => $qty,
                    'user_id' => Auth::id(),
                    'type' => 2,
                    'branch_id' => session('branch_id'),
                    'purchase_invoice_id' => $purchase_invoice->id,
                ]);

                if ($productStock) {
                    $productCard =
                        ProductCard::where('product_id', $product->id) // تأكد من استخدام product_id بدلاً من prodcut_id
                            ->latest()
                            ->first() ?? null;

                    $blance = $productCard->balance ?? 0;
                    $newQuantity = $productStock->pivot->quantity + $qty;
                    $product->stocks()->syncWithoutDetaching([
                        $request->stock_id => ['quantity' => $newQuantity],
                    ]);
                    $productCard = new ProductCard(); // تأكد من موديل ProductCard
                    $productCard->document_number = $purchase_invoice->invoice_number;
                    $productCard->product_id = $product->id;
                    $productCard->note = 'فاتورة مشتريات'; // وصف الحركة
                    $productCard->quantity_in = $qty; // الكمية الواردة
                    $productCard->quantity_out = 0; // لا يوجد صرف في هذه الحركة
                    $productCard->balance = $blance + $qty; // الرصيد بعد الحركة
                    $productCard->type = 3; // نوع الحركة (قاتورة مشتريات)
                    $productCard->save();
                }
            }

            $last_constant_number = Restriction::max('constant_number');
            $constant_number = $last_constant_number ? $last_constant_number + 1 : 1;

            $bayan ='صرف نظير مشتريات';
            // يوجد عميل 
            if ( $request->supplier_id != '') {
                $tree4_supplier = Tree4::find($request->supplier_id);
                $note ='فاتورة مشتريات بواسطة'.' '.$tree4_supplier->tree4_name;

                // يوجد متبقي بالفاتورة
                if ($request->deferend_amount >= 1) {
                    Restriction::create([
                        'tree4_id' => $tree4_supplier->id,
                        'tree4_code' => $tree4_supplier->tree4_code, 
                        'madin' => 0,
                        'dain' => $request->deferend_amount,  //الحساب الدائن
                        'date' => $invoiceDate,
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'type' => 2,
                        'purchase_invoice_id' => $purchase_invoice->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);                    
                }                 

                if ($request->cash_amount_total !='' && $request->bank_amount_total != '') {
                    // مدفوع كاش
                    $tree4 = Tree4::find($request->cash_name);
                    $total = $request->cash_amount_total;

                    Restriction::create([
                        'tree4_id' => $tree4->id,
                        'tree4_code' => $tree4_supplier->tree4_code, 
                        'madin' => 0,  
                        'dain' => $total,  // الحساب  الدائن
                        'date' => $invoiceDate,
                        'node' => $bayan,
                        'constant_number' => $constant_number,
                        'type' => 2,
                        'purchase_invoice_id' => $purchase_invoice->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);  

                    // المدفوع بالبنك 
                    $tree4 = Tree4::find($request->bank_name);
                    $total = $request->bank_amount_total;

                    Restriction::create([
                        'tree4_id' => $tree4->id,
                        'tree4_code' => $tree4_supplier->tree4_code, 
                        'madin' => 0,  
                        'dain' => $total, // الحساب الدائن
                        'date' => $invoiceDate,
                        'node' => $bayan,
                        'constant_number' => $constant_number,
                        'type' => 2,
                        'purchase_invoice_id' => $purchase_invoice->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]); 

                }else if ($request->cash_amount_total == '' && $request->bank_amount_total != '') {
                    // المدفوع بالبنك 
                    
                    $tree4 = Tree4::find($request->bank_name);
                    $total = $request->bank_amount_total;

                    Restriction::create([
                        'tree4_id' => $tree4->id,
                        'tree4_code' => $tree4_supplier->tree4_code, 
                        'madin' => 0,  
                        'dain' => $total,  // الحساب الدائن
                        'date' => $invoiceDate,
                        'node' => $bayan,
                        'constant_number' => $constant_number,
                        'type' => 2,
                        'purchase_invoice_id' => $purchase_invoice->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);   
                                    

                }else if ($request->cash_amount_total != '' && $request->bank_amount_total == '') {
                    // مدفوع كاش
                    $tree4 = Tree4::find($request->cash_name);
                    $total = $request->cash_amount_total;

                    Restriction::create([
                        'tree4_id' => $tree4->id,
                        'tree4_code' => $tree4_supplier->tree4_code, 
                        'madin' => 0,  
                        'dain' => $total, // الحساب الدائن
                        'date' => $invoiceDate,
                        'node' => $bayan,
                        'constant_number' => $constant_number,
                        'type' => 2,
                        'purchase_invoice_id' => $purchase_invoice->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);  

                }else if($request->cash_amount_total == '' && $request->bank_amount_total == ''){             
                }                    
            }else if($request->customer_id == '' && $request->dedeferend_amountf <= 0){
                if ($request->cash_amount_total != ''){
                    // مدفوع كاش
                    $total = $request->cash_amount_total;
                    $tree4 = Tree4::find($request->cash_name);

                    Restriction::create([
                        'tree4_id' => $tree4->id,
                        // 'tree4_code' => $tree4_supplier->tree4_code, 
                        'madin' => 0,
                        'dain' => $total,  // الحساب الدائن
                        'date' => $invoiceDate,
                        'node' => $bayan,
                        'constant_number' => $constant_number,
                        'type' => 2,
                        'purchase_invoice_id' => $purchase_invoice->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);  
                }

                if ($request->cash_amount_total != ''){
                    // مدفوع كاش
                    $total = $request->cash_amount_total;
                    $tree4 = Tree4::find($request->bank_name);

                    Restriction::create([
                        'tree4_id' => $tree4->id,
                        // 'tree4_code' => $tree4_supplier->tree4_code, 
                        'madin' => 0,  
                        'dain' => $total, // الحساب الدائن
                        'date' => $invoiceDate,
                        'node' => $bayan,
                        'constant_number' => $constant_number,
                        'type' => 2,
                        'purchase_invoice_id' => $purchase_invoice->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);  
                }
               
            }else if($request->customer_id == '' && $request->dedeferend_amountf >= 1){
                // يوجد عميل 
                return back()->with('error', ' يوجد اجل العميل مطلوب!');
            }               
            // يوجد مورد 
            // if ( $request->supplier_id != '') {
            //     $tree4_supplier = Tree4::find($request->supplier_id);
            //     $note ='فاتورة مشتريات بواسطة'.' '.$tree4_supplier->tree4_name;

            //     Restriction::create([
            //         'tree4_id' =>4,
            //         'tree4_code' => 520100001, // الحساب المدين
            //         'madin' => $request->deferend_amount,
            //         'dain' => 0,
            //         'date' => today(),
            //         'node' => $note,
            //         'constant_number' => $constant_number,
            //         'type' => 2,
            //         'purchase_invoice_id' => $purchase_invoice->id,
            //         'user_id' => Auth::id(),
            //         'branch_id' => session('branch_id'),
            //     ]);     

            //     // يوجد متبقي بالفاتورة
            //     if ($request->deferend_amount != '') {
            //         Restriction::create([
            //             'tree4_id' => $tree4_supplier->id,
            //             'tree4_code' => $tree4_supplier->tree4_code, 
            //             'madin' => 0,
            //             'dain' => $request->deferend_amount,
            //             'date' => today(),
            //             'node' => $note,
            //             'constant_number' => $constant_number,
            //             'type' => 2,
            //             'purchase_invoice_id' => $purchase_invoice->id,
            //             'user_id' => Auth::id(),
            //             'branch_id' => session('branch_id'),
            //         ]);                                      
            //     }                 

            //     if ($request->cash_amount_total !='' && $request->bank_amount_total != '') {
            //         $bank_account = Tree4::find($request->bank_name)->tree4_code;
            //         $note ='تم دفع المبلغ بواسطة'.' '.$tree4_supplier->tree4_name;

            //         $total = $request->cash_amount_total +$request->bank_amount_total;
            
            //         if ($request->deferend_amount != '') {
            //         // Restriction::create([
            //         //     'tree4_id' => 4,
            //         //     'tree4_code' => $tree4_supplier->tree4_code, 
            //         //     'madin' => 0,
            //         //     'dain' => $request->deferend_amount,
            //         //     'date' => today(),
            //         //     'node' => $note,
            //         //     'constant_number' => $constant_number,
            //         //     'type' => 2,
            //         //     'purchase_invoice_id' => $purchase_invoice->id,
            //         //     'user_id' => Auth::id(),
            //         //     'branch_id' => session('branch_id'),
            //         // ]); 

            //         // Restriction::create([
            //         //     'tree4_id' =>4,
            //         //     'tree4_code' => 520100001, // الحساب الدائن
            //         //     'madin' => $total,
            //         //     'dain' => 0,
            //         //     'date' => today(),
            //         //     'node' => $note,
            //         //     'constant_number' => $constant_number,
            //         //     'type' => 2,
            //         //     'purchase_invoice_id' => $purchase_invoice->id,
            //         //     'user_id' => Auth::id(),
            //         //     'branch_id' => session('branch_id'),
            //         // ]);   
            //         }

            //     }else if ($request->cash_amount_total == '' && $request->bank_amount_total != '') {
            //         // المدفوع بالبنك 
                  
            //         $total =$request->bank_amount_total;
   
            //         // Restriction::create([
            //         //     'tree4_id' =>4,
            //         //     'tree4_code' => 520100001, // الحساب المدين
            //         //     'madin' => $total,
            //         //     'dain' => 0,
            //         //     'date' => today(),
            //         //     'node' => $note,
            //         //     'constant_number' => $constant_number,
            //         //     'type' => 2,
            //         //     'purchase_invoice_id' => $purchase_invoice->id,
            //         //     'user_id' => Auth::id(),
            //         //     'branch_id' => session('branch_id'),
            //         // ]);   
                    
            //     if ($request->deferend_amount != '') {
            //         // Restriction::create([
            //         //     'tree4_id' => $tree4_supplier->id,
            //         //     'tree4_code' => $tree4_supplier->tree4_code, 
            //         //     'madin' => 0,
            //         //     'dain' => $request->bank_amount_total,
            //         //     'date' => today(),
            //         //     'node' => $note,
            //         //     'constant_number' => $constant_number,
            //         //     'type' => 2,
            //         //     'purchase_invoice_id' => $purchase_invoice->id,
            //         //     'user_id' => Auth::id(),
            //         //     'branch_id' => session('branch_id'),
            //         // ]);                   
            //     }  

            //     }else if ($request->cash_amount_total != '' && $request->bank_amount_total == '') {

            //         // $total = $request->cash_amount_total;
            //         // Restriction::create([
            //         //     'tree4_id' =>4,
            //         //     'tree4_code' => 520100001, 
            //         //     'madin' => 0,
            //         //     'dain' => $total,
            //         //     'date' => today(),
            //         //     'node' => $note,
            //         //     'constant_number' => $constant_number,
            //         //     'type' => 2,
            //         //     'purchase_invoice_id' => $purchase_invoice->id,
            //         //     'user_id' => Auth::id(),
            //         //     'branch_id' => session('branch_id'),
            //         // ]);   
                    
            //         // if ($request->deferend_amount != '') {
            //         //     Restriction::create([
            //         //         'tree4_id' => $tree4_supplier->id,
            //         //         'tree4_code' => $tree4_supplier->tree4_code, 
            //         //         'madin' => 0,
            //         //         'dain' => $request->cash_amount_total,
            //         //         'date' => today(),
            //         //         'node' => $note,
            //         //         'constant_number' => $constant_number,
            //         //         'type' => 2,
            //         //         'purchase_invoice_id' => $purchase_invoice->id,
            //         //         'user_id' => Auth::id(),
            //         //         'branch_id' => session('branch_id'),
            //         //     ]);                    
            //         // }                        
                    
            //     }else if($request->cash_amount_total == '' && $request->bank_amount_total == ''){
                        
            //         // Restriction::create([
            //         //     'tree4_id' =>4,
            //         //     'tree4_code' => 520100001, 
            //         //     'madin' => 0, 
            //         //     'dain' => $request->deferend_amount, 
            //         //     'date' => today(),
            //         //     'node' => $note,
            //         //     'constant_number' => $constant_number,
            //         //     'type' => 2,
            //         //     'purchase_invoice_id' => $purchase_invoice->id,
            //         //     'user_id' => Auth::id(),
            //         //     'branch_id' => session('branch_id'),
            //         // ]);        
                    
            //         // if ($request->deferend_amount != '') {
            //         //     Restriction::create([
            //         //         'tree4_id' => $tree4_supplier->id,
            //         //         'tree4_code' => $tree4_supplier->tree4_code, 
            //         //         'madin' => 0,
            //         //         'dain' => $request->deferend_amount,
            //         //         'date' => today(),
            //         //         'node' => $note,
            //         //         'constant_number' => $constant_number,
            //         //         'type' => 2,
            //         //         'sale_invoice_id' => $purchase_invoice->id,
            //         //         'user_id' => Auth::id(),
            //         //         'branch_id' => session('branch_id'),
            //         //     ]);                    
            //         // }                      
            //     }                    
            // }else{
            // // لا يوجد مورد 
            //     return back()->with('error', 'المورد مطلوب!');
            // }                

            // if (($request->cash_amount_total != '' || $request->bank_amount_total != '') && $request->supplier_id == null) {
            //     if ($request->cash_amount_total != '') {
            //         $tree4 = Tree4::find($request->cash_name);

            //         $this->restriction(4, 520100001, $request->cash_amount_total, 0, $constant_number, $purchase_invoice, 'فاتورة مشتريات تم الدفع عن طريق الكاش');
            //         $this->restriction($tree4->id, $tree4->tree4_code, 0, $request->cash_amount_total, $constant_number, $purchase_invoice, 'فاتورة مشتريات تم الدفع عن طريق الكاش');
            //     }

            //     if ($request->bank_amount_total != '') {
            //         $tree4 = Tree4::find($request->bank_name);

            //         $this->restriction(4, 520100001, $request->bank_amount_total, 0, $constant_number, $purchase_invoice, 'فاتورة مشتريات تم الدفع عن طريق البنك');
            //         $this->restriction($tree4->id, $tree4->tree4_code, 0, $request->bank_amount_total, $constant_number, $purchase_invoice, 'فاتورة مشتريات تم الدفع عن طريق البنك');
            //     }
            // } elseif (($request->cash_amount_total != '' || $request->bank_amount_total != '') && $request->supplier_id != null) {
            //     $tree4_supplier = Tree4::find($request->supplier_id);
            //     $this->restriction($tree4_supplier->id, $tree4_supplier->tree4_code, 0, $request->total, $constant_number, $purchase_invoice, 'فاتورة مشتريات تم الدفع  عن طريق مورد');
            //     $this->restriction(4, 520100001, $request->total, 0, $constant_number, $purchase_invoice, 'فاتورة مشتريات تم الدفع عن طريق مورد');

            //     if ($request->cash_amount_total != '') {
            //         $tree4 = Tree4::find($request->cash_name);

            //         $this->restriction($tree4->id, $tree4->tree4_code, 0, $request->cash_amount_total, $constant_number, $purchase_invoice, 'فاتورة مشتريات تم الدفع بالكاش عن طريق مورد');
            //         $this->restriction($tree4_supplier->id, $tree4_supplier->tree4_code, $request->cash_amount_total, 0, $constant_number, $purchase_invoice, 'فاتورة مشتريات تم الدفع بالكاش عن طريق مورد');
            //     }
            //     if ($request->bank_amount_total != '') {
            //         $tree4 = Tree4::find($request->bank_name);

            //         $this->restriction($tree4->id, $tree4->tree4_code, 0, $request->bank_amount_total, $constant_number, $purchase_invoice, 'فاتورة مشتريات تم الدفع بالبنك عن طريق مورد');
            //         $this->restriction($tree4_supplier->id, $tree4_supplier->tree4_code, $request->bank_amount_total, 0, $constant_number, $purchase_invoice, 'فاتورة مشتريات تم الدفع بالبنك عن طريق مورد');
            //     }
            // }

            // if (($request->cash_amount_total == '' || $request->bank_amount_total == '') && $request->deferend_amount != 0.0) {
            //     $tree4_supplier = Tree4::find($request->supplier_id);

            //     $this->restriction($tree4_supplier->id, $tree4_supplier->tree4_code, 0, $request->total, $constant_number, $purchase_invoice, 'فاتورة مشتريات عن طريق الاجل ');
            //     $this->restriction(4, 520100001, $request->total, 0, $constant_number, $purchase_invoice, 'فاتورة مشتريات عن طريق الاجل ');
            // }

            Restriction::stampCurrency('purchase_invoice_id', $purchase_invoice->id, $currencyId, (string) $rate, $usdRate);

            DB::commit();

            if ($request->invoice_save_type == null) {
                # حفظ و طباعة مباشر
                return redirect()->route('purchase-invoice-print', $purchase_invoice->id);
            } else {
                #   حفظ و معاينه
                return redirect()->route('purchase-invoice-print-from', $purchase_invoice->id);
            }               

            // return back()->with('success_created', 'Product created successfully.');
        // } catch (\Exception $exception) {
        //     DB::rollback();
        //     return redirect()
        //         ->route('purchase_invoice.create')
        //         ->withErrors(['error' => $exception->getMessage()])
        //         ->withInput();
        // }
    }

    public function edit(PurchaseInvoice $purchase_invoice): View
    {
        $suppliers = Tree4::whereTree3_code(2301)->whereStatus(1)->get();
        $representatives = Representative::statusActive()->get();
        $stocks = Stock::statusActive()->get();
        $safes = Tree4::where('tree3_code', '1202')->get();
        $banks = Tree4::where('tree3_code', '1203')->get();
        $products = Product::where('category_id',1)->with('stocks', 'units')->inRandomOrder()->take(5)->get();
        foreach ($banks as $bank) {
            $bank_no = Bank::where('name', $bank->tree4_name)->first();
            $bank->no_bank = $bank_no->no_bank;
        }
        $currencies = Currency::active()->orderBy('code')->get();
        $baseCurrency = Currency::base();

        return view('purchase.edit', compact('purchase_invoice', 'suppliers', 'representatives', 'stocks', 'safes', 'banks', 'products', 'currencies', 'baseCurrency'));
    }

    public function update(UpdatePurchaseRequest $request, PurchaseInvoice $purchase_invoice): RedirectResponse
    {
        $baseCurrency = Currency::base();
        $oldCurrencyId = $purchase_invoice->currency_id;
        $oldInvoiceDate = $purchase_invoice->invoice_date ? Carbon::parse($purchase_invoice->invoice_date)->toDateString() : null;
        $oldRate = $purchase_invoice->exchange_rate;
        $oldUsdRate = $purchase_invoice->usd_rate;

        $currencyId = (int) ($request->input('currency_id') ?: $baseCurrency?->id);
        $invoiceDate = $request->input('invoice_date') ?: today()->toDateString();
        $normalizedInvoiceDate = Carbon::parse($invoiceDate)->toDateString();

        if ((int) $oldCurrencyId === $currencyId && $oldInvoiceDate === $normalizedInvoiceDate && $oldRate !== null) {
            $rate = (string) $oldRate;
        } else {
            $rate = ExchangeRate::rateFor($currencyId, $invoiceDate);

            if ($rate === null) {
                return back()->withErrors(['currency_id' => 'لا يوجد سعر صرف لهذه العملة في هذا التاريخ'])->withInput();
            }
        }

        $usdCurrencyId = Currency::reference()?->id;
        if ($oldInvoiceDate === $normalizedInvoiceDate && $oldUsdRate !== null) {
            $usdRate = (string) $oldUsdRate;
        } else {
            $usdRate = ((int) $currencyId === (int) $usdCurrencyId) ? (string) $rate : ExchangeRate::usdRateFor($invoiceDate);
        }

        $rateFloat = (float) $rate;
        $totalAmount = (float) str_replace(',', '', (string) $request->get('total'));
        $totalOriginal = $rateFloat > 0 ? round($totalAmount / $rateFloat, 2) : $totalAmount;

        try {
            DB::beginTransaction();
            $invoice_status = $request->deferend_amount != '' ? 0 : 1;
            $purchase = $purchase_invoice->details;
            $old_sale_id = $purchase_invoice->id;

            $purchase_invoice->delete();
            $purchase_invoice = PurchaseInvoice::create(
                attributes: [
                    'supplier_id' => $request->get('supplier_id'),
                    'representative_id' => $request->get('representative_id'),
                    'invoice_number' => $request->get('invoice_number'),
                    'invoice_date' => $request->get('invoice_date'),
                    'stock_id' => $request->get('stock_id'),
                    'sub_total_amount' => $request->get('sub_total'),
                    'discount_amount' => $request->get('discount'),
                    'tax_amount' => $request->get('tax'),
                    'tax_status' => $request->get('tax_status') ? 1 : 0,
                    'total_amount' => $request->get('total'),
                    'payment_status' => $request->get('payment_status'),
                    'status' => 1,
                    'cash_name' => $request->get('cash_name'),
                    'bank_name' => $request->get('bank_name'),
                    'cash_amount_total' => $request->get('cash_amount_total'),
                    'bank_amount_total' => $request->get('bank_amount_total'),
                    'process_no' => $request->get('process_no'),
                    'deferend_amount' => $request->get('deferend_amount'),
                    'invoice_status' => $invoice_status,
                    'branch_id' => session('branch_id'),
                    'user_id' => Auth::id(),
                    'base_currency_id' => $baseCurrency?->id,
                    'currency_id' => $currencyId,
                    'exchange_rate' => $rate,
                    'usd_rate' => $usdRate,
                    'total_original' => $totalOriginal,
                ],
            );

            foreach ($request->product_id as $index => $product_id) {
                foreach ($purchase as $item) {
                    if ($item->product_id == $product_id) {
                        $product = Product::with('stocks', 'units')->find($item->product_id);
                        $product_unit = $product->units()->where('unit_id', $item->unit_id)->first();
                        $producStock = $product->stocks()->where('stock_id', $purchase_invoice->stock_id)->first();
                        $qty = $item->qty * $product_unit->pivot->conversion_factor;
                        $newQuantity = $producStock->pivot->quantity - $qty;
                        $product->stocks()->syncWithoutDetaching([
                            $purchase_invoice->stock_id => ['quantity' => $newQuantity],
                        ]);
                    }
                }

                $purchase_invoice->details()->create(
                    attributes: [
                        'product_id' => $product_id,
                        'qty' => $request->qty[$index],
                        'bounce' => $request->bounce[$index],
                        'expire_date' => $request->expire_date[$index] ?? null,
                        'price' => $request->price[$index],
                        'unit_id' => $request->unit_id[$index],
                        'row_sub_total' => $request->row_sub_total[$index],
                    ],
                );

                $product = Product::whereId($product_id)->first();
                $product_unit = $product->units()->where('unit_id', $request->unit_id[$index])->first();
                $qty = ($request->qty[$index] + $request->bounce[$index]) * $product_unit->pivot->conversion_factor;

                $productStock = $product->stocks()->where('stock_id', $request->stock_id)->first();

                StockDetail::create([
                    'product_id' => $product_id,
                    'unit_id' => $request->unit_id[$index],
                    'stock_id' => $request->stock_id,
                    'wared' => $qty,
                    'user_id' => Auth::id(),
                    'type' => 2,
                    'purchase_invoice_id' => $purchase_invoice->id,
                ]);

                if ($productStock) {
                    $productCard = ProductCard::where('product_id', $product->id)->where('document_number', $purchase_invoice->invoice_number)->where('type', 3)->latest()->first();
                    $lastProductCard = ProductCard::where('product_id', $product->id)->latest()->first();
                    $qtyCard = $productCard->quantity_in ?? 0;
                    $blance = $lastProductCard->balance ?? 0;
                    $newQuantity = $blance + $qty - $qtyCard;
                    $product->stocks()->syncWithoutDetaching([
                        $request->stock_id => ['quantity' => $newQuantity],
                    ]);
                    $productCard = new ProductCard(); // تأكد من موديل ProductCard
                    $productCard->document_number = $purchase_invoice->invoice_number;
                    $productCard->product_id = $product->id;
                    $productCard->note = 'فاتورة مشتريات'; // وصف الحركة
                    $productCard->quantity_in = $qty; // الكمية الواردة
                    $productCard->quantity_out = 0; // لا يوجد صرف في هذه الحركة
                    $productCard->balance = $blance + $qty - $qtyCard; // الرصيد بعد الحركة
                    $productCard->type = 3; // نوع الحركة (قاتورة مشتريات)
                    $productCard->save();
                }
            }

            Restriction::where('purchase_invoice_id',$old_sale_id)->delete();

            $last_constant_number = Restriction::max('constant_number');
            $constant_number = $last_constant_number ? $last_constant_number + 1 : 1;

            $bayan ='صرف نظير مشتريات';
            // يوجد عميل 
            if ( $request->supplier_id != '') {
                $tree4_supplier = Tree4::find($request->supplier_id);
                $note ='فاتورة مشتريات بواسطة'.' '.$tree4_supplier->tree4_name;

                // يوجد متبقي بالفاتورة
                if ($request->deferend_amount >= 1) {
                    Restriction::create([
                        'tree4_id' => $tree4_supplier->id,
                        'tree4_code' => $tree4_supplier->tree4_code, 
                        'madin' => 0,
                        'dain' => $request->deferend_amount,  //الحساب الدائن
                        'date' => $invoiceDate,
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'type' => 2,
                        'purchase_invoice_id' => $purchase_invoice->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);                    
                }                 

                if ($request->cash_amount_total !='' && $request->bank_amount_total != '') {
                    // مدفوع كاش
                    $tree4 = Tree4::find($request->cash_name);
                    $total = $request->cash_amount_total;

                    Restriction::create([
                        'tree4_id' => $tree4->id,
                        'tree4_code' => $tree4_supplier->tree4_code, 
                        'madin' => 0,  
                        'dain' => $total,  // الحساب  الدائن
                        'date' => $invoiceDate,
                        'node' => $bayan,
                        'constant_number' => $constant_number,
                        'type' => 2,
                        'purchase_invoice_id' => $purchase_invoice->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);  

                    // المدفوع بالبنك 
                    $tree4 = Tree4::find($request->bank_name);
                    $total = $request->bank_amount_total;

                    Restriction::create([
                        'tree4_id' => $tree4->id,
                        'tree4_code' => $tree4_supplier->tree4_code, 
                        'madin' => 0,  
                        'dain' => $total, // الحساب الدائن
                        'date' => $invoiceDate,
                        'node' => $bayan,
                        'constant_number' => $constant_number,
                        'type' => 2,
                        'purchase_invoice_id' => $purchase_invoice->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]); 

                }else if ($request->cash_amount_total == '' && $request->bank_amount_total != '') {
                    // المدفوع بالبنك 
                    
                    $tree4 = Tree4::find($request->bank_name);
                    $total = $request->bank_amount_total;

                    Restriction::create([
                        'tree4_id' => $tree4->id,
                        'tree4_code' => $tree4_supplier->tree4_code, 
                        'madin' => 0,  
                        'dain' => $total,  // الحساب الدائن
                        'date' => $invoiceDate,
                        'node' => $bayan,
                        'constant_number' => $constant_number,
                        'type' => 2,
                        'purchase_invoice_id' => $purchase_invoice->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);   
                                    

                }else if ($request->cash_amount_total != '' && $request->bank_amount_total == '') {
                    // مدفوع كاش
                    $tree4 = Tree4::find($request->cash_name);
                    $total = $request->cash_amount_total;

                    Restriction::create([
                        'tree4_id' => $tree4->id,
                        'tree4_code' => $tree4_supplier->tree4_code, 
                        'madin' => 0,  
                        'dain' => $total, // الحساب الدائن
                        'date' => $invoiceDate,
                        'node' => $bayan,
                        'constant_number' => $constant_number,
                        'type' => 2,
                        'purchase_invoice_id' => $purchase_invoice->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);  

                }else if($request->cash_amount_total == '' && $request->bank_amount_total == ''){             
                }                    
            }else if($request->customer_id == '' && $request->dedeferend_amountf <= 0){
                if ($request->cash_amount_total != ''){
                    // مدفوع كاش
                    $total = $request->cash_amount_total;
                    $tree4 = Tree4::find($request->cash_name);

                    Restriction::create([
                        'tree4_id' => $tree4->id,
                        // 'tree4_code' => $tree4_supplier->tree4_code, 
                        'madin' => 0,
                        'dain' => $total,  // الحساب الدائن
                        'date' => $invoiceDate,
                        'node' => $bayan,
                        'constant_number' => $constant_number,
                        'type' => 2,
                        'purchase_invoice_id' => $purchase_invoice->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);  
                }

                if ($request->cash_amount_total != ''){
                    // مدفوع كاش
                    $total = $request->cash_amount_total;
                    $tree4 = Tree4::find($request->bank_name);

                    Restriction::create([
                        'tree4_id' => $tree4->id,
                        // 'tree4_code' => $tree4_supplier->tree4_code, 
                        'madin' => 0,  
                        'dain' => $total, // الحساب الدائن
                        'date' => $invoiceDate,
                        'node' => $bayan,
                        'constant_number' => $constant_number,
                        'type' => 2,
                        'purchase_invoice_id' => $purchase_invoice->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);  
                }
               
            }else if($request->customer_id == '' && $request->dedeferend_amountf >= 1){
                // يوجد عميل 
                return back()->with('error', ' يوجد اجل العميل مطلوب!');
            }            

            // if (($request->cash_amount_total != '' || $request->bank_amount_total != '') && $request->supplier_id == null) {
            //     if ($request->cash_amount_total != '') {
            //         $tree4 = Tree4::find($request->cash_name);

            //         $this->restriction(4, 520100001, $request->cash_amount_total, 0, $constant_number, $purchase_invoice, 'فاتورة مشتريات تم الدفع عن طريق الكاش');
            //         $this->restriction($tree4->id, $tree4->tree4_code, 0, $request->cash_amount_total, $constant_number, $purchase_invoice, 'فاتورة مشتريات تم الدفع عن طريق الكاش');
            //     }

            //     if ($request->bank_amount_total != '') {
            //         $tree4 = Tree4::find($request->bank_name);

            //         $this->restriction(4, 520100001, $request->bank_amount_total, 0, $constant_number, $purchase_invoice, 'فاتورة مشتريات تم الدفع عن طريق البنك');
            //         $this->restriction($tree4->id, $tree4->tree4_code, 0, $request->bank_amount_total, $constant_number, $purchase_invoice, 'فاتورة مشتريات تم الدفع عن طريق البنك');
            //     }
            // } elseif (($request->cash_amount_total != '' || $request->bank_amount_total != '') && $request->supplier_id != null) {
            //     $tree4_supplier = Tree4::find($request->supplier_id);
            //     $this->restriction($tree4_supplier->id, $tree4_supplier->tree4_code, 0, $request->total, $constant_number, $purchase_invoice, 'فاتورة مشتريات تم الدفع  عن طريق مورد');
            //     $this->restriction(4, 520100001, $request->total, 0, $constant_number, $purchase_invoice, 'فاتورة مشتريات تم الدفع عن طريق مورد');

            //     if ($request->cash_amount_total != '') {
            //         $tree4 = Tree4::find($request->cash_name);

            //         $this->restriction($tree4->id, $tree4->tree4_code, 0, $request->cash_amount_total, $constant_number, $purchase_invoice, 'فاتورة مشتريات تم الدفع بالكاش عن طريق مورد');
            //         $this->restriction($tree4_supplier->id, $tree4_supplier->tree4_code, $request->cash_amount_total, 0, $constant_number, $purchase_invoice, 'فاتورة مشتريات تم الدفع بالكاش عن طريق مورد');
            //     }
            //     if ($request->bank_amount_total != '') {
            //         $tree4 = Tree4::find($request->bank_name);

            //         $this->restriction($tree4->id, $tree4->tree4_code, 0, $request->bank_amount_total, $constant_number, $purchase_invoice, 'فاتورة مشتريات تم الدفع بالبنك عن طريق مورد');
            //         $this->restriction($tree4_supplier->id, $tree4_supplier->tree4_code, $request->bank_amount_total, 0, $constant_number, $purchase_invoice, 'فاتورة مشتريات تم الدفع بالبنك عن طريق مورد');
            //     }
            // }

            // if (($request->cash_amount_total == '' || $request->bank_amount_total == '') && $request->deferend_amount != 0.0) {
            //     $tree4_supplier = Tree4::find($request->supplier_id);

            //     $this->restriction($tree4_supplier->id, $tree4_supplier->tree4_code, 0, $request->total, $constant_number, $purchase_invoice, 'فاتورة مشتريات عن طريق الاجل ');
            //     $this->restriction(4, 520100001, $request->total, 0, $constant_number, $purchase_invoice, 'فاتورة مشتريات عن طريق الاجل ');
            // }
            
            Restriction::stampCurrency('purchase_invoice_id', $purchase_invoice->id, $currencyId, (string) $rate, $usdRate);

            DB::commit();

            if ($request->invoice_save_type == null) {
                # حفظ و طباعة مباشر
                return redirect()->route('purchase-invoice-print', $purchase_invoice->id);
            } else {
                #   حفظ و معاينه
                return redirect()->route('purchase-invoice-print-from', $purchase_invoice->id);
            }                

            // return redirect()->route('purchase_invoice.index')->with('success_created', 'Product created successfully.');
        } catch (\Exception $exception) {
            DB::rollback();
            return back()
                ->withErrors(['error' => $exception->getMessage()])
                ->withInput();
        }
    }

    public function destroy(PurchaseInvoice $purchase_invoice): RedirectResponse
    {

        DB::beginTransaction();
        foreach ($purchase_invoice->details as $item) {
            $product = Product::with('stocks', 'units')->find($item->product_id);
            $product_unit = $product->units()->where('unit_id', $item->unit_id)->first();
            $producStock = $product->stocks()->where('stock_id', $purchase_invoice->stock_id)->first();
            $qty = ($item->qty + $item->bounce) * $product_unit->pivot->conversion_factor;
            $newQuantity = $producStock->pivot->quantity - $qty;
            $lastProductCard = ProductCard::where('product_id', $product->id)->latest()->first();
            $blance = $lastProductCard->balance ?? 0;
            $productCard = new ProductCard(); // تأكد من موديل ProductCard
            $productCard->document_number = $purchase_invoice->invoice_number;
            $productCard->product_id = $product->id;
            $productCard->note = 'حذف فاتورة مشتريات'; // وصف الحركة
            $productCard->quantity_in = 0; // الكمية الواردة
            $productCard->quantity_out = $qty; // لا يوجد صرف في هذه الحركة
            $productCard->balance = $blance - $qty; // الرصيد بعد الحركة
            $productCard->type = 3; // نوع الحركة (قاتورة مشتريات)
            $productCard->save();
            $product->stocks()->syncWithoutDetaching([
                $purchase_invoice->stock_id => ['quantity' => $newQuantity],
            ]);
        }

        StockDetail::where(['type' => 2,
            'purchase_invoice_id' => $purchase_invoice->id,
        ])->delete();        

        $purchase_invoice->delete();

         DB::commit();
        return back()->with('success_deleted', 'تم الحذف بنجاح ');
    }

    public function updateQtyProduct(Request $request): JsonResponse
    {
        $request->validate([
            'deleted_products' => 'required|array',
            'deleted_products.*.id' => 'exists:products,id',
            'deleted_products.*.unitId' => 'exists:units,id',
            'deleted_products.*.qty' => 'required|integer|min:1',
        ]);

        foreach ($request->deleted_products as $product) {
            $productqty = Product::with('units', 'stocks')->firstWhere('id', $product['id']);
            $conversion_factor = $productqty->units()->firstWhere('unit_id', $product['unitId'])->pivot->conversion_factor;
            $qty = $product['qty'] * $conversion_factor;
            $productStock = $productqty->stocks->where('id', $request->stock_id)->first();
            $lastProductCard = ProductCard::where('product_id', $productqty->id)->latest()->first();
            $blance = $lastProductCard->balance ?? 0;
            $productCard = new ProductCard(); // تأكد من موديل ProductCard
            $productCard->product_id = $productqty->id;
            $productCard->note = 'حذف فاتورة مشتريات'; // وصف الحركة
            $productCard->quantity_in = 0; // الكمية الواردة
            $productCard->quantity_out = $qty; // لا يوجد صرف في هذه الحركة
            $productCard->balance = $blance - $qty; // الرصيد بعد الحركة
            $productCard->type = 3; // نوع الحركة (قاتورة مشتريات)
            $productCard->save();
            $newQuantity = $productStock->pivot->quantity - $qty;
            $productqty->stocks()->syncWithoutDetaching([
                $request->stock_id => ['quantity' => $newQuantity],
            ]);
        }

        return response()->json(['success' => true, 'message' => 'تم تحديث الكمية بنجاح']);
    }

    public function recipeLines(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'qty' => 'required|numeric|gt:0',
            'unit_id' => 'required|exists:units,id',
            'stock_id' => 'nullable|exists:stocks,id',
            'deduct_stock' => 'nullable',
        ]);

        $deductStock = $request->boolean('deduct_stock');
        $productId = (int) $validated['product_id'];
        $stockId = $validated['stock_id'] ?? null;

        $recipe = ProductRecipe::with(['items.rawProduct', 'items.unit'])
            ->where('product_id', $productId)
            ->first();

        if (!$recipe) {
            return response()->json(['message' => 'لا توجد وصفة لهذا المنتج'], 422);
        }

        if ($recipe->items->isEmpty()) {
            return response()->json(['message' => 'لا توجد مكونات في وصفة هذا المنتج'], 422);
        }

        $finalUnit = ProductUnits::where('product_id', $productId)
            ->where('unit_id', $validated['unit_id'])
            ->first();

        $finalFactor = (float) ($finalUnit->conversion_factor ?? 1);
        if ($finalFactor <= 0) {
            $finalFactor = 1;
        }

        $baseQty = (float) $validated['qty'] * $finalFactor;
        $rawProductIds = $recipe->items->pluck('raw_product_id')->unique()->values();
        $rawUnits = ProductUnits::whereIn('product_id', $rawProductIds)
            ->get()
            ->keyBy(fn ($row) => $row->product_id . '_' . $row->unit_id);

        $lines = [];
        $fullyInStock = [];
        $noPrice = [];

        foreach ($recipe->items as $item) {
            $rawProductId = (int) $item->raw_product_id;
            $unitId = (int) $item->unit_id;
            $rawUnit = $rawUnits->get($rawProductId . '_' . $unitId);
            $conversionFactor = (float) ($rawUnit->conversion_factor ?? 1);
            if ($conversionFactor <= 0) {
                $conversionFactor = 1;
            }

            $name = $item->rawProduct->name ?? (string) $rawProductId;
            $lineQty = (float) $item->qty * $baseQty;

            if ($deductStock && $stockId) {
                $wared = (float) StockDetail::where('product_id', $rawProductId)
                    ->where('stock_id', $stockId)
                    ->sum('wared');
                $sader = (float) StockDetail::where('product_id', $rawProductId)
                    ->where('stock_id', $stockId)
                    ->sum('sader');
                $available = ($wared - $sader) / $conversionFactor;
                $lineQty -= $available;

                if ($lineQty <= 0) {
                    $fullyInStock[] = $name;
                    continue;
                }
            }

            $wasPositive = $lineQty > 0;
            $lineQty = round($lineQty, 2);
            if ($wasPositive && $lineQty == 0.0) {
                $lineQty = 0.01;
            }

            $price = (float) ($rawUnit->price_purchase ?? 0);
            if ($price == 0.0) {
                $noPrice[] = $name;
            }

            $lines[] = [
                'product_id' => $rawProductId,
                'name' => $name,
                'unit_id' => $unitId,
                'qty' => $lineQty,
                'price' => $price,
            ];
        }

        return response()->json([
            'lines' => $lines,
            'fully_in_stock' => array_values(array_unique($fullyInStock)),
            'no_price' => array_values(array_unique($noPrice)),
        ]);
    }

    private function restriction($tree_id, $tree4_code, $madin, $dain, $constant_number, $purchase_invoice, $node): Restriction
    {

        return Restriction::create(
            attributes: [
                'tree4_id' => $tree_id,
                'tree4_code' => $tree4_code,
                'madin' => $madin,
                'dain' => $dain,
                'date' => $purchase_invoice->invoice_date ?? today(),
                'node' => $node,
                'constant_number' => $constant_number,
                'type' => 2,
                'purchase_invoice_id' => $purchase_invoice->id,
                'user_id' => Auth::id(),
                'branch_id' => session('branch_id'),
            ],
        );   
    }


    public function search(Request $request): View|JsonResponse
    {
        $search = $request->input('search'); // استخدام الاسم في الطلب
        $stock_id = $request->stock_id ?? null;
        $type = $request->type;
        $products = Product::query();
        if ($stock_id != null) {
            $products = $products->whereHas('stocks', function ($q) use ($stock_id) {
                $q->where('stocks.id', $stock_id);
            });
        }

        $products = $products
            ->where(function ($query) use ($search) {
                $query->whereRaw('LOWER(name) LIKE ?', ['%' . strtolower($search) . '%'])->orWhere('barcode', $search);
            })
            ->where('category_id',1)
            ->with('units')
            ->whereStatus(1)
            ->get();
        // إذا لم يتم العثور على المنتج
        if (!$products->count() > 0) {
            return response()->json([
                'success' => false,
                'message' => 'هذا المنتج غير متوفر .',
            ]);
        }
        if ($stock_id != null) {
            foreach ($products as $product) {
                $product->qty = $product->convertQuantity($product->stocks()->where('stock_id', $stock_id)->first()->pivot->quantity);
                $product->quantity = $product->stocks()->where('stock_id', $stock_id)->first()->pivot->quantity;
            }
        }

        if ($type == 3) {
            return response()->json(['products' => $products]);
        }
        return view('sale.search', compact('products', 'stock_id', 'type'));
    }       

    public function print( $id)
    {
        $purchase_invoice=PurchaseInvoice::with('supplier','stock','currency')->find($id);
        // $branch = Branch::find(session('branch_id'));
        return view('purchase.print', compact('purchase_invoice'));
    }

    public function viewPrint( $id)
    {
         $purchase_invoice=PurchaseInvoice::with('supplier','stock','currency')->find($id);
        
        // $branch = Branch::find(session('branch_id'));
        return view('purchase.print_from_index', compact('purchase_invoice'));
    }       
}
