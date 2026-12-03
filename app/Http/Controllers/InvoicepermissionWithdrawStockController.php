<?php

namespace App\Http\Controllers;

use App\Models\Bank;
use App\Models\Stock;
use App\Models\Tree4;
use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductCard;
use App\Models\Restriction;
use App\Models\SaleInvoice;
use App\Models\StockDetail;
use Illuminate\Http\Request;
use App\Models\SaleInvoiceDetail;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Models\InvoicepermissionWithdrawStock;
use App\Http\Requests\InvoicePremiWithdrawStockUpdate;
use App\Http\Requests\SaleInvoice\StoreSaleInvoiceRequest;

class InvoicepermissionWithdrawStockController extends Controller
{
    function permissionWithdrawFromStock() {
        $sale_invoices = SaleInvoice::where('sale_invoice_type',4)->orderBy('invoice_number', 'DESC')
        ->with('customer')->get();
        return view('sale.permission_withdraw_stock.index', compact('sale_invoices'));
    }

    public function permissionWithdrawFromStockCreate()
    {
       
        $results = [];
        $invoice_number = SaleInvoice::max('invoice_number') + 1;
        $customers = Tree4::whereTree3_code(1205)->whereStatus(1)->get();
        $representatives = Tree4::where('tree3_code', '1206')->get();
        $stocks = Stock::statusActive()->get();
        $safes = Tree4::where('tree3_code', '1202')->get();
        $banks = Tree4::where('tree3_code', '1203')->get();
        // category_id = 2  منتج نهائى
        $products = Product::where('category_id',2)->with('stocks', 'units')->inRandomOrder()
        ->where('status', 1)->take(7)->get();
        
         $products_array=[];
         foreach ($products as  $product) {
            foreach ($product->stocks as  $value) {
                if($value->pivot->quantity >= 1){
                    array_push($products_array, $product);
                }
            }
         }
         $products = $products_array;
        foreach ($banks as $bank) {
            $bank_no = Bank::where('name', $bank->tree4_name)->first();
            $bank->no_bank = $bank_no->no_bank;
        }

        return view('sale.permission_withdraw_stock.create', compact('customers', 'representatives', 'invoice_number', 
        'stocks', 'safes', 'banks', 'products'));
    }    


    public function permissionWithdrawStockStore(StoreSaleInvoiceRequest $request)
    {

        // try {
            DB::beginTransaction();
            $invoice_status = $request->deferend_amount != '0.00' ? 0 : 1;
            $sale_invoice = SaleInvoice::create(
                attributes: [
                    'sale_invoice_type' => 4, // فاتورة اذن صرف من المخزن
                    'customer_id' => $request->get('customer_id'),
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
                ],
            );


            foreach ($request->product_id as $index => $product_id) {
                $sale_invoice_detail= SaleInvoiceDetail::create(
                    attributes: [
                        'sale_invoice_id' => $sale_invoice->id,
                        'product_id'      => $product_id,
                        'qty'             => $request->qty[$index],
                        'bounce'          => $request->bounce[$index],
                        'expire_date'     => $request->expire_date[$index] ?? null,
                        'price'           => $request->price[$index],
                        'unit_id'         => $request->unit_id[$index],
                        'row_sub_total'   => $request->row_sub_total[$index],
                    ],
                );


                    InvoicepermissionWithdrawStock::create(
                    attributes: [
                        'sale_invoice_detail_id'=>$sale_invoice_detail->id,
                        'product_id'     => $product_id,
                        // 'qty'            => $request->qty[$index],
                        'invoice_number' =>$request->get('invoice_number'),
                        'invoice_date'   =>  $request->get('invoice_date'),
                        'in'             => 0,
                        'out'            => $request->qty[$index],
                        //'unit_id'        => $request->unit_id[$index],
                        'customer_id'    => $request->get('customer_id'),
                        'user_id'        => Auth::id(),
                    ],
                );    

                $product = Product::whereId($product_id)->first();
                $product_unit = $product->units()->where('unit_id', $request->unit_id[$index])->first();
                $qty = ($request->qty[$index] + $request->bounce[$index]) * $product_unit->pivot->conversion_factor;
                if ($qty < 0) {
                    return back()->withErrors(['error' => 'الكمية المدفوعة أكبر من الكمية الموجودة في المخزن.']);
                }
                $productStock = $product->stocks()->where('stock_id', $request->stock_id)->first();

                ///////////////  لا يوجد عملية سحب من المخزن ////////////////
                // StockDetail::create([
                //     'product_id' => $product_id,
                //     'unit_id' => $request->unit_id[$index],
                //     'stock_id' => $request->stock_id,
                //     'sader' => $qty,
                //     'user_id' => Auth::id(),
                //     'type' => 1,
                //     'sale_invoice_id' => $sale_invoice->id,
                // ]);

                // if ($productStock) {
                //     $productCard =
                //         ProductCard::where('product_id', $product->id) // تأكد من استخدام product_id بدلاً من prodcut_id
                //             ->latest()
                //             ->first() ?? null;

                //     $blance = $productCard->balance ?? 0;
                //     $newQuantity = $productStock->pivot->quantity - $qty;
                //     $product->stocks()->syncWithoutDetaching([
                //         $request->stock_id => ['quantity' => $newQuantity],
                //     ]);
                //     $productCard = new ProductCard(); // تأكد من موديل ProductCard
                //     $productCard->document_number = $sale_invoice->invoice_number;
                //     $productCard->product_id = $product->id;
                //     $productCard->note = 'فاتورة إذن صرف'; // وصف الحركة
                //     $productCard->quantity_in = 0; // الكمية الواردة
                //     $productCard->quantity_out = $qty; // لا يوجد صرف في هذه الحركة
                //     $productCard->balance = $blance - $qty; // الرصيد بعد الحركة
                //     $productCard->type = 20; // نوع الحركة (قاتورة إذن صرف)
                //     $productCard->save();
                // }
            }

            $last_constant_number = Restriction::max('constant_number');
            $constant_number = $last_constant_number ? $last_constant_number + 1 : 1;

            if (($request->cash_amount_total != '' || $request->bank_amount_total != '') && $request->customer_id == null) {
                if ($request->cash_amount_total != '') {
                    $tree4 = Tree4::find($request->cash_name);
                    $this->restriction(3, 420100001, 0, $request->cash_amount_total, $constant_number, $sale_invoice, 'فاتورة مبيعات تم الدفع عن طريق الكاش');
                    $this->restriction($tree4->id, $tree4->tree4_code, $request->cash_amount_total, 0, $constant_number, $sale_invoice, 'فاتورة مبيعات تم الدفع عن طريق الكاش');
                }

                if ($request->bank_amount_total != '') {
                    $tree4 = Tree4::find($request->bank_name);

                    $this->restriction(3, 420100001, 0, $request->bank_amount_total, $constant_number, $sale_invoice, 'فاتورة مبيعات تم الدفع عن طريق البنك');
                    $this->restriction($tree4->id, $tree4->tree4_code, $request->bank_amount_total, 0, $constant_number, $sale_invoice, 'فاتورة مبيعات تم الدفع عن طريق البنك');
                }
            } elseif (($request->cash_amount_total != '' || $request->bank_amount_total != '') && $request->customer_id != '') {
                $tree4_customer = Tree4::find($request->customer_id);
                $this->restriction($tree4_customer->id, $tree4_customer->tree4_code, $request->total, 0, $constant_number, $sale_invoice, 'فاتورة مبيعات عن طريق عميل');
                $this->restriction(3, 420100001, 0, $request->total, $constant_number, $sale_invoice, 'فاتورة مبيعات عن طريق عميل');

                if ($request->cash_amount_total != '') {
                    $tree4 = Tree4::find($request->cash_name);

                    $this->restriction($tree4->id, $tree4->tree4_code, $request->cash_amount_total, 0, $constant_number, $sale_invoice, 'فاتورة مبيعات تم الدفع بالكاش عن طريق عميل');
                    $this->restriction($tree4_customer->id, $tree4_customer->tree4_code, 0, $request->cash_amount_total, $constant_number, $sale_invoice, 'فاتورة مبيعات تم الدفع بالكاش عن طريق عميل');
                }
                if ($request->bank_amount_total != '') {
                    $tree4 = Tree4::find($request->bank_name);

                    $this->restriction($tree4->id, $tree4->tree4_code, $request->bank_amount_total, 0, $constant_number, $sale_invoice, 'فاتورة مبيعات تم الدفع بالبنك عن طريق عميل');
                    $this->restriction($tree4_customer->id, $tree4_customer->tree4_code, 0, $request->bank_amount_total, $constant_number, $sale_invoice, 'فاتورة مبيعات تم الدفع بالبنك عن طريق عميل');
                }
            }

            if (($request->cash_amount_total == '' || $request->bank_amount_total == '') && $request->deferend_amount != 0.0) {
                $tree4_customer = Tree4::find($request->customer_id);

                $this->restriction($tree4_customer->id, $tree4_customer->tree4_code, $request->total, 0, $constant_number, $sale_invoice, 'فاتورة مبيعات عن طريق الاجل ');
                $this->restriction(3, 420100001, 0, $request->total, $constant_number, $sale_invoice, 'فاتورة مبيعات عن طريق الاجل ');
            }

            DB::commit();

            if ($request->invoice_save_type == null) {
                # حفظ و طباعة مباشر
                return redirect()->route('permission-withdraw-stock-print', $sale_invoice);
            } else {
                #   حفظ و معاينه
                return redirect()->route('permission-withdraw-stock-print-from', $sale_invoice);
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

    public function edit( $id)
    {
        $sale_invoice=SaleInvoice::find($id);
     
        $customers = Tree4::whereTree3_code(1205)->whereStatus(1)->get();
        $stocks = Stock::statusActive()->get();
        $representatives = Tree4::where('tree3_code', '1206')->get();
        $safes = Tree4::where('tree3_code', '1202')->get();
        $banks = Tree4::where('tree3_code', '1203')->get();
        $products = Product::where('category_id',2)->with('stocks', 'units')->inRandomOrder()->take(7)->get();
        foreach ($banks as $bank) {
            $bank_no = Bank::where('name', $bank->tree4_name)->first();
            $bank->no_bank = $bank_no->no_bank;
        }

        return view('sale.permission_withdraw_stock.edit', compact('sale_invoice', 'customers', 'representatives', 'stocks', 'safes', 'banks', 'products'));
    }

    public function update(InvoicePremiWithdrawStockUpdate $request, $id)
    {
        $sale_invoice=SaleInvoice::find($id);
   
        // try {
            DB::beginTransaction();
            $invoice_status = $request->deferend_amount != '0.00' ? 0 : 1;
            $sale = $sale_invoice->details;

            $sale_invoice->delete();

            // StockDetail::where('sale_invoice_id', $sale_invoice->id)->delete();
            StockDetail::where('sale_invoice_id', $sale_invoice->id)->delete();
            foreach ($sale_invoice->details as$value) {
            InvoicepermissionWithdrawStock::where('sale_invoice_detail_id', $value->id)->delete();
            SaleInvoiceDetail::find($value->id)->delete();
            }

            $sale_invoice = SaleInvoice::create(
                attributes: [
                     'sale_invoice_type' => 4, // فاتورة اذن صرف من المخزن
                    'customer_id' => $request->get('customer_id'),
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
                ],
            );              

            foreach ($request->product_id as $index => $product_id) {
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

                $sale_invoice_detail= SaleInvoiceDetail::create(
                    attributes: [
                        'sale_invoice_id' => $sale_invoice->id,
                        'product_id'      => $product_id,
                        'qty'             => $request->qty[$index],
                        'bounce'          => $request->bounce[$index],
                        'expire_date'     => $request->expire_date[$index] ?? null,
                        'price'           => $request->price[$index],
                        'unit_id'         => $request->unit_id[$index],
                        'row_sub_total'   => $request->row_sub_total[$index],
                    ],
                );

                    InvoicepermissionWithdrawStock::create(
                    attributes: [
                        'sale_invoice_detail_id'=>$sale_invoice_detail->id,
                        'product_id'     => $product_id,
                        // 'qty'            => $request->qty[$index],
                        'invoice_number' =>$request->get('invoice_number'),
                        'invoice_date'   =>  $request->get('invoice_date'),
                        'in'             => 0,
                        'out'            => $request->qty[$index],
                        //'unit_id'        => $request->unit_id[$index],
                        'customer_id'    => $request->get('customer_id'),
                        'user_id'        => Auth::id(),
                    ],
                );                  

                $product = Product::whereId($product_id)->first();
                $product_unit = $product->units()->where('unit_id', $request->unit_id[$index])->first();
                $qty = ($request->qty[$index] + $request->bounce[$index]) * $product_unit->pivot->conversion_factor;
                if ($qty < 0) {
                    return back()->withErrors(['error' => 'الكمية المدفوعة أكبر من الكمية الموجودة في المخزن.']);
                }
                $productStock = $product->stocks()->where('stock_id', $request->stock_id)->first();

                // StockDetail::create([
                //     'product_id' => $product_id,
                //     'unit_id' => $request->unit_id[$index],
                //     'stock_id' => $request->stock_id,
                //     'sader' => $qty,
                //     'user_id' => Auth::id(),
                //     'type' => 1,
                //     'sale_invoice_id' => $sale_invoice->id,
                // ]);

                // if ($productStock) {
                //     $productCard = ProductCard::where('product_id', $product->id)->where('type', 2)->where('document_number', $sale_invoice->invoice_number)->latest()->first() ?? null;
                //     $lastProductCard = ProductCard::where('product_id', $product->id)->latest()->first() ?? null;
                //     $qtyCard = $productCard->quantity_out ?? 0;
                //     $blance = $lastProductCard->balance ?? 0;
                //     $newQuantity = $blance - $qty + $qtyCard;
                //     $product->stocks()->syncWithoutDetaching([
                //         $request->stock_id => ['quantity' => $newQuantity],
                //     ]);
                //     $productCard = new ProductCard(); // تأكد من موديل ProductCard
                //     $productCard->document_number = $sale_invoice->invoice_number;
                //     $productCard->product_id = $product->id;
                //     $productCard->note = 'تعديل على فاتورة مبيعات'; // وصف الحركة
                //     $productCard->quantity_in = 0; // الكمية الواردة
                //     $productCard->quantity_out = $qty; // لا يوجد صرف في هذه الحركة
                //     $productCard->balance = $blance - $qty + $qtyCard; // الرصيد بعد الحركة
                //     $productCard->type = 2; // نوع الحركة (قاتورة مبيعات)
                //     $productCard->save();
                // }
            }

            $last_constant_number = Restriction::max('constant_number');
            $constant_number = $last_constant_number ? $last_constant_number + 1 : 1;
            if (($request->cash_amount_total != '' || $request->bank_amount_total != '') && $request->customer_id == null) {
                if ($request->cash_amount_total != '') {
                    $tree4 = Tree4::find($request->cash_name);

                    $this->restriction(3, 420100001, 0, $request->cash_amount_total, $constant_number, $sale_invoice, 'فاتورة مبيعات تم الدفع عن طريق الكاش');
                    $this->restriction($tree4->id, $tree4->tree4_code, $request->cash_amount_total, 0, $constant_number, $sale_invoice, 'فاتورة مبيعات تم الدفع عن طريق الكاش');
                }

                if ($request->bank_amount_total != '') {
                    $tree4 = Tree4::find($request->bank_name);

                    $this->restriction(3, 420100001, 0, $request->bank_amount_total, $constant_number, $sale_invoice, 'فاتورة مبيعات تم الدفع عن طريق البنك');
                    $this->restriction($tree4->id, $tree4->tree4_code, $request->bank_amount_total, 0, $constant_number, $sale_invoice, 'فاتورة مبيعات تم الدفع عن طريق البنك');
                }
            } elseif (($request->cash_amount_total != '' || $request->bank_amount_total != '') && $request->customer_id != '') {
                $tree4_customer = Tree4::find($request->customer_id);
                $this->restriction($tree4_customer->id, $tree4_customer->tree4_code, $request->total, 0, $constant_number, $sale_invoice, 'فاتورة مبيعات عن طريق عميل');
                $this->restriction(3, 420100001, 0, $request->total, $constant_number, $sale_invoice, 'فاتورة مبيعات عن طريق عميل');

                if ($request->cash_amount_total != '') {
                    $tree4 = Tree4::find($request->cash_name);

                    $this->restriction($tree4->id, $tree4->tree4_code, $request->cash_amount_total, 0, $constant_number, $sale_invoice, 'فاتورة مبيعات تم الدفع بالكاش عن طريق عميل');
                    $this->restriction($tree4_customer->id, $tree4_customer->tree4_code, 0, $request->cash_amount_total, $constant_number, $sale_invoice, 'فاتورة مبيعات تم الدفع بالكاش عن طريق عميل');
                }
                if ($request->bank_amount_total != '') {
                    $tree4 = Tree4::find($request->bank_name);

                    $this->restriction($tree4->id, $tree4->tree4_code, $request->bank_amount_total, 0, $constant_number, $sale_invoice, 'فاتورة مبيعات تم الدفع بالبنك عن طريق عميل');
                    $this->restriction($tree4_customer->id, $tree4_customer->tree4_code, 0, $request->bank_amount_total, $constant_number, $sale_invoice, 'فاتورة مبيعات تم الدفع بالبنك عن طريق عميل');
                }
            }

            if (($request->cash_amount_total == '' || $request->bank_amount_total == '') && $request->deferend_amount != 0.0) {
                $tree4_customer = Tree4::find($request->customer_id);

                $this->restriction($tree4_customer->id, $tree4_customer->tree4_code, $request->total, 0, $constant_number, $sale_invoice, 'فاتورة مبيعات عن طريق الاجل ');
                $this->restriction(3, 420100001, 0, $request->total, $constant_number, $sale_invoice, 'فاتورة مبيعات عن طريق الاجل ');
            }

            DB::commit();

            if ($request->invoice_save_type == null) {
                # حفظ و طباعة مباشر
                return redirect()->route('permission-withdraw-stock-print', $sale_invoice);
            } else {
                #   حفظ و معاينه
                return redirect()->route('permission-withdraw-stock-print-from', $sale_invoice);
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
        try {
            DB::beginTransaction();
            
            // foreach ($sale_invoice->details as $item) {
                // $product = Product::with('stocks', 'units')->find($item->product_id);
                // $producStock = $product->stocks()->where('stock_id', $sale_invoice->stock_id)->first();
                // $conversion_factor = $product->units()->firstWhere('unit_id', $item->unit_id)->pivot->conversion_factor;
                // $qty = ($item->qty + $item->bounce) * $conversion_factor;
                // $newQuantity = $producStock->pivot->quantity + $qty;
                // $lastProductCard = ProductCard::where('product_id', $product->id)->latest()->first();
                // $blance = $lastProductCard->balance ?? 0;
                // $productCard = new ProductCard(); // تأكد من موديل ProductCard
                // $productCard->document_number = $sale_invoice->invoice_number;
                // $productCard->product_id = $product->id;
                // $productCard->note = 'حذف فاتورة مبيعات'; // وصف الحركة
                // $productCard->quantity_in = $qty; // الكمية الواردة
                // $productCard->quantity_out = 0; // لا يوجد صرف في هذه الحركة
                // $productCard->balance = $blance + $qty; // الرصيد بعد الحركة
                // $productCard->type = 2; // نوع الحركة (قاتورة مبيعات)
                // $productCard->save();
                // $product->stocks()->syncWithoutDetaching([
                //     $sale_invoice->stock_id => ['quantity' => $newQuantity],
                // ]);
            // }
            $sale_invoice=SaleInvoice::with('details')->find($id);

            // StockDetail::where('sale_invoice_id', $sale_invoice->id)->delete();
            StockDetail::where('sale_invoice_id', $sale_invoice->id)->delete();
            foreach ($sale_invoice->details as$value) {
            InvoicepermissionWithdrawStock::where('sale_invoice_detail_id', $value->id)->delete();
            SaleInvoiceDetail::find($value->id)->delete();
            }            
            $sale_invoice->delete();
            DB::commit();
            return back()->with('success_deleted', 'تم الحذف بنجاح ');
        } catch (\Exception $exception) {
            DB::rollback();
            return back()->with('error', 'حدث خطا ما يرحى المحاولة مرةاخرى');
        }
    }    
    
    private function restriction($tree_id, $tree4_code, $madin, $dain, $constant_number, $sale_invoice, $node): Restriction
    {
        return Restriction::create(
            attributes: [
                'tree4_id' => $tree_id,
                'tree4_code' => $tree4_code,
                'madin' => $madin,
                'dain' => $dain,
                'date' => today(),
                'node' => $node,
                'constant_number' => $constant_number,
                'type' => 1,
                'sale_invoice_id' => $sale_invoice->id,
                'user_id' => Auth::id(),
                'branch_id' => session('branch_id'),
            ],
        );
    } 
    
    public function print(SaleInvoice $sale_invoice)
    {
        $branch = Branch::find(session('branch_id'));
        return view('sale.permission_withdraw_stock.print', compact('sale_invoice','branch'));
    }

    public function viewPrint(SaleInvoice $sale_invoice)
    {
        $branch = Branch::find(session('branch_id'));
        return view('sale/permission_withdraw_stock/print_from_index', compact('sale_invoice','branch'));
    }    

}
