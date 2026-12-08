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
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Models\PurchaseInvoiceReturn;
use Illuminate\Http\RedirectResponse;
use App\Http\Requests\Purchase\UpdatePurchaseRequest;
use App\Http\Requests\PurchaseReturn\StorePurchaseReturnRequest;

class PurchaseInvoiceReturnController extends Controller
{

    public function index(): View
    {
        $purchase_invoice_returns = PurchaseInvoiceReturn::with(['supplier', 'currency'])->where('branch_id',session('branch_id'))
        ->orderByDesc('id')->get();
        return view('purchase_return.index', compact('purchase_invoice_returns'));
    }

    public function create(): View
    {
        $invoice_number=0;
        $invoice = PurchaseInvoiceReturn::latest()->first();
        if ($invoice != null) {
            $invoice_number = $invoice->invoice_number +1;
        } else {
            $invoice_number ++;
        }        
        $suppliers = Tree4::whereTree3_code(2301)->whereStatus(1)->get();
        $representatives = Representative::statusActive()->get();
        $stocks = Stock::statusActive()->get();
        $safes = Tree4::where('tree3_code', '1202')->get();
        $banks = Tree4::where('tree3_code', '1203')->get();
        // category_id = 1 خام
        $products = Product::where('category_id',1)->with('stocks', 'units')->orderByDesc('id')->get();
        foreach ($banks as $bank) {
            $bank_no = Bank::where('name', $bank->tree4_name)->first();
            $bank->no_bank = $bank_no->no_bank;
        }
        $currencies = Currency::active()->orderBy('code')->get();
        $baseCurrency = Currency::base();

        return view('purchase_return.create', compact('suppliers', 'representatives', 'invoice_number', 'stocks', 'safes', 'banks', 'products', 'currencies', 'baseCurrency'));
    }

    public function store(StorePurchaseReturnRequest $request): View|RedirectResponse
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

        // try {
            DB::beginTransaction();
            $invoice_status = $request->deferend_amount != '' ? 0 : 1;
            $purchase_invoice_return = PurchaseInvoiceReturn::create(
                attributes: [
                    'supplier_id' => $request->get('supplier_id'),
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
                $purchase_invoice_return->details()->create(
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
                    'type' => 4,
                    'purchase_invoice_return_id' => $purchase_invoice_return->id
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
                    $productCard->document_number = $purchase_invoice_return->invoice_number;
                    $productCard->product_id = $product->id;
                    $productCard->note = 'فاتورة مردودات مشتريات'; // وصف الحركة
                    $productCard->quantity_in = 0; // الكمية الواردة
                    $productCard->quantity_out = $qty; // لا يوجد صرف في هذه الحركة
                    $productCard->balance = $blance - $qty; // الرصيد بعد الحركة
                    $productCard->type = 5; // نوع الحركة (قاتورة مردودات متشريات)
                    $productCard->save();
                }
            }

            $last_constant_number = Restriction::max('constant_number');
            $constant_number = $last_constant_number ? $last_constant_number + 1 : 1;
            
            $bayan ='إيراد نظير مرتجع مشتريات';

            // يوجد مورد 
            if ( $request->supplier_id != '') {
                $tree4_supplier = Tree4::find($request->supplier_id);
                $note ='فاتورة مرتجع مشتريات بواسطة'.' '.$tree4_supplier->tree4_name;

                // يوجد متبقي بالفاتورة
                if ($request->deferend_amount != '') {
                    Restriction::create([
                        'tree4_id' => $tree4_supplier->id,
                        'tree4_code' => $tree4_supplier->tree4_code, 
                        'madin' => $request->deferend_amount,
                        'dain' => 0,
                        'date' => $invoiceDate,
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'type' => 4,
                        'purchase_invoice_return_id' => $purchase_invoice_return->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);                    
                }                 

                if ($request->cash_amount_total !='' && $request->bank_amount_total != '') {
                    $bank_account = Tree4::find($request->bank_name)->tree4_code;
                    $total = $request->cash_amount_total +$request->bank_amount_total;

                    // مدفوع كاش
                    $tree4 = Tree4::find($request->cash_name);
                    $total = $request->cash_amount_total;

                    Restriction::create([
                        'tree4_id' => $tree4->id,
                        'tree4_code' => $tree4_supplier->tree4_code, 
                        'madin' => $total,  // الحساب  المدين
                        'dain' => 0,
                        'date' => $invoiceDate,
                        'node' => $bayan,
                        'constant_number' => $constant_number,
                        'type' => 2,
                        'purchase_invoice_return_id' => $purchase_invoice_return->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);  

                    // المدفوع بالبنك 
                    $tree4 = Tree4::find($request->bank_name);
                    $total = $request->bank_amount_total;

                    Restriction::create([
                        'tree4_id' => $tree4->id,
                        'tree4_code' => $tree4_supplier->tree4_code, 
                        'madin' => $total, // الحساب المدين  
                        'dain' => 0,
                        'date' => $invoiceDate,
                        'node' => $bayan,
                        'constant_number' => $constant_number,
                        'type' => 2,
                        'purchase_invoice_return_id' => $purchase_invoice_return->id,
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
                        'madin' => $total, // الحساب المدين  
                        'dain' => 0,
                        'date' => $invoiceDate,
                        'node' => $bayan,
                        'constant_number' => $constant_number,
                        'type' => 2,
                        'purchase_invoice_return_id' => $purchase_invoice_return->id,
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
                        'madin' => $total,  // الحساب  المدين
                        'dain' => 0,
                        'date' => $invoiceDate,
                        'node' => $bayan,
                        'constant_number' => $constant_number,
                        'type' => 2,
                        'purchase_invoice_return_id' => $purchase_invoice_return->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);  

                }                   
            }else{
            // لا يوجد مورد 
                return back()->with('error', 'المورد مطلوب!');
            }               

            // if (($request->cash_amount_total != '' || $request->bank_amount_total != '') && $request->supplier_id == null) {
            //     if ($request->cash_amount_total != '') {
            //         $tree4 = Tree4::find($request->cash_name);

            //         $this->restriction(4, 520100001, $request->cash_amount_total, 0, $constant_number, $purchase_invoice_return, 'فاتورة مشتريات تم الدفع عن طريق الكاش');
            //         $this->restriction($tree4->id, $tree4->tree4_code, 0, $request->cash_amount_total, $constant_number, $purchase_invoice_return, 'فاتورة مشتريات تم الدفع عن طريق الكاش');
            //     }

            //     if ($request->bank_amount_total != '') {
            //         $tree4 = Tree4::find($request->bank_name);

            //         $this->restriction(4, 520100001, $request->bank_amount_total, 0, $constant_number, $purchase_invoice_return, 'فاتورة مشتريات تم الدفع عن طريق البنك');
            //         $this->restriction($tree4->id, $tree4->tree4_code, 0, $request->bank_amount_total, $constant_number, $purchase_invoice_return, 'فاتورة مشتريات تم الدفع عن طريق البنك');
            //     }
            // } elseif (($request->cash_amount_total != '' || $request->bank_amount_total != '') && $request->supplier_id != null) {
            //     $tree4_supplier = Tree4::find($request->supplier_id);
            //     $this->restriction($tree4_supplier->id, $tree4_supplier->tree4_code, 0, $request->total, $constant_number, $purchase_invoice_return, 'فاتورة مشتريات تم الدفع  عن طريق مورد');
            //     $this->restriction(4, 520100001, $request->total, 0, $constant_number, $purchase_invoice_return, 'فاتورة مشتريات تم الدفع عن طريق مورد');

            //     if ($request->cash_amount_total != '') {
            //         $tree4 = Tree4::find($request->cash_name);

            //         $this->restriction($tree4->id, $tree4->tree4_code, 0, $request->cash_amount_total, $constant_number, $purchase_invoice_return, 'فاتورة مشتريات تم الدفع بالكاش عن طريق مورد');
            //         $this->restriction($tree4_supplier->id, $tree4_supplier->tree4_code, $request->cash_amount_total, 0, $constant_number, $purchase_invoice_return, 'فاتورة مشتريات تم الدفع بالكاش عن طريق مورد');
            //     }
            //     if ($request->bank_amount_total != '') {
            //         $tree4 = Tree4::find($request->bank_name);

            //         $this->restriction($tree4->id, $tree4->tree4_code, 0, $request->bank_amount_total, $constant_number, $purchase_invoice_return, 'فاتورة مشتريات تم الدفع بالبنك عن طريق مورد');
            //         $this->restriction($tree4_supplier->id, $tree4_supplier->tree4_code, $request->bank_amount_total, 0, $constant_number, $purchase_invoice_return, 'فاتورة مشتريات تم الدفع بالبنك عن طريق مورد');
            //     }
            // }

            // if (($request->cash_amount_total == '' || $request->bank_amount_total == '') && $request->deferend_amount != 0.0) {
            //     $tree4_supplier = Tree4::find($request->supplier_id);

            //     $this->restriction($tree4_supplier->id, $tree4_supplier->tree4_code, 0, $request->total, $constant_number, $purchase_invoice_return, 'فاتورة مشتريات عن طريق الاجل ');
            //     $this->restriction(4, 520100001, $request->total, 0, $constant_number, $purchase_invoice_return, 'فاتورة مشتريات عن طريق الاجل ');
            // }

            Restriction::stampCurrency('purchase_invoice_return_id', $purchase_invoice_return->id, $currencyId, (string) $rate, $usdRate);

            DB::commit();

            if ($request->invoice_save_type == null) {
                # حفظ و طباعة مباشر
                return redirect()->route('purchasereturn-invoice-print', $purchase_invoice_return->id);
            } else {
                #   حفظ و معاينه
                return redirect()->route('purchasereturn-invoice-print-from', $purchase_invoice_return->id);
            }                


            // return back()->with('success_created','تم اضافة الفاتورة بنجاح');
        // } catch (\Exception $exception) {
        //     DB::rollback();
        //     return redirect()
        //         ->route('purchase_invoice_return.create')
        //         ->withErrors(['error' => $exception->getMessage()])
        //         ->withInput();
        // }
    }
    
    public function edit(PurchaseInvoiceReturn $purchase_invoice_return): View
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

        return view('purchase_return.edit', compact('purchase_invoice_return', 'suppliers', 'representatives', 'stocks', 'safes', 'banks', 'products', 'currencies', 'baseCurrency'));
    }

    public function update(UpdatePurchaseRequest $request, PurchaseInvoiceReturn $purchase_invoice_return): RedirectResponse
    {
        $baseCurrency = Currency::base();
        $oldCurrencyId = $purchase_invoice_return->currency_id;
        $oldInvoiceDate = $purchase_invoice_return->invoice_date ? Carbon::parse($purchase_invoice_return->invoice_date)->toDateString() : null;
        $oldRate = $purchase_invoice_return->exchange_rate;
        $oldUsdRate = $purchase_invoice_return->usd_rate;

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
            $sale = $purchase_invoice_return->details;
            $old_sale_id = $purchase_invoice_return->id;

            $purchase_invoice_return->delete();

            $purchase_invoice_return = PurchaseInvoiceReturn::create(
                attributes: [
                    'supplier_id' => $request->get('supplier_id'),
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
                foreach ($sale as $item) {
                    if ($item->product_id == $product_id) {
                        $product = Product::with('stocks', 'units')->find($item->product_id);
                        $product_unit = $product->units()->where('unit_id', $item->unit_id)->first();
                        $producStock = $product->stocks()->where('stock_id', $purchase_invoice_return->stock_id)->first();
                        $qty = ($item->qty + $item->bounce) * $product_unit->pivot->conversion_factor;
                        $newQuantity = $producStock->pivot->quantity + $qty;
                        $product->stocks()->syncWithoutDetaching([
                            $purchase_invoice_return->stock_id => ['quantity' => $newQuantity],
                        ]);
                    }
                }


                $purchase_invoice_return->details()->create(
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

                StockDetail::create([
                    'product_id' => $product_id,
                    'unit_id' => $request->unit_id[$index],
                    'stock_id' => $request->stock_id,
                    'sader' => $qty,
                    'user_id' => Auth::id(),
                    'type' => 4,
                    'purchase_invoice_return_id' => $purchase_invoice_return->id
                ]);

                $productStock = $product->stocks()->where('stock_id', $request->stock_id)->first();

                if ($productStock) {
                    $productCard = ProductCard::where('product_id', $product->id)->where('document_number', $purchase_invoice_return->invoice_number)->latest()->first();
                    $lastProductCard = ProductCard::where('product_id',$product->id)->latest()->first();
                    $qtyCard = $productCard->quantity_out ?? 0;
                    $blance = $lastProductCard->balance ?? 0;
                    $newQuantity = $productStock->pivot->quantity - $qty;
                    $product->stocks()->syncWithoutDetaching([
                        $request->stock_id => ['quantity' => $newQuantity],
                    ]);

                    $productCard = new ProductCard(); // تأكد من موديل ProductCard
                    $productCard->document_number = $purchase_invoice_return->invoice_number;
                    $productCard->product_id = $product->id;
                    $productCard->note = 'تعديل على فاتورة مردودات مشتريات'; // وصف الحركة
                    $productCard->quantity_in = 0; // الكمية الواردة
                    $productCard->quantity_out = $qty; // لا يوجد صرف في هذه الحركة
                    $productCard->balance = ($blance - $qty) + $qtyCard; // الرصيد بعد الحركة
                    $productCard->type = 5; // نوع الحركة (قاتورة مردوات مشتريات)
                    $productCard->save();
                
                }
            }

             Restriction::where('purchase_invoice_return_id',$old_sale_id)->delete();

            $last_constant_number = Restriction::max('constant_number');
            $constant_number = $last_constant_number ? $last_constant_number + 1 : 1;

            // يوجد مورد 
            if ( $request->supplier_id != '') {
                $tree4_supplier = Tree4::find($request->supplier_id);
                $note ='فاتورة مرتجع مشتريات بواسطة'.' '.$tree4_supplier->tree4_name;

                // يوجد متبقي بالفاتورة
                if ($request->deferend_amount != '') {
                    Restriction::create([
                        'tree4_id' => $tree4_supplier->id,
                        'tree4_code' => $tree4_supplier->tree4_code, 
                        'madin' => $request->deferend_amount,
                        'dain' => 0,
                        'date' => $invoiceDate,
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'type' => 4,
                        'purchase_invoice_return_id' => $purchase_invoice_return->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);                    
                }                 

                if ($request->cash_amount_total !='' && $request->bank_amount_total != '') {
                    $bank_account = Tree4::find($request->bank_name)->tree4_code;
                    $note ='تم الدفع المبلغ بواسطة'.' '.$tree4_supplier->tree4_name;

                    $total = $request->cash_amount_total +$request->bank_amount_total;
            
                    if ($request->deferend_amount != '') {
                    Restriction::create([
                        'tree4_id' => $tree4_supplier->id,
                        'tree4_code' => $tree4_supplier->tree4_code, 
                        'madin' => $request->deferend_amount,
                        'dain' => 0 ,
                        'date' => $invoiceDate,
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'type' => 4,
                        'purchase_invoice_return_id' => $purchase_invoice_return->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]); 

                    Restriction::create([
                        'tree4_id' =>4,
                        'tree4_code' => 520100001, // الحساب المدين
                        'madin' => $request->deferend_amount,
                        'dain' => 0,
                        'date' => $invoiceDate,
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'type' => 4,
                        'purchase_invoice_return_id' => $purchase_invoice_return->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);   
                    }

                }else if ($request->cash_amount_total == '' && $request->bank_amount_total != '') {
                    // المدفوع بالبنك 
                    $tree4 = Tree4::find($request->cash_name);
                    $madin = $request->cash_amount_total;
                    Restriction::create([
                        'tree4_id' => $tree4->id,
                        'tree4_code' => $tree4->tree4_code, 
                        'madin' => 0,
                        'dain' => $request->bank_amount_total,
                        'date' => $invoiceDate,
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'type' => 4,
                        'purchase_invoice_return_id' => $purchase_invoice_return->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);                     
                    // Restriction::create([
                    //     'tree4_id' =>4,
                    //     'tree4_code' => 520100001, // الحساب المدين
                    //     'madin' => 0,
                    //     'dain' => $request->bank_amount_total,
                    //     'date' => today(),
                    //     'node' => $note,
                    //     'constant_number' => $constant_number,
                    //     'type' => 1,
                    //     'purchase_invoice_return_id' => $purchase_invoice_return->id,
                    //     'user_id' => Auth::id(),
                    //     'branch_id' => session('branch_id'),
                    // ]);    

                                    

                }else if ($request->cash_amount_total != '' && $request->bank_amount_total == '') {
                    // $tree4 = Tree4::find($request->cash_name);
                    // $madin = $request->cash_amount_total;
                    // Restriction::create([
                    //     'tree4_id' => $tree4->id,
                    //     'tree4_code' => $tree4->tree4_code, 
                    //     'madin' => 0,
                    //     'dain' => $request->deferend_amount,
                    //     'date' => today(),
                    //     'node' => $note,
                    //     'constant_number' => $constant_number,
                    //     'type' => 4,
                    //     'purchase_invoice_return_id' => $purchase_invoice_return->id,
                    //     'user_id' => Auth::id(),
                    //     'branch_id' => session('branch_id'),
                    // ]); 
                    Restriction::create([
                        'tree4_id' =>4,
                        'tree4_code' => 520100001, 
                        'madin' =>0, // الحساب الدائن
                        'dain' =>  $request->cash_amount_total,
                        'date' => $invoiceDate,
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'type' => 1,
                        'purchase_invoice_return_id' => $tree4_supplier->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);                     


                }else if($request->cash_amount_total == '' && $request->bank_amount_total == ''){
         
                    Restriction::create([
                        'tree4_id' =>4,
                        'tree4_code' => 520100001, 
                        'madin' =>0, // الحساب الدائن
                        'dain' =>  $request->deferend_amount,
                        'date' => $invoiceDate,
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'type' => 1,
                        'purchase_invoice_return_id' => $tree4_supplier->id,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);                     
                }                    
            }else{
            // لا يوجد مورد 
                return back()->with('error', 'المورد مطلوب!');
            }              

            // if (($request->cash_amount_total != '' || $request->bank_amount_total != '') && $request->supplier_id == null) {
            //     if ($request->cash_amount_total != '') {
            //         $tree4 = Tree4::find($request->cash_name);

            //         $this->restriction(4, 520100001, $request->cash_amount_total, 0, $constant_number, $purchase_invoice_return, 'فاتورة مشتريات تم الدفع عن طريق الكاش');
            //         $this->restriction($tree4->id, $tree4->tree4_code, 0, $request->cash_amount_total, $constant_number, $purchase_invoice_return, 'فاتورة مشتريات تم الدفع عن طريق الكاش');
            //     }

            //     if ($request->bank_amount_total != '') {
            //         $tree4 = Tree4::find($request->bank_name);

            //         $this->restriction(4, 520100001, $request->bank_amount_total, 0, $constant_number, $purchase_invoice_return, 'فاتورة مشتريات تم الدفع عن طريق البنك');
            //         $this->restriction($tree4->id, $tree4->tree4_code, 0, $request->bank_amount_total, $constant_number, $purchase_invoice_return, 'فاتورة مشتريات تم الدفع عن طريق البنك');
            //     }
            // } elseif (($request->cash_amount_total != '' || $request->bank_amount_total != '') && $request->supplier_id != null) {
            //     $tree4_supplier = Tree4::find($request->supplier_id);
            //     $this->restriction($tree4_supplier->id, $tree4_supplier->tree4_code, 0, $request->total, $constant_number, $purchase_invoice_return, 'فاتورة مشتريات تم الدفع  عن طريق مورد');
            //     $this->restriction(4, 520100001, $request->total, 0, $constant_number, $purchase_invoice_return, 'فاتورة مشتريات تم الدفع عن طريق مورد');

            //     if ($request->cash_amount_total != '') {
            //         $tree4 = Tree4::find($request->cash_name);

            //         $this->restriction($tree4->id, $tree4->tree4_code, 0, $request->cash_amount_total, $constant_number, $purchase_invoice_return, 'فاتورة مشتريات تم الدفع بالكاش عن طريق مورد');
            //         $this->restriction($tree4_supplier->id, $tree4_supplier->tree4_code, $request->cash_amount_total, 0, $constant_number, $purchase_invoice_return, 'فاتورة مشتريات تم الدفع بالكاش عن طريق مورد');
            //     }
            //     if ($request->bank_amount_total != '') {
            //         $tree4 = Tree4::find($request->bank_name);

            //         $this->restriction($tree4->id, $tree4->tree4_code, 0, $request->bank_amount_total, $constant_number, $purchase_invoice_return, 'فاتورة مشتريات تم الدفع بالبنك عن طريق مورد');
            //         $this->restriction($tree4_supplier->id, $tree4_supplier->tree4_code, $request->bank_amount_total, 0, $constant_number, $purchase_invoice_return, 'فاتورة مشتريات تم الدفع بالبنك عن طريق مورد');
            //     }
            // }

            // if (($request->cash_amount_total == '' || $request->bank_amount_total == '') && $request->deferend_amount != 0.0) {
            //     $tree4_supplier = Tree4::find($request->supplier_id);

            //     $this->restriction($tree4_supplier->id, $tree4_supplier->tree4_code, 0, $request->total, $constant_number, $purchase_invoice_return, 'فاتورة مشتريات عن طريق الاجل ');
            //     $this->restriction(4, 520100001, $request->total, 0, $constant_number, $purchase_invoice_return, 'فاتورة مشتريات عن طريق الاجل ');
            // }

            Restriction::stampCurrency('purchase_invoice_return_id', $purchase_invoice_return->id, $currencyId, (string) $rate, $usdRate);

            DB::commit();

            if ($request->invoice_save_type == null) {
                # حفظ و طباعة مباشر
                return redirect()->route('purchasereturn-invoice-print', $purchase_invoice_return->id);
            } else {
                #   حفظ و معاينه
                return redirect()->route('purchasereturn-invoice-print-from', $purchase_invoice_return->id);
            }               


            // return redirect()->route('purchase_invoice_return.index')->with('success_updated', 'تم تحديث البيانات بنجاج');
        } catch (\Exception $exception) {
            DB::rollback();
            return back()
                ->withErrors(['error' => $exception->getMessage()])
                ->withInput();
        }
    }

    public function destroy(PurchaseInvoiceReturn $purchase_invoice_return, Request $request): RedirectResponse
    {
        try {
            DB::beginTransaction();
            foreach ($purchase_invoice_return->details as $item) {
                $product = Product::with('stocks', 'units')->find($item->product_id);
                $producStock = $product->stocks()->where('stock_id', $purchase_invoice_return->stock_id)->first();
                $conversion_factor = $product->units()->firstWhere('unit_id', $item->unit_id)->pivot->conversion_factor;
                $qty = ($item->qty + $item->bounce) * $conversion_factor;
                $newQuantity = $producStock->pivot->quantity + $qty;
                $lastProductCard = ProductCard::where('product_id', $product->id)->latest()->first();
                $blance = $lastProductCard->balance ?? 0;
                $productCard = new ProductCard(); // تأكد من موديل ProductCard
                $productCard->document_number = $purchase_invoice_return->invoice_number;
                $productCard->product_id = $product->id;
                $productCard->note = 'حذف فاتورة مردودات مشتريات'; // وصف الحركة
                $productCard->quantity_in = $qty; // الكمية الواردة
                $productCard->quantity_out = 0; // لا يوجد صرف في هذه الحركة
                $productCard->balance = $blance + $qty ; // الرصيد بعد الحركة
                $productCard->type = 5; // نوع الحركة (قاتورة مشتريات)
                $productCard->save();
                $product->stocks()->syncWithoutDetaching([
                    $purchase_invoice_return->stock_id => ['quantity' => $newQuantity],
                ]);
            }
            $purchase_invoice_return->delete();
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
            $productStock = $productqty->stocks->where('id', $request->stock_id)->first();
            $lastProductCard = ProductCard::where('product_id', $productqty->id)->latest()->first();
            $blance = $lastProductCard->balance ?? 0;
            $productCard = new ProductCard(); // تأكد من موديل ProductCard
            $productCard->product_id = $productqty->id;
            $productCard->note = 'حذف فاتورة مردودات مشتريات'; // وصف الحركة
            $productCard->quantity_in = $qty; // الكمية الواردة
            $productCard->quantity_out = 0; // لا يوجد صرف في هذه الحركة
            $productCard->balance = $blance + $qty; // الرصيد بعد الحركة
            $productCard->type = 5; // نوع الحركة (قاتورة مردود مشتريات)
            $productCard->save();
            $newQuantity = $productStock->pivot->quantity + $qty;
            $productqty->stocks()->syncWithoutDetaching([
                $request->stock_id => ['quantity' => $newQuantity],
            ]);
        }

        return response()->json(['success' => true, 'message' => 'تم تحديث الكمية بنجاح']);
    }

    private function restriction($tree_id, $tree4_code, $dain,$madin, $constant_number, $purchase_invoice_return, $node): Restriction
    {
        return Restriction::create(
            attributes: [
                'tree4_id' => $tree_id,
                'tree4_code' => $tree4_code,
                'madin' => $madin,
                'dain' => $dain,
                'date' => $purchase_invoice_return->invoice_date ?? today(),
                'node' => $node,
                'constant_number' => $constant_number,
                'type' => 4,
                'purchase_invoice_return_id' => $purchase_invoice_return->id,
                'branch_id' => session('branch_id'),
                'user_id' => Auth::id(),
            ],
        );
    }
    public function print( $id)
    {
        $purchase_invoice=PurchaseInvoiceReturn::with('supplier','stock','currency')->find($id);
        // $branch = Branch::find(session('branch_id'));
        return view('purchase_return.print', compact('purchase_invoice'));
    }

    public function viewPrint( $id)
    {
         $purchase_invoice=PurchaseInvoiceReturn::with('supplier','stock','currency')->find($id);
        
        // $branch = Branch::find(session('branch_id'));
        return view('purchase_return.print_from_index', compact('purchase_invoice'));
    }           
}
