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
use App\Models\ProductStock;
use App\Models\SaleInvoice;
use App\Models\SaleReturnDetail;
use Illuminate\Http\Request;
use App\Models\SaleInvoiceReturn;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use App\Http\Requests\SaleInvoice\UpdateSaleInvoiceRequest;
use App\Http\Requests\SaleInvoiceReturn\StoreSaleInvoiceReturnRequest;

class SaleInvoiceReturnController extends Controller
{
    public function index()
    {
        $sale_invoice_returns = SaleInvoiceReturn::with(['saleInvoice', 'customer', 'currency'])
        ->where('branch_id', session('branch_id'))
        ->orderByDesc('id')->get();
        return view('sale_return.index', compact('sale_invoice_returns'));
    }
    public function create(Request $request): View
    {
        $results = [];
        $invoice_number=0;
        $invoice = SaleInvoiceReturn::latest()->first();
        if ($invoice != null) {
            $invoice_number = $invoice->invoice_number +1;
        } else {
            $invoice_number ++;
        }   
             
        $sale_invoice = null;
        $returnable_details = collect();
        $prefilled_product_ids = [];

        if ($request->filled('sale_invoice')) {
            $sale_invoice = SaleInvoice::where('branch_id', session('branch_id'))
                ->with('details.product.units')
                ->findOrFail($request->sale_invoice);

            $already_returned = SaleReturnDetail::whereIn(
                    'sale_invoice_return_id',
                    SaleInvoiceReturn::where('sale_invoice_id', $sale_invoice->id)->pluck('id')
                )
                ->select('product_id', 'unit_id', DB::raw('SUM(qty) as total_qty'))
                ->groupBy('product_id', 'unit_id')
                ->get()
                ->keyBy(fn ($detail) => $detail->product_id . '-' . $detail->unit_id);

            foreach ($sale_invoice->details as $detail) {
                $key = $detail->product_id . '-' . $detail->unit_id;
                $already_returned_qty = (int) ($already_returned->get($key)?->total_qty ?? 0);
                $remaining_qty = (int) $detail->qty - $already_returned_qty;

                if ($remaining_qty <= 0) {
                    continue;
                }

                $detail->remaining_qty = $remaining_qty;
                $returnable_details->push($detail);
                $prefilled_product_ids[] = $detail->product_id;
            }

            $prefilled_product_ids = array_values(array_unique($prefilled_product_ids));
        }

        $customers = Tree4::whereTree3_code(1205)->whereStatus(1)->get();
        $representatives = Tree4::where('tree3_code', '1206')->get();
        $customerRepresentativeMap = Customer::whereNotNull('tree4_id')
            ->whereNotNull('representative_id')
            ->pluck('representative_id', 'tree4_id');
        $stocks = Stock::statusActive()->get();
        $safes = Tree4::where('tree3_code', '1202')->get();
        $banks = Tree4::where('tree3_code', '1203')->get();

        //////////////////   get product has quantity   ////////////////////////
        $product_stocks = ProductStock::get();
        $product_ids=[];
        foreach ($product_stocks as  $value) {
            if (!in_array($value->product_id,$product_ids)) {
                array_push($product_ids,$value->product_id);
            }
        }
    
        // category_id = 2  منتج نهائى
        $products = Product::where('category_id',2)
        ->whereIn('id',$product_ids)
        ->with('stocks', 'units')->orderBy('id','desc')
        ->where('status', 1)->get();

         $products_array=[];
         foreach ($products as  $product) {
            // foreach ($product->stocks as  $value) {
            /// مبيعات + مشتريات
            $total_sader_from_product = StockDetail::where('product_id',$product->id)->sum('sader');
            $total_wared_to_product = StockDetail::where('product_id', $product->id)->sum('wared');
            $total = $total_wared_to_product - $total_sader_from_product;

                if(  $total >= 1){
                    $product['available'] = $total;
                    array_push($products_array, $product);
                // }
            }
         }
        //////////////////   get product has quantity   ////////////////////////

         $products = $products_array;       
    
        foreach ($banks as $bank) {
            $bank_no = Bank::where('name', $bank->tree4_name)->first();
            $bank->no_bank = $bank_no->no_bank;
        }
        $currencies = Currency::active()->orderBy('code')->get();
        $baseCurrency = Currency::base();

        return view('sale_return.create', compact('customers', 'representatives', 'invoice_number', 'stocks', 'safes', 'banks', 'products', 'sale_invoice', 'returnable_details', 'prefilled_product_ids', 'currencies', 'baseCurrency', 'customerRepresentativeMap'));
    }

    public function store(StoreSaleInvoiceReturnRequest $request): RedirectResponse
    {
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

        try {
            DB::beginTransaction();

            $sale_invoice = null;
            if ($request->filled('sale_invoice_id')) {
                $sale_invoice = SaleInvoice::where('branch_id', session('branch_id'))
                    ->with('details')
                    ->findOrFail($request->sale_invoice_id);

                $sold_quantities = $sale_invoice->details
                    ->groupBy(fn ($detail) => $detail->product_id . '-' . $detail->unit_id)
                    ->map(fn ($details) => $details->sum('qty'));

                $returned_quantities = SaleReturnDetail::whereIn(
                        'sale_invoice_return_id',
                        SaleInvoiceReturn::where('sale_invoice_id', $sale_invoice->id)->pluck('id')
                    )
                    ->select('product_id', 'unit_id', DB::raw('SUM(qty) as total_qty'))
                    ->groupBy('product_id', 'unit_id')
                    ->get()
                    ->keyBy(fn ($detail) => $detail->product_id . '-' . $detail->unit_id);

                foreach ($request->product_id as $index => $product_id) {
                    $unit_id = $request->unit_id[$index];
                    $key = $product_id . '-' . $unit_id;
                    $sold_qty = (int) ($sold_quantities->get($key) ?? 0);
                    $returned_qty = (int) ($returned_quantities->get($key)?->total_qty ?? 0);
                    $remaining_qty = $sold_qty - $returned_qty;

                    if ((int) $request->qty[$index] > $remaining_qty) {
                        $product = Product::find($product_id);
                        DB::rollBack();
                        return back()->withInput()->with('error', 'الكمية المرتجعة من المنتج ' . ($product->name ?? '') . ' أكبر من الكمية المتبقية في فاتورة المبيعات.');
                    }
                }
            }

            $invoice_status = $request->deferend_amount != '' ? 0 : 1;
            $sale_invoice_return = SaleInvoiceReturn::create(
                attributes: [
                    'customer_id' => $request->get('customer_id'),
                    'sale_invoice_id' => $request->get('sale_invoice_id'),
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

                if ($sale_invoice === null) {
                    $total_sader_from_product = StockDetail::where('product_id',$product_id)->sum('sader');
                    $total_wared_to_product = StockDetail::where('product_id', $product_id)->sum('wared');
                    $total = $total_wared_to_product - $total_sader_from_product;
                    $qty= $total + $request->bounce[$index];
                    if( $request->qty[$index] > $qty){

                        return back()->with('error', 'الكمية المدفوعة أكبر من الكمية الموجودة في المخزن.');
                    }
                }

                $sale_invoice_return->details()->create(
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
                    'type' => 3,
                    'sale_invoice_return_id' => $sale_invoice_return->id,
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
                    $productCard->document_number = $sale_invoice_return->invoice_number;
                    $productCard->product_id = $product->id;
                    $productCard->note = 'فاتورة مردودات مبيعات'; // وصف الحركة
                    $productCard->quantity_in = $qty; // الكمية الواردة
                    $productCard->quantity_out = 0; // لا يوجد صرف في هذه الحركة
                    $productCard->balance = $blance + $qty; // الرصيد بعد الحركة
                    $productCard->type = 4; // نوع الحركة (قاتورة مردودات مبيعات)
                    $productCard->save();
                }
            }

            $last_constant_number = Restriction::max('constant_number');
            $constant_number = $last_constant_number ? $last_constant_number + 1 : 1;

            $bayan ='صرف نظير مرتجع مبيعات';
            // يوجد عميل 
            if ( $request->customer_id != '') {
                $tree4_customer = Tree4::find($request->customer_id);
                $note ='فاتورة مبيعات بواسطة'.' '.$tree4_customer->tree4_name;

                // يوجد متبقي بالفاتورة
                if ($request->deferend_amount >= 1) {
                    Restriction::create([
                        'tree4_id' => $tree4_customer->id,
                        'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => 0,
                        'dain' => $request->deferend_amount,  //الحساب الدائن
                        'date' => $invoiceDate,
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'type' => 3,
                        'sale_invoice_return_id' => $sale_invoice_return->id,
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
                        'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => 0,  
                        'dain' => $total,  // الحساب  الدائن
                        'date' => $invoiceDate,
                        'node' => $bayan,
                        'constant_number' => $constant_number,
                        'type' => 3,
                        'sale_invoice_return_id' => $sale_invoice_return->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);  

                    // المدفوع بالبنك 
                    $tree4 = Tree4::find($request->bank_name);
                    $total = $request->bank_amount_total;

                    Restriction::create([
                        'tree4_id' => $tree4->id,
                        'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => 0,  
                        'dain' => $total, // الحساب الدائن
                        'date' => $invoiceDate,
                        'node' => $bayan,
                        'constant_number' => $constant_number,
                        'type' => 3,
                        'sale_invoice_return_id' => $sale_invoice_return->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]); 

                }else if ($request->cash_amount_total == '' && $request->bank_amount_total != '') {
                    // المدفوع بالبنك 
                    
                    $tree4 = Tree4::find($request->bank_name);
                    $total = $request->bank_amount_total;

                    Restriction::create([
                        'tree4_id' => $tree4->id,
                        'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => 0,  
                        'dain' => $total,  // الحساب الدائن
                        'date' => $invoiceDate,
                        'node' => $bayan,
                        'constant_number' => $constant_number,
                        'type' => 3,
                        'sale_invoice_return_id' => $sale_invoice_return->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);   
                                    

                }else if ($request->cash_amount_total != '' && $request->bank_amount_total == '') {
                    // مدفوع كاش
                    $tree4 = Tree4::find($request->cash_name);
                    $total = $request->cash_amount_total;

                    Restriction::create([
                        'tree4_id' => $tree4->id,
                        'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => 0,  
                        'dain' => $total, // الحساب الدائن
                        'date' => $invoiceDate,
                        'node' => $bayan,
                        'constant_number' => $constant_number,
                        'type' => 3,
                        'sale_invoice_return_id' => $sale_invoice_return->id,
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
                        // 'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => 0,
                        'dain' => $total,  // الحساب الدائن
                        'date' => $invoiceDate,
                        'node' => $bayan,
                        'constant_number' => $constant_number,
                        'type' => 3,
                        'sale_invoice_return_id' => $sale_invoice_return->id,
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
                        // 'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => 0,  
                        'dain' => $total, // الحساب الدائن
                        'date' => $invoiceDate,
                        'node' => $bayan,
                        'constant_number' => $constant_number,
                        'type' => 3,
                        'sale_invoice_return_id' => $sale_invoice_return->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);  
                }
               
            }else if($request->customer_id == '' && $request->dedeferend_amountf >= 1){
                // يوجد عميل 
                return back()->with('error', ' يوجد اجل العميل مطلوب!');
            }            
 

            // if (($request->cash_amount_total != '' || $request->bank_amount_total != '') && $request->customer_id == null) {
            //     if ($request->cash_amount_total != '') {
            //         $tree4 = Tree4::find($request->cash_name);

            //         $this->restriction(3, 420100001, 0, $request->cash_amount_total, $constant_number, $sale_invoice_return, 'فاتورة مبيعات تم الدفع عن طريق الكاش');
            //         $this->restriction($tree4->id, $tree4->tree4_code, $request->cash_amount_total, 0, $constant_number, $sale_invoice_return, 'فاتورة مبيعات تم الدفع عن طريق الكاش');
            //     }

            //     if ($request->bank_amount_total != '') {
            //         $tree4 = Tree4::find($request->bank_name);

            //         $this->restriction(3, 420100001, 0, $request->bank_amount_total, $constant_number, $sale_invoice_return, 'فاتورة مبيعات تم الدفع عن طريق البنك');
            //         $this->restriction($tree4->id, $tree4->tree4_code, $request->bank_amount_total, 0, $constant_number, $sale_invoice_return, 'فاتورة مبيعات تم الدفع عن طريق البنك');
            //     }
            // } elseif (($request->cash_amount_total != '' || $request->bank_amount_total != '') && $request->customer_id != '') {
            //     $tree4_customer = Tree4::find($request->customer_id);
            //     $this->restriction($tree4_customer->id, $tree4_customer->tree4_code, $request->total, 0, $constant_number, $sale_invoice_return, 'فاتورة مبيعات عن طريق عميل');
            //     $this->restriction(3, 420100001, 0, $request->total, $constant_number, $sale_invoice_return, 'فاتورة مبيعات عن طريق عميل');

            //     if ($request->cash_amount_total != '') {
            //         $tree4 = Tree4::find($request->cash_name);

            //         $this->restriction($tree4->id, $tree4->tree4_code, $request->cash_amount_total, 0, $constant_number, $sale_invoice_return, 'فاتورة مبيعات تم الدفع بالكاش عن طريق عميل');
            //         $this->restriction($tree4_customer->id, $tree4_customer->tree4_code, 0, $request->cash_amount_total, $constant_number, $sale_invoice_return, 'فاتورة مبيعات تم الدفع بالكاش عن طريق عميل');
            //     }
            //     if ($request->bank_amount_total != '') {
            //         $tree4 = Tree4::find($request->bank_name);

            //         $this->restriction($tree4->id, $tree4->tree4_code, $request->bank_amount_total, 0, $constant_number, $sale_invoice_return, 'فاتورة مبيعات تم الدفع بالبنك عن طريق عميل');
            //         $this->restriction($tree4_customer->id, $tree4_customer->tree4_code, 0, $request->bank_amount_total, $constant_number, $sale_invoice_return, 'فاتورة مبيعات تم الدفع بالبنك عن طريق عميل');
            //     }
            // }

            // if (($request->cash_amount_total == '' || $request->bank_amount_total == '') && $request->deferend_amount != 0.0) {
            //     $tree4_customer = Tree4::find($request->customer_id);

            //     $this->restriction($tree4_customer->id, $tree4_customer->tree4_code, $request->total, 0, $constant_number, $sale_invoice_return, 'فاتورة مبيعات عن طريق الاجل ');
            //     $this->restriction(3, 420100001, 0, $request->total, $constant_number, $sale_invoice_return, 'فاتورة مبيعات عن طريق الاجل ');
            // }

            Restriction::stampCurrency('sale_invoice_return_id', $sale_invoice_return->id, $currencyId, (string) $rate, $usdRate);

            DB::commit();

            if ($request->invoice_save_type == null) {
                # حفظ و طباعة مباشر
                return redirect()->route('salereturn-invoice-print', $sale_invoice_return);
            } else {
                #   حفظ و معاينه
                return redirect()->route('salereturn-invoice-print-from', $sale_invoice_return);
            }                 

            // return back()->with('success_created', 'Product created successfully.');
        } catch (\Exception $exception) {
            DB::rollback();
            return redirect()
                ->route('sale_invoice_return.create')
                ->withErrors(['error' => $exception->getMessage()])
                ->withInput();
        }
    }

    public function edit(SaleInvoiceReturn $sale_invoice_return): View
    {
        $customers = Tree4::whereTree3_code(1205)->whereStatus(1)->get();
        $stocks = Stock::statusActive()->get();
        $representatives = Tree4::where('tree3_code', '1206')->get();
        $safes = Tree4::where('tree3_code', '1202')->get();
        $banks = Tree4::where('tree3_code', '1203')->get();
        
        //////////////////   get product has quantity   ////////////////////////
        $product_stocks = ProductStock::get();
        $product_ids=[];
        foreach ($product_stocks as  $value) {
            if ($value->quantity >= 1) {
                array_push($product_ids,$value->product_id);
            }
        }
      
        // category_id = 2  منتج نهائى
        $products = Product::where('category_id',2)
        ->whereIn('id',$product_ids)
        ->with('stocks', 'units')->orderBy('id','desc')
        ->where('status', 1)->get();
       
         $products_array=[];
         foreach ($products as  $product) {
            foreach ($product->stocks as  $value) {
                if($value->pivot->quantity >= 1){
                    array_push($products_array, $product);
                }
            }
         }
        //////////////////   get product has quantity   ////////////////////////       
       

        foreach ($banks as $bank) {
            $bank_no = Bank::where('name', $bank->tree4_name)->first();
            $bank->no_bank = $bank_no->no_bank;
        }
        $currencies = Currency::active()->orderBy('code')->get();
        $baseCurrency = Currency::base();

        return view('sale_return.edit', compact('sale_invoice_return', 'customers', 'stocks', 'representatives', 'safes', 'banks', 'products', 'currencies', 'baseCurrency'));
    }

    public function update(UpdateSaleInvoiceRequest $request, SaleInvoiceReturn $sale_invoice_return): RedirectResponse
    {
        $baseCurrency = Currency::base();
        $oldCurrencyId = $sale_invoice_return->currency_id;
        $oldInvoiceDate = $sale_invoice_return->invoice_date ? Carbon::parse($sale_invoice_return->invoice_date)->toDateString() : null;
        $oldRate = $sale_invoice_return->exchange_rate;
        $oldUsdRate = $sale_invoice_return->usd_rate;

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

        // try {
            DB::beginTransaction();
            $invoice_status = $request->deferend_amount != '' ? 0 : 1;
            $sale_return_details = $sale_invoice_return->details;
            $old_sale_id = $sale_invoice_return->id;

            $sale_invoice_return->delete();
            $sale_invoice_return = SaleInvoiceReturn::create(
                attributes: [
                    'customer_id' => $request->get('customer_id'),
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
                    'user_id' => Auth::id(),
                    'branch_id' => session('branch_id'),
                    'base_currency_id' => $baseCurrency?->id,
                    'currency_id' => $currencyId,
                    'exchange_rate' => $rate,
                    'usd_rate' => $usdRate,
                    'total_original' => $totalOriginal,
                ],
            );

            foreach ($request->product_id as $index => $product_id) {

            $total_sader_from_product = StockDetail::where('product_id',$product_id)->sum('sader');
            $total_wared_to_product = StockDetail::where('product_id', $product_id)->sum('wared');
            $total = $total_wared_to_product - $total_sader_from_product;
            $qty= $total + $request->bounce[$index];
                if( $request->qty[$index] > $qty){
           
                    return back()->with('error', 'الكمية المدفوعة أكبر من الكمية الموجودة في المخزن.');
                }  

                foreach ($sale_return_details as $item) {
                    if ($item->product_id == $product_id) {
                        $product = Product::with('stocks', 'units')->find($item->product_id);
                        $product_unit = $product->units()->where('unit_id', $item->unit_id)->first();
                        $producStock = $product->stocks()->where('stock_id', $sale_invoice_return->stock_id)->first();
                        $qty = $item->qty * $product_unit->pivot->conversion_factor;
                        $newQuantity = $producStock->pivot->quantity - $qty;
                        $product->stocks()->syncWithoutDetaching([
                            $sale_invoice_return->stock_id => ['quantity' => $newQuantity],
                        ]);
                    }
                }

                $sale_invoice_return->details()->create(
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
                    'type' => 3,
                    'sale_invoice_return_id' => $sale_invoice_return->id,
                ]);

                if ($productStock) {
                    $productCard = ProductCard::where('product_id', $product->id)->where('document_number', $sale_invoice_return->invoice_number)->latest()->first();
                    $lastProductCard = ProductCard::where('product_id', $product->id)->where('type', 4)->latest()->first();
                    $qtyCard = $productCard->quantity_in ?? 0;
                    $blance = $lastProductCard->balance ?? 0;
                    $newQuantity = $blance + $qty - $qtyCard;
                    $product->stocks()->syncWithoutDetaching([
                        $request->stock_id => ['quantity' => $newQuantity],
                    ]);

                    $productCard = new ProductCard(); // تأكد من موديل ProductCard
                    $productCard->document_number = $sale_invoice_return->invoice_number;
                    $productCard->product_id = $product->id;
                    $productCard->note = 'تعديل على فاتورة مردودات مبيعات'; // وصف الحركة
                    $productCard->quantity_in = $qty; // الكمية الواردة
                    $productCard->quantity_out = 0; // لا يوجد صرف في هذه الحركة
                    $productCard->balance = $blance + $qty - $qtyCard; // الرصيد بعد الحركة
                    $productCard->type = 4; // نوع الحركة (قاتورة مردودات مبيعات)
                    $productCard->save();
                }
            }

            Restriction::where('sale_invoice_id',$old_sale_id)->delete();

            $last_constant_number = Restriction::max('constant_number');
            $constant_number = $last_constant_number ? $last_constant_number + 1 : 1;
            $bayan ='صرف نظير مرتجع مبيعات';
            // يوجد عميل 
            if ( $request->customer_id != '') {
                $tree4_customer = Tree4::find($request->customer_id);
                $note ='فاتورة مبيعات بواسطة'.' '.$tree4_customer->tree4_name;

                // يوجد متبقي بالفاتورة
                if ($request->deferend_amount >= 1) {
                    Restriction::create([
                        'tree4_id' => $tree4_customer->id,
                        'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => 0,
                        'dain' => $request->deferend_amount,  //الحساب الدائن
                        'date' => $invoiceDate,
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'type' => 3,
                        'sale_invoice_return_id' => $sale_invoice_return->id,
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
                        'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => 0,  
                        'dain' => $total,  // الحساب  الدائن
                        'date' => $invoiceDate,
                        'node' => $bayan,
                        'constant_number' => $constant_number,
                        'type' => 3,
                        'sale_invoice_return_id' => $sale_invoice_return->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);  

                    // المدفوع بالبنك 
                    $tree4 = Tree4::find($request->bank_name);
                    $total = $request->bank_amount_total;

                    Restriction::create([
                        'tree4_id' => $tree4->id,
                        'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => 0,  
                        'dain' => $total, // الحساب الدائن
                        'date' => $invoiceDate,
                        'node' => $bayan,
                        'constant_number' => $constant_number,
                        'type' => 3,
                        'sale_invoice_return_id' => $sale_invoice_return->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]); 

                }else if ($request->cash_amount_total == '' && $request->bank_amount_total != '') {
                    // المدفوع بالبنك 
                    
                    $tree4 = Tree4::find($request->bank_name);
                    $total = $request->bank_amount_total;

                    Restriction::create([
                        'tree4_id' => $tree4->id,
                        'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => 0,  
                        'dain' => $total,  // الحساب الدائن
                        'date' => $invoiceDate,
                        'node' => $bayan,
                        'constant_number' => $constant_number,
                        'type' => 3,
                        'sale_invoice_return_id' => $sale_invoice_return->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);   
                                    

                }else if ($request->cash_amount_total != '' && $request->bank_amount_total == '') {
                    // مدفوع كاش
                    $tree4 = Tree4::find($request->cash_name);
                    $total = $request->cash_amount_total;

                    Restriction::create([
                        'tree4_id' => $tree4->id,
                        'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => 0,  
                        'dain' => $total, // الحساب الدائن
                        'date' => $invoiceDate,
                        'node' => $bayan,
                        'constant_number' => $constant_number,
                        'type' => 3,
                        'sale_invoice_return_id' => $sale_invoice_return->id,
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
                        // 'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => 0,
                        'dain' => $total,  // الحساب الدائن
                        'date' => $invoiceDate,
                        'node' => $bayan,
                        'constant_number' => $constant_number,
                        'type' => 3,
                        'sale_invoice_return_id' => $sale_invoice_return->id,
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
                        // 'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => 0,  
                        'dain' => $total, // الحساب الدائن
                        'date' => $invoiceDate,
                        'node' => $bayan,
                        'constant_number' => $constant_number,
                        'type' => 3,
                        'sale_invoice_return_id' => $sale_invoice_return->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);  
                }
               
            }else if($request->customer_id == '' && $request->dedeferend_amountf >= 1){
                // يوجد عميل 
                return back()->with('error', ' يوجد اجل العميل مطلوب!');
            }          


            // if (($request->cash_amount_total != '' || $request->bank_amount_total != '') && $request->customer_id == null) {
            //     if ($request->cash_amount_total != '') {
            //         $tree4 = Tree4::find($request->cash_name);

            //         $this->restriction(3, 420100001, 0, $request->cash_amount_total, $constant_number, $sale_invoice_return, 'فاتورة مبيعات تم الدفع عن طريق الكاش');
            //         $this->restriction($tree4->id, $tree4->tree4_code, $request->cash_amount_total, 0, $constant_number, $sale_invoice_return, 'فاتورة مبيعات تم الدفع عن طريق الكاش');
            //     }

            //     if ($request->bank_amount_total != '') {
            //         $tree4 = Tree4::find($request->bank_name);

            //         $this->restriction(3, 420100001, 0, $request->bank_amount_total, $constant_number, $sale_invoice_return, 'فاتورة مبيعات تم الدفع عن طريق البنك');
            //         $this->restriction($tree4->id, $tree4->tree4_code, $request->bank_amount_total, 0, $constant_number, $sale_invoice_return, 'فاتورة مبيعات تم الدفع عن طريق البنك');
            //     }

            // } elseif (($request->cash_amount_total != '' || $request->bank_amount_total != '') && $request->customer_id != '') {
            //     $tree4_customer = Tree4::find($request->customer_id);
            //     $this->restriction($tree4_customer->id, $tree4_customer->tree4_code, $request->total, 0, $constant_number, $sale_invoice_return, 'فاتورة مبيعات عن طريق عميل');
            //     $this->restriction(3, 420100001, 0, $request->total, $constant_number, $sale_invoice_return, 'فاتورة مبيعات عن طريق عميل');

            //     if ($request->cash_amount_total != '') {
            //         $tree4 = Tree4::find($request->cash_name);

            //         $this->restriction($tree4->id, $tree4->tree4_code, $request->cash_amount_total, 0, $constant_number, $sale_invoice_return, 'فاتورة مبيعات تم الدفع بالكاش عن طريق عميل');
            //         $this->restriction($tree4_customer->id, $tree4_customer->tree4_code, 0, $request->cash_amount_total, $constant_number, $sale_invoice_return, 'فاتورة مبيعات تم الدفع بالكاش عن طريق عميل');
            //     }
            //     if ($request->bank_amount_total != '') {
            //         $tree4 = Tree4::find($request->bank_name);

            //         $this->restriction($tree4->id, $tree4->tree4_code, $request->bank_amount_total, 0, $constant_number, $sale_invoice_return, 'فاتورة مبيعات تم الدفع بالبنك عن طريق عميل');
            //         $this->restriction($tree4_customer->id, $tree4_customer->tree4_code, 0, $request->bank_amount_total, $constant_number, $sale_invoice_return, 'فاتورة مبيعات تم الدفع بالبنك عن طريق عميل');
            //     }
            // }

            // if (($request->cash_amount_total == '' || $request->bank_amount_total == '') && $request->deferend_amount != 0.0) {
            //     $tree4_customer = Tree4::find($request->customer_id);

            //     $this->restriction($tree4_customer->id, $tree4_customer->tree4_code, $request->total, 0, $constant_number, $sale_invoice_return, 'فاتورة مبيعات عن طريق الاجل ');
            //     $this->restriction(3, 420100001, 0, $request->total, $constant_number, $sale_invoice_return, 'فاتورة مبيعات عن طريق الاجل ');
            // }

            Restriction::stampCurrency('sale_invoice_return_id', $sale_invoice_return->id, $currencyId, (string) $rate, $usdRate);

            DB::commit();

            if ($request->invoice_save_type == null) {
                # حفظ و طباعة مباشر
                return redirect()->route('salereturn-invoice-print', $sale_invoice_return);
            } else {
                #   حفظ و معاينه
                return redirect()->route('salereturn-invoice-print-from', $sale_invoice_return);
            }                     

            // return redirect()->route('sale_invoice_return.index')->with('success_created', 'Product created successfully.');
        // } catch (\Exception $exception) {
        //     DB::rollback();
        //     return back()
        //         ->withErrors(['error' => $exception->getMessage()])
        //         ->withInput();
        // }
    }

    public function destroy(SaleInvoiceReturn $sale_invoice_return): RedirectResponse
    {
        foreach ($sale_invoice_return->details as $item) {
            $product = Product::with('stocks', 'units')->find($item->product_id);
            $product_unit = $product->units()->where('unit_id', $item->unit_id)->first();
            $producStock = $product->stocks()->where('stock_id', $sale_invoice_return->stock_id)->first();
            $qty = ($item->qty + $item->bounce) * $product_unit->pivot->conversion_factor;
            $newQuantity = $producStock->pivot->quantity - $qty;
            $lastProductCard = ProductCard::where('product_id', $product->id)->latest()->first();
            $blance = $lastProductCard->balance ?? 0;
            $productCard = new ProductCard(); // تأكد من موديل ProductCard
            $productCard->document_number = $sale_invoice_return->invoice_number;
            $productCard->product_id = $product->id;
            $productCard->note = 'حذف فاتورة مردودات مبيعات'; // وصف الحركة
            $productCard->quantity_in = 0; // الكمية الواردة
            $productCard->quantity_out = $qty; // لا يوجد صرف في هذه الحركة
            $productCard->balance = $blance - $qty; // الرصيد بعد الحركة
            $productCard->type = 4; // نوع الحركة (قاتورة مردودات)
            $productCard->save();
            $product->stocks()->syncWithoutDetaching([
                $sale_invoice_return->stock_id => ['quantity' => $newQuantity],
            ]);
        }

        $sale_invoice_return->delete();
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
            $productCard->note = 'حذف فاتورة مردودات مبيعات'; // وصف الحركة
            $productCard->quantity_in = 0; // الكمية الواردة
            $productCard->quantity_out = $qty; // لا يوجد صرف في هذه الحركة
            $productCard->balance = $blance - $qty; // الرصيد بعد الحركة
            $productCard->type = 4; // نوع الحركة (قاتورة مردود مبيعات)
            $productCard->save();
            $newQuantity = $productStock->pivot->quantity - $qty;
            $productqty->stocks()->syncWithoutDetaching([
                $request->stock_id => ['quantity' => $newQuantity],
            ]);
        }

        return response()->json(['success' => true, 'message' => 'تم تحديث الكمية بنجاح']);
    }

    private function restriction($tree_id, $tree4_code,$dain, $madin, $constant_number, $sale_invoice_return, $node): Restriction
    {
        return Restriction::create(
            attributes: [
                'tree4_id' => $tree_id,
                'tree4_code' => $tree4_code,
                'madin' => $madin,
                'dain' => $dain,
                'date' => $sale_invoice_return->invoice_date ?? today(),
                'node' => $node,
                'constant_number' => $constant_number,
                'type' => 3,
                'sale_invoice_return_id' => $sale_invoice_return->id,
                'branch_id' => session('branch_id'),
                'user_id' => Auth::id(),
            ],
        );
    }

    public function print(SaleInvoiceReturn $sale_invoice_return)
    {
        $sale_invoice_return->load('currency');
        // $branch = Branch::find(session('branch_id'));
        // dd($sale_invoice);
        return view('sale_return/print', compact('sale_invoice_return'));
    }

    public function viewPrint(SaleInvoiceReturn $sale_invoice)
    {
        $sale_invoice->load('currency');

        // $branch = Branch::find(session('branch_id'));
        return view('sale_return/print_from_index', compact('sale_invoice'));
    }     
}
