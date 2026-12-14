<?php

namespace App\Http\Controllers;

use Mpdf\Mpdf;
use App\Models\Bank;
use App\Models\Currency;
use App\Models\ExchangeRate;
use App\Models\Stock;
use App\Models\Tree4;
use App\Models\Branch;
use Carbon\Carbon;
use App\Models\Product;
use Illuminate\View\View;
use App\Models\ProductCard;
use App\Models\Restriction;
use App\Models\SaleInvoice;
use App\Models\StockDetail;
use App\Models\ProductStock;
use Illuminate\Http\Request;
use App\Models\ProductStocks;
use App\Models\SaleInvoiceDetail;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use App\Http\Requests\SaleInvoice\StoreSaleInvoiceRequest;
use App\Http\Requests\SaleInvoice\UpdateSaleInvoiceRequest;

class SaleInvoiceContoller extends Controller
{
    public function index(): View
    {
        $sale_invoices = SaleInvoice::with(['customer', 'currency'])->withCount('returns')
        ->where('branch_id', session('branch_id'))
        ->where('entag_ERF_id','=',null)
        ->orderBy('id', 'DESC')->get();
        return view('sale.index', compact('sale_invoices'));
    }

    public function create(): View
    {
        $results = [];
        $invoice_number=0;
        $invoice = SaleInvoice::where('entag_ERF_id','=',null)->latest()->first();
        if ($invoice != null) {
            $invoice_number = $invoice->invoice_number +1;
        } else {
            $invoice_number ++;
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

        return view('sale.create', compact('customers', 'representatives', 'invoice_number',
        'stocks', 'safes', 'banks', 'products', 'currencies', 'baseCurrency', 'customerRepresentativeMap'));
    }

    public function store(StoreSaleInvoiceRequest $request): View|RedirectResponse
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
        //////////////////   get product has quantity   ////////////////////////

        // try {
            DB::beginTransaction();
            $invoice_status = $request->deferend_amount != '0.00' ? 0 : 1;
            $sale_invoice = SaleInvoice::create(
                attributes: [
                    'customer_id' => $request->get('customer_id'),
                    'recipient_name' => $request->get('recipient_name'),
                    'representative_id' => $request->get('representative_id'),
                    'invoice_number' => $request->get('invoice_number'),
                    'stock_id' => $request->get('stock_id'),
                    'invoice_date' => $request->get('invoice_date'),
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
                    'deferend_amount' => $request->get('deferend_amount'),
                    'process_no' => $request->get('process_no'),
                    'invoice_status' => $invoice_status,
                    'branch_id' => session('branch_id') ?? '',
                    'user_id' => Auth::id(),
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
            $qty= $total;
            $out_qty = $request->bounce[$index] +$request->qty[$index];

            if( $out_qty > $qty){
                return back()->with('error', 'الكمية المدفوعة أكبر من الكمية الموجودة في المخزن.');
            }                     

                $sale_invoice->details()->create(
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
                    'type' => 1,
                    'sale_invoice_id' => $sale_invoice->id,
                ]);

                if ($productStock) {
                    $productCard =
                        ProductCard::where('product_id', $product->id) // تأكد من استخدام product_id بدلاً من prodcut_id
                            ->latest()
                            ->first() ?? null;

                    $blance = $productCard->balance ?? 0;
                    $newQuantity = $productStock->pivot->quantity - $qty;
                    $product->stocks()->syncWithoutDetaching([
                        $request->stock_id => ['quantity' => $newQuantity],
                    ]);

                    $productCard = new ProductCard(); // تأكد من موديل ProductCard
                    $productCard->document_number = $sale_invoice->invoice_number;
                    $productCard->product_id = $product->id;
                    $productCard->note = 'فاتورة مبيعات'; // وصف الحركة
                    $productCard->quantity_in = 0; // الكمية الواردة
                    $productCard->quantity_out = $qty; // لا يوجد صرف في هذه الحركة
                    $productCard->balance = $blance - $qty; // الرصيد بعد الحركة
                    $productCard->type = 2; // نوع الحركة (قاتورة مبيعات)
                    $productCard->save();
                }
            }

            $last_constant_number = Restriction::max('constant_number');
            $constant_number = $last_constant_number ? $last_constant_number + 1 : 1;
            
            // يوجد عميل 
            if ( $request->customer_id != '') {
                $tree4_customer = Tree4::find($request->customer_id);
                $note ='فاتورة مبيعات بواسطة'.' '.$tree4_customer->tree4_name;

                // يوجد متبقي بالفاتورة
                if ($request->deferend_amount >= 1) {
                    Restriction::create([
                        'tree4_id' => $tree4_customer->id,
                        'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => $request->deferend_amount,
                        'dain' => 0,
                        'date' => $invoiceDate,
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'type' => 1,
                        'sale_invoice_id' => $sale_invoice->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);                    
                }                 

                if ($request->cash_amount_total !='' && $request->bank_amount_total != '') {
                    // مدفوع كاش
                    $bayan ='تحصيل إيراد مبيعات';
                    $tree4 = Tree4::find($request->cash_name);
                    $total = $request->cash_amount_total;

                    Restriction::create([
                        'tree4_id' => $tree4->id,
                        'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => $total,  // الحساب المدين
                        'dain' => 0, 
                        'date' => $invoiceDate,
                        'node' => $bayan,
                        'constant_number' => $constant_number,
                        'type' => 1,
                        'sale_invoice_id' => $sale_invoice->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);  

                    // المدفوع بالبنك 
                    $tree4 = Tree4::find($request->bank_name);
                    $total = $request->bank_amount_total;

                    Restriction::create([
                        'tree4_id' => $tree4->id,
                        'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => $total,  // الحساب المدين
                        'dain' => 0, 
                        'date' => $invoiceDate,
                        'node' => $bayan,
                        'constant_number' => $constant_number,
                        'type' => 1,
                        'sale_invoice_id' => $sale_invoice->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]); 

                }else if ($request->cash_amount_total == '' && $request->bank_amount_total != '') {
                    // المدفوع بالبنك 
                    $bayan ='تحصيل إيراد مبيعات';
                    $tree4 = Tree4::find($request->bank_name);
                    $total = $request->bank_amount_total;

                    Restriction::create([
                        'tree4_id' => $tree4->id,
                        'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => $total,  // الحساب المدين
                        'dain' => 0, 
                        'date' => $invoiceDate,
                        'node' => $bayan,
                        'constant_number' => $constant_number,
                        'type' => 1,
                        'sale_invoice_id' => $sale_invoice->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);   
                                    

                }else if ($request->cash_amount_total != '' && $request->bank_amount_total == '') {
                    // مدفوع كاش
                    $bayan ='تحصيل إيراد مبيعات';
                    $tree4 = Tree4::find($request->cash_name);
                    $total = $request->cash_amount_total;

                    Restriction::create([
                        'tree4_id' => $tree4->id,
                        'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => $total,  // الحساب المدين
                        'dain' => 0, 
                        'date' => $invoiceDate,
                        'node' => $bayan,
                        'constant_number' => $constant_number,
                        'type' => 1,
                        'sale_invoice_id' => $sale_invoice->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);  

                }else if($request->cash_amount_total == '' && $request->bank_amount_total == ''){             
                }                    
            }else if($request->customer_id == '' && $request->dedeferend_amountf <= 0){
                if ($request->cash_amount_total != ''){
                    // مدفوع كاش
                    $bayan ='تحصيل إيراد مبيعات';
                    $total = $request->cash_amount_total;
                    $tree4 = Tree4::find($request->cash_name);

                    Restriction::create([
                        'tree4_id' => $tree4->id,
                        // 'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => $total,  // الحساب المدين
                        'dain' => 0, 
                        'date' => $invoiceDate,
                        'node' => $bayan,
                        'constant_number' => $constant_number,
                        'type' => 1,
                        'sale_invoice_id' => $sale_invoice->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);  
                }

                if ($request->cash_amount_total != ''){
                    // مدفوع كاش
                    $bayan ='تحصيل إيراد مبيعات';
                    $total = $request->cash_amount_total;
                    $tree4 = Tree4::find($request->bank_name);

                    Restriction::create([
                        'tree4_id' => $tree4->id,
                        // 'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => $total,  // الحساب المدين
                        'dain' => 0, 
                        'date' => $invoiceDate,
                        'node' => $bayan,
                        'constant_number' => $constant_number,
                        'type' => 1,
                        'sale_invoice_id' => $sale_invoice->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);  
                }
               
            }else if($request->customer_id == '' && $request->dedeferend_amountf >= 1){
                // يوجد عميل 
                return back()->with('error', ' يوجد اجل العميل مطلوب!');
            }

            Restriction::stampCurrency('sale_invoice_id', $sale_invoice->id, $currencyId, (string) $rate, $usdRate);

            DB::commit();

            if ($request->invoice_save_type == null) {
                # حفظ و طباعة مباشر
                return redirect()->route('sale_invoice.print', $sale_invoice);
            } else {
                #   حفظ و معاينه
                return redirect()->route('sale-invoice-print-from', $sale_invoice);
            }                   

            // return redirect()->route('sale_invoice.print', $sale_invoice);
        // } catch (\Exception $exception) {
        //     DB::rollback();
        //     return redirect()
        //         ->route('sale_invoice.create')
        //         ->withErrors(['error' => $exception->getMessage()])
        //         ->withInput();
        // }
    }

    // public function print(SaleInvoice $sale_invoice)
    // {
    //     $branch = Branch::find(session('branch_id'));
    //     return view('sale.print', compact('sale_invoice','branch'));
    // }

    public function edit(SaleInvoice $sale_invoice): View
    {
        $customers = Tree4::whereTree3_code(1205)->whereStatus(1)->get();
        $stocks = Stock::statusActive()->get();
        $representatives = Tree4::where('tree3_code', '1206')->get();
        $customerRepresentativeMap = Customer::whereNotNull('tree4_id')
            ->whereNotNull('representative_id')
            ->pluck('representative_id', 'tree4_id');
        $safes = Tree4::where('tree3_code', '1202')->get();
        $banks = Tree4::where('tree3_code', '1203')->get();
        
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
        ->with('stocks', 'units')->inRandomOrder()
        ->where('status', 1)->get();        
        
        foreach ($banks as $bank) {
            $bank_no = Bank::where('name', $bank->tree4_name)->first();
            $bank->no_bank = $bank_no->no_bank;
        }

        $currencies = Currency::active()->orderBy('code')->get();
        $baseCurrency = Currency::base();

        return view('sale.edit', compact('sale_invoice', 'customers', 'representatives', 'customerRepresentativeMap', 'stocks', 'safes', 'banks', 'products', 'currencies', 'baseCurrency'));
    }

    public function update(UpdateSaleInvoiceRequest $request, SaleInvoice $sale_invoice): RedirectResponse
    {
        $baseCurrency = Currency::base();
        $oldCurrencyId = $sale_invoice->currency_id;
        $oldInvoiceDate = $sale_invoice->invoice_date ? Carbon::parse($sale_invoice->invoice_date)->toDateString() : null;
        $oldRate = $sale_invoice->exchange_rate;
        $oldUsdRate = $sale_invoice->usd_rate;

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
            $invoice_status = $request->deferend_amount != '0.00' ? 0 : 1;
            $sale = $sale_invoice->details;
            $old_sale_id = $sale_invoice->id;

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

            /////// delete main purchase_invoice_return /////////
            $sale_invoice->delete(); 

            StockDetail::where('sale_invoice_id', $sale_invoice->id)->delete();

            $sale_invoice = SaleInvoice::create(
                attributes: [
                    'customer_id' => $request->get('customer_id'),
                    'recipient_name' => $request->get('recipient_name'),
                    'representative_id' => $request->get('representative_id'),
                    'invoice_number' => $request->get('invoice_number'),
                    'stock_id' => $request->get('stock_id'),
                    'invoice_date' => $request->get('invoice_date'),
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
                    'deferend_amount' => $request->get('deferend_amount'),
                    'process_no' => $request->get('process_no'),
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

            $total_sader_from_product = StockDetail::where('product_id',$product_id)->sum('sader');
            $total_wared_to_product = StockDetail::where('product_id', $product_id)->sum('wared');
            $total = $total_wared_to_product - $total_sader_from_product;
            $qty= $total;
            $out_qty = $request->bounce[$index] +$request->qty[$index];
            if( $out_qty > $qty){
                return back()->with('error', 'الكمية المدفوعة أكبر من الكمية الموجودة في المخزن.');
            }  

                foreach ($sale as $item) {
                    if ($item->product_id == $product_id) {
                        $product = Product::with('stocks', 'units')->find($item->product_id);
                        $product_unit = $product->units()->where('unit_id', $item->unit_id)->first();
                        $producStock = $product->stocks()->where('stock_id', $sale_invoice->stock_id)->first();
                        $qty = $item->qty * $product_unit->pivot->conversion_factor;
                        $newQuantity = $producStock->pivot->quantity + $qty;
                        $product->stocks()->syncWithoutDetaching([
                            $sale_invoice->stock_id => ['quantity' => $newQuantity],
                        ]);
                    }
                }

                $sale_invoice->details()->create(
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
                    'type' => 1,
                    'sale_invoice_id' => $sale_invoice->id,
                ]);

                if ($productStock) {
                    $productCard = ProductCard::where('product_id', $product->id)->where('type', 2)->where('document_number', $sale_invoice->invoice_number)->latest()->first() ?? null;
                    $lastProductCard = ProductCard::where('product_id', $product->id)->latest()->first() ?? null;
                    $qtyCard = $productCard->quantity_out ?? 0;
                    $blance = $lastProductCard->balance ?? 0;
                    $newQuantity = $blance - $qty + $qtyCard;
                    $product->stocks()->syncWithoutDetaching([
                        $request->stock_id => ['quantity' => $newQuantity],
                    ]);
                    $productCard = new ProductCard(); // تأكد من موديل ProductCard
                    $productCard->document_number = $sale_invoice->invoice_number;
                    $productCard->product_id = $product->id;
                    $productCard->note = 'تعديل على فاتورة مبيعات'; // وصف الحركة
                    $productCard->quantity_in = 0; // الكمية الواردة
                    $productCard->quantity_out = $qty; // لا يوجد صرف في هذه الحركة
                    $productCard->balance = $blance - $qty + $qtyCard; // الرصيد بعد الحركة
                    $productCard->type = 2; // نوع الحركة (قاتورة مبيعات)
                    $productCard->save();
                }
            }

            Restriction::where('sale_invoice_id',$old_sale_id)->delete();

            $last_constant_number = Restriction::max('constant_number');
            $constant_number = $last_constant_number ? $last_constant_number + 1 : 1;

            // يوجد عميل 
            if ( $request->customer_id != '') {
                $tree4_customer = Tree4::find($request->customer_id);
                $note ='فاتورة مبيعات بواسطة'.' '.$tree4_customer->tree4_name;

                // يوجد متبقي بالفاتورة
                if ($request->deferend_amount >= 1) {
                    Restriction::create([
                        'tree4_id' => $tree4_customer->id,
                        'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => $request->deferend_amount,
                        'dain' => 0,
                        'date' => $invoiceDate,
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'type' => 1,
                        'sale_invoice_id' => $sale_invoice->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);                    
                }                 

                if ($request->cash_amount_total !='' && $request->bank_amount_total != '') {
                    // مدفوع كاش
                    $bayan ='تحصيل نظير إيراد مبيعات';
                    $tree4 = Tree4::find($request->cash_name);
                    $total = $request->cash_amount_total;

                    Restriction::create([
                        'tree4_id' => $tree4->id,
                        'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => $total,  // الحساب المدين
                        'dain' => 0, 
                        'date' => $invoiceDate,
                        'node' => $bayan,
                        'constant_number' => $constant_number,
                        'type' => 1,
                        'sale_invoice_id' => $sale_invoice->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);  

                    // المدفوع بالبنك 
                    $tree4 = Tree4::find($request->bank_name);
                    $total = $request->bank_amount_total;

                    Restriction::create([
                        'tree4_id' => $tree4->id,
                        'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => $total,  // الحساب المدين
                        'dain' => 0, 
                        'date' => $invoiceDate,
                        'node' => $bayan,
                        'constant_number' => $constant_number,
                        'type' => 1,
                        'sale_invoice_id' => $sale_invoice->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]); 

                }else if ($request->cash_amount_total == '' && $request->bank_amount_total != '') {
                    // المدفوع بالبنك 
                    $bayan ='تحصيل نظير إيراد مبيعات';
                    $tree4 = Tree4::find($request->bank_name);
                    $total = $request->bank_amount_total;

                    Restriction::create([
                        'tree4_id' => $tree4->id,
                        'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => $total,  // الحساب المدين
                        'dain' => 0, 
                        'date' => $invoiceDate,
                        'node' => $bayan,
                        'constant_number' => $constant_number,
                        'type' => 1,
                        'sale_invoice_id' => $sale_invoice->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);   
                                    

                }else if ($request->cash_amount_total != '' && $request->bank_amount_total == '') {
                    // مدفوع كاش
                    $bayan ='تحصيل نظير إيراد مبيعات';
                    $tree4 = Tree4::find($request->cash_name);
                    $total = $request->cash_amount_total;

                    Restriction::create([
                        'tree4_id' => $tree4->id,
                        'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => $total,  // الحساب المدين
                        'dain' => 0, 
                        'date' => $invoiceDate,
                        'node' => $bayan,
                        'constant_number' => $constant_number,
                        'type' => 1,
                        'sale_invoice_id' => $sale_invoice->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);  

                }else if($request->cash_amount_total == '' && $request->bank_amount_total == ''){             
                }                    
            }else if($request->customer_id == '' && $request->dedeferend_amountf <= 0){
                if ($request->cash_amount_total != ''){
                    // مدفوع كاش
                    $bayan ='تحصيل نظير إيراد مبيعات';
                    $total = $request->cash_amount_total;
                    $tree4 = Tree4::find($request->cash_name);

                    Restriction::create([
                        'tree4_id' => $tree4->id,
                        // 'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => $total,  // الحساب المدين
                        'dain' => 0, 
                        'date' => $invoiceDate,
                        'node' => $bayan,
                        'constant_number' => $constant_number,
                        'type' => 1,
                        'sale_invoice_id' => $sale_invoice->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);  
                }

                if ($request->cash_amount_total != ''){
                    // مدفوع كاش
                    $bayan ='تحصيل نظير إيراد مبيعات';
                    $total = $request->cash_amount_total;
                    $tree4 = Tree4::find($request->bank_name);

                    Restriction::create([
                        'tree4_id' => $tree4->id,
                        // 'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => $total,  // الحساب المدين
                        'dain' => 0, 
                        'date' => $invoiceDate,
                        'node' => $bayan,
                        'constant_number' => $constant_number,
                        'type' => 1,
                        'sale_invoice_id' => $sale_invoice->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);  
                }
               
            }else if($request->customer_id == '' && $request->dedeferend_amountf >= 1){
                // يوجد عميل 
                return back()->with('error', ' يوجد اجل العميل مطلوب!');
            }

            Restriction::stampCurrency('sale_invoice_id', $sale_invoice->id, $currencyId, (string) $rate, $usdRate);

            DB::commit();

            if ($request->invoice_save_type == null) {
                # حفظ و طباعة مباشر
                return redirect()->route('sale_invoice.print', $sale_invoice);
            } else {
                #   حفظ و معاينه
                return redirect()->route('sale-invoice-print-from', $sale_invoice);
            }                 

            // return redirect()->route('sale_invoice.index')->with('success_updated', 'تم تحديث البيانات بنجاج');
        } catch (\Exception $exception) {
            DB::rollback();
            return back()
                ->withErrors(['error' => $exception->getMessage()])
                ->withInput();
        }
    }

    public function destroy(SaleInvoice $sale_invoice, Request $request): RedirectResponse
    {
        try {
            DB::beginTransaction();
            foreach ($sale_invoice->details as $item) {
                $product = Product::with('stocks', 'units')->find($item->product_id);
                $producStock = $product->stocks()->where('stock_id', $sale_invoice->stock_id)->first();
                $conversion_factor = $product->units()->firstWhere('unit_id', $item->unit_id)->pivot->conversion_factor;
                $qty = ($item->qty + $item->bounce) * $conversion_factor;
                $newQuantity = $producStock->pivot->quantity + $qty;
                $lastProductCard = ProductCard::where('product_id', $product->id)->latest()->first();
                $blance = $lastProductCard->balance ?? 0;
                $productCard = new ProductCard(); // تأكد من موديل ProductCard
                $productCard->document_number = $sale_invoice->invoice_number;
                $productCard->product_id = $product->id;
                $productCard->note = 'حذف فاتورة مبيعات'; // وصف الحركة
                $productCard->quantity_in = $qty; // الكمية الواردة
                $productCard->quantity_out = 0; // لا يوجد صرف في هذه الحركة
                $productCard->balance = $blance + $qty; // الرصيد بعد الحركة
                $productCard->type = 2; // نوع الحركة (قاتورة مبيعات)
                $productCard->save();
                $product->stocks()->syncWithoutDetaching([
                    $sale_invoice->stock_id => ['quantity' => $newQuantity],
                ]);
            }
            // delete all details
            SaleInvoiceDetail::where('sale_invoice_id',$sale_invoice->id)->delete();            
            StockDetail::where('sale_invoice_id',$sale_invoice->id)->delete();
            $sale_invoice->delete();

            DB::commit();
            return back()->with('success_deleted', 'تم الحذف بنجاح ');
        } catch (\Exception $exception) {
            DB::rollback();
            return back()->with('error', 'حدث خطا ما يرحى المحاولة مرةاخرى');
        }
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
            $productStock = $productqty->stocks->where('id', $request->stock_id)->first(); //
            $lastProductCard = ProductCard::where('product_id', $productqty->id)->latest()->first();
            $blance = $lastProductCard->balance ?? 0;
            $productCard = new ProductCard(); // تأكد من موديل ProductCard
            $productCard->product_id = $productqty->id;
            $productCard->note = 'حذف فاتورة مبيعات'; // وصف الحركة
            $productCard->quantity_in = $qty; // الكمية الواردة
            $productCard->quantity_out = 0; // لا يوجد صرف في هذه الحركة
            $productCard->balance = $blance + $qty; // الرصيد بعد الحركة
            $productCard->type = 2; // نوع الحركة (قاتورة مبيعات)
            $productCard->save();
            $newQuantity = $productStock->pivot->quantity + $qty;
            $productqty->stocks()->syncWithoutDetaching([
                $request->stock_id => ['quantity' => $newQuantity],
            ]);
        }

        return response()->json(['success' => true, 'message' => 'تم تحديث الكمية بنجاح']);
    }

    public function getProduct(Request $request): JsonResponse
    {
        $product = Product::with(['units:id,name', 'stocks:id,name']) // تحميل علاقة الوحدات
            ->where('id', $request->product_id)
            ->whereStatus(1)
            ->first(); // جلب أول منتج مطابق

        // إذا لم يتم العثور على المنتج
        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'هذا المنتج غير متوفر .',
            ]);
        }
        // إذا كان تاريخ الصلاحية قد انتهى
        if ($product->expire_date && $product->expire_date < now()) {
            return response()->json([
                'success' => false,
                'message' => 'هذا المنتج منتهي الصلاحية .',
            ]);
        }

        // إذا كان المنتج موجودًا ومفعلًا ولم تنتهِ صلاحيته
        return response()->json([
            'success' => true,
            'product' => $product,
            'units' => $product->units,
            'quantity' => $product->convertQuantity($product->stocks()->where('stock_id', $request->stock_id)->sum('quantity')),

            // 'stocks' => Stock::where('id', '!=', $product->stocks()->where('quantity', '!=', 0)->first()->id)
            //     ->statusActive()
            //     ->get(),
            'stock_from' => $product->stocks()->where('quantity', '>=', 0)->get(),
            'stocks' => Stock::statusActive()->get(),
        ]);
    }

    private function restriction($tree_id, $tree4_code, $madin, $dain, $constant_number, $sale_invoice, $node): Restriction
    {
        return Restriction::create(
            attributes: [
                'tree4_id' => $tree_id,
                'tree4_code' => $tree4_code,
                'madin' => $madin,
                'dain' => $dain,
                'date' => $sale_invoice->invoice_date ?? today(),
                'node' => $node,
                'constant_number' => $constant_number,
                'type' => 1,
                'sale_invoice_id' => $sale_invoice->id,
                'user_id' => Auth::id(),
                'branch_id' => session('branch_id'),
            ],
        );
    }


    private function restrictionEdit($tree_id, $tree4_code, $dain,$madin, $constant_number, $sale_invoice, $node): Restriction
    {

        return Restriction::create(
            attributes: [
                'tree4_id' => $tree_id,
                'tree4_code' => $tree4_code,
                'madin' => $madin,
                'dain' => $dain,
                'date' => $sale_invoice->invoice_date ?? today(),
                'node' => $node,
                'constant_number' => $constant_number,
                'type' => 1,
                'sale_invoice_id' => $sale_invoice->id,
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

        $product_stocks = ProductStock::get();
        $product_ids=[];
        foreach ($product_stocks as  $value) {
            if ($value->quantity >= 1) {
                array_push($product_ids,$value->product_id);
            }
        }        

        $products = $products
            ->where(function ($query) use ($search) {
                $query->whereRaw('LOWER(name) LIKE ?', ['%' . strtolower($search) . '%'])->orWhere('barcode', $search);
            })
            ->whereIn('id',$product_ids)
            ->where('category_id',2)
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

    public function generatePDF($id)
    {
        $branch = Branch::find(session('branch_id'));
        $sale_invoice = SaleInvoice::with(['details.product', 'customer', 'stock', 'representative'])->findOrFail($id);

        $mpdf = new Mpdf([
            'default_font' => 'dejavusans',
            'mode' => 'utf-8',
            'format' => 'A4',
        ]);

        // مرر المتغير للـ view
        $html = view('sale.pdf', compact('sale_invoice','branch'))->render();

        $mpdf->WriteHTML($html);
        $filename = 'invoice_' . $sale_invoice->invoice_number . '.pdf';
        return $mpdf->Output($filename, 'D');
    }

    public function print(SaleInvoice $sale_invoice)
    {
        $sale_invoice->load('currency');
        $branch = Branch::find(session('branch_id'));
        return view('sale.print', compact('sale_invoice','branch'));
    }

    public function viewPrint(SaleInvoice $sale_invoice)
    {
        $sale_invoice->load('currency');
        $branch = Branch::find(session('branch_id'));
        return view('sale/print_from_index', compact('sale_invoice','branch'));
    }        
}
