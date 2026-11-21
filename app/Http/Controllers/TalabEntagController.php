<?php

namespace App\Http\Controllers;

use Auth;
use Carbon\Carbon;
use App\Models\Bank;
use App\Models\Stock;
use App\Models\Tree4;
use App\Models\Expense;
use App\Models\Product;
use App\Models\ProductCard;
use App\Models\Restriction;
use App\Models\SaleInvoice;
use App\Models\StockDetail;
use Illuminate\Http\Request;
use App\Models\Representative;
use App\Models\PurchaseInvoice;
use App\Models\SaleInvoiceDetail;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\PurchaseInvoiceDetail;
use App\Http\Requests\Purchase\StorePurchaseRequest;
use App\Http\Requests\Purchase\UpdatePurchaseRequest;

class TalabEntagController extends Controller
{
    function index() {

        $purchase_invoices = PurchaseInvoice::where('supplier_id',null)->where([
            'branch_id'=> session('branch_id')
            ])->orderBy('id','desc')->get();

        $invoices_for_talab_entag=0;
        foreach ($purchase_invoices as $value) {
            $invoices = SaleInvoice::where('entag_ERF_id',$value->id)->get();
         
            if ($invoices->count() >= 1) {
                $invoices_for_talab_entag ++;
            }
        }
        return view('talab_entag/index', compact('purchase_invoices','invoices_for_talab_entag'));
    }

    public function show($id)
    {
        $purchase_invoice = PurchaseInvoice::with(['details.product', 'details.unit', 'stock'])
            ->where('supplier_id', null)
            ->where('branch_id', session('branch_id'))
            ->findOrFail($id);

        $sarf_invoices = SaleInvoice::where('entag_ERF_id', $purchase_invoice->id)
            ->where('sale_invoice_type', 4)
            ->orderBy('id')
            ->get();

        return view('talab_entag/show', compact('purchase_invoice', 'sarf_invoices'));
    }

    public function create()
    {

        $invoice_number = 0 ;
        // $invoice = PurchaseInvoice::latest()->first();

        // if ($invoice != null) {
        //     $invoice_number = $invoice->invoice_number +1;
        // } else {
        //     $invoice_number ++;
        // }   

         $invoice_num = PurchaseInvoice::max('invoice_number') ;
            if ($invoice_num != null) {
                $invoice = PurchaseInvoice::where('invoice_number',$invoice_num)->first();
                $invoice_number  = $invoice->invoice_number +1;
            }   else { $invoice_number   =  1;  }        

        $suppliers = Tree4::whereTree3_code(2301)->whereStatus(1)->get();
        $representatives = Representative::statusActive()->get();
        $stocks = Stock::statusActive()->get();
        $safes = Tree4::where('tree3_code', '1202')->get();
        $banks = Tree4::where('tree3_code', '1203')->get();
        // category_id = 2 منتج نهائي
        $products = Product::where('category_id','=',2)->with('stocks', 'units')->orderBy('id','desc')->get();
        foreach ($banks as $bank) {
            $bank_no = Bank::where('name', $bank->tree4_name)->first();
            $bank->no_bank = $bank_no->no_bank;
        }
       
        return view('talab_entag/create', compact('suppliers', 'representatives', 'invoice_number', 'stocks', 'safes', 'banks', 'products'));
    }

    public function store(Request $request)
    {
        try {     

         $invoice_num= PurchaseInvoice::max('invoice_number');
            if ($invoice_num != null) {
                $invoice = PurchaseInvoice::where('invoice_number',$invoice_num)->first();
                $request->invoice_number  = $invoice->invoice_number +1;
            }         

            DB::beginTransaction();
            $invoice_status = $request->deferend_amount != '' ? 0 : 1;
            $purchase_invoice = PurchaseInvoice::create(
                attributes: [
                    'entag_status_purchase' => 0, // نوع الفاتورة طلب انتاج
                    'supplier_id' => $request->get('supplier_id'),
                    'representative_id' => $request->get('representative_id'),
                    'invoice_number' => $request->get('invoice_number'),
                    'invoice_date' => $request->get('invoice_date'),
                    'stock_id' => $request->get('stock_id'),
                    'sub_total_amount' => 0,
                    'discount_amount' => $request->get('discount'),
                    'tax_amount' => 0,
                    'tax_status' => $request->get('tax_status') ? 1 : 0,
                    'total_amount' =>0,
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
                ],
            );

            foreach ($request->product_id as $index => $product_id) {
                $purchase_invoice->details()->create(
                    attributes: [
                        'product_id' => $product_id,
                        'qty' => $request->qty[$index],
                        'bounce' => 0,
                        // 'expire_date' => $request->expire_date[$index],
                        'price' => 0,
                        'unit_id' => $request->unit_id[$index],
                        'row_sub_total' => 0,
                    ],
                );

                $product = Product::whereId($product_id)->first();
                $product_unit = $product->units()->where('unit_id', $request->unit_id[$index])->first();
             
                // $qty = ((float) str_replace(',', '', $request->qty[$index]) + (float) str_replace(',', '', $request->bounce[$index])) * $product_unit->pivot->conversion_factor;
                $qty = $request->qty[$index];
                $productStock = $product->stocks()->where('stock_id', $request->stock_id)->first();

                // StockDetail::create([
                //     'product_id' => $product_id,
                //     'unit_id' => $request->unit_id[$index],
                //     'stock_id' => $request->stock_id,
                //     'wared' => $qty,
                //     'user_id' => Auth::id(),
                //     'type' => 2,
                //     'branch_id' => session('branch_id'),
                //     'purchase_invoice_id' => $purchase_invoice->id,
                // ]);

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
                    $productCard->document_number = $purchase_invoice->invoice_number;
                    $productCard->product_id = $product->id;
                    $productCard->note = 'فاتورة طلب انتاج'; // وصف الحركة
                    $productCard->quantity_in = $qty; // الكمية الواردة
                    $productCard->quantity_out = 0; // لا يوجد صرف في هذه الحركة
                    $productCard->balance = $blance + $qty; // الرصيد بعد الحركة
                    $productCard->type = 10; // نوع الحركة (قاتورةطلب انتاج')
                    $productCard->save();
                }
            }

            $last_constant_number = Restriction::max('constant_number');
            $constant_number = $last_constant_number ? $last_constant_number + 1 : 1;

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

            DB::commit();

            return redirect()->route('entag-purchase-invoice')->with('success_created', 'Product created successfully.');
        } catch (\Exception $exception) {
            DB::rollback();
            return redirect()
                ->route('entag-purchase-create')
                ->withErrors(['error' => $exception->getMessage()])
                ->withInput();
        }
    }    


    public function edit($id)
    {
         $purchase_invoice = PurchaseInvoice::findOrFail($id);

        $suppliers = Tree4::whereTree3_code(2301)->whereStatus(1)->get();
        $representatives = Representative::statusActive()->get();
        $stocks = Stock::statusActive()->get();
        $safes = Tree4::where('tree3_code', '1202')->get();
        $banks = Tree4::where('tree3_code', '1203')->get();
        // category_id = 2 منتج نهائي
        $products = Product::where('category_id','=',2)->with('stocks', 'units')->inRandomOrder()->take(5)->get();
        foreach ($banks as $bank) {
            $bank_no = Bank::where('name', $bank->tree4_name)->first();
            $bank->no_bank = $bank_no->no_bank;
        }
        
        return view('talab_entag/edit', compact('purchase_invoice', 'suppliers', 'representatives', 'stocks', 'safes', 'banks', 'products'));
    }

    public function update(Request $request)
    {
        DB::beginTransaction();

        try {
            $purchase_invoice = PurchaseInvoice::where('invoice_number', $request->invoice_number)
                ->where('branch_id', session('branch_id'))
                ->firstOrFail();

            $invoice_status = $request->deferend_amount != '' ? 0 : 1;

            $cash_amount_total = (float) str_replace(',', '', $request->get('cash_amount_total') ?: 0);
            $bank_amount_total = (float) str_replace(',', '', $request->get('bank_amount_total') ?: 0);
            $deferend_amount = (float) str_replace(',', '', $request->get('deferend_amount') ?: 0);
            $discount_amount = (float) str_replace(',', '', $request->get('discount') ?: 0);

            $purchase_invoice->update([
                'supplier_id' => $request->get('supplier_id'),
                'representative_id' => $request->get('representative_id'),
                'invoice_number' => $request->get('invoice_number'),
                'invoice_date' => $request->get('invoice_date'),
                'stock_id' => $request->get('stock_id'),
                'sub_total_amount' => 0,
                'discount_amount' => $discount_amount,
                'tax_amount' => 0,
                'tax_status' => $request->get('tax_status') ? 1 : 0,
                'total_amount' => 0,
                'status' => 1,
                'cash_name' => $request->get('cash_name'),
                'bank_name' => $request->get('bank_name'),
                'cash_amount_total' => $cash_amount_total,
                'bank_amount_total' => $bank_amount_total,
                'process_no' => $request->get('process_no'),
                'deferend_amount' => $deferend_amount,
                'invoice_status' => $invoice_status,
                'branch_id' => session('branch_id'),
                'user_id' => Auth::id(),
            ]);

            $purchase_invoice->details()->delete();

            foreach ($request->product_id as $index => $product_id) {
                $product = Product::whereId($product_id)->first();

                if (!$product) {
                    throw new \Exception('المنتج غير موجود.');
                }

                $purchase_invoice->details()->create(
                    attributes: [
                        'product_id' => $product_id,
                        'qty' => $request->qty[$index],
                        'bounce' => 0,
                        // 'expire_date' => $request->expire_date[$index],
                        'price' => 0,
                        'unit_id' => $request->unit_id[$index],
                        'row_sub_total' => 0,
                    ],
                );

                $qty = $request->qty[$index];
                $productStock = $product->stocks()->where('stock_id', $request->stock_id)->first();

                // StockDetail::create([
                //     'product_id' => $product_id,
                //     'unit_id' => $request->unit_id[$index],
                //     'stock_id' => $request->stock_id,
                //     'wared' => $qty,
                //     'user_id' => Auth::id(),
                //     'type' => 2,
                //     'purchase_invoice_id' => $purchase_invoice->id,
                // ]);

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
                    $productCard->note = ' تعديل فاتورة طلب إنتاج'; // وصف الحركة
                    $productCard->quantity_in = $qty; // الكمية الواردة
                    $productCard->quantity_out = 0; // لا يوجد صرف في هذه الحركة
                    $productCard->balance = $blance + $qty - $qtyCard; // الرصيد بعد الحركة
                    $productCard->type = 10; // نوع الحركة (قاتورة طلب انتاج)
                    $productCard->save();
                }
            }


            $last_constant_number = Restriction::max('constant_number');
            $constant_number = $last_constant_number ? $last_constant_number + 1 : 1;

            if (($request->cash_amount_total != '' || $request->bank_amount_total != '') && $request->supplier_id == null) {
                if ($request->cash_amount_total != '') {
                    $tree4 = Tree4::find($request->cash_name);

                    $this->restriction(4, 520100001, $request->cash_amount_total, 0, $constant_number, $purchase_invoice, 'فاتورة مشتريات تم الدفع عن طريق الكاش');
                    $this->restriction($tree4->id, $tree4->tree4_code, 0, $request->cash_amount_total, $constant_number, $purchase_invoice, 'فاتورة مشتريات تم الدفع عن طريق الكاش');
                }

                if ($request->bank_amount_total != '') {
                    $tree4 = Tree4::find($request->bank_name);

                    $this->restriction(4, 520100001, $request->bank_amount_total, 0, $constant_number, $purchase_invoice, 'فاتورة مشتريات تم الدفع عن طريق البنك');
                    $this->restriction($tree4->id, $tree4->tree4_code, 0, $request->bank_amount_total, $constant_number, $purchase_invoice, 'فاتورة مشتريات تم الدفع عن طريق البنك');
                }
            } elseif (($request->cash_amount_total != '' || $request->bank_amount_total != '') && $request->supplier_id != null) {
                $tree4_supplier = Tree4::find($request->supplier_id);
                $this->restriction($tree4_supplier->id, $tree4_supplier->tree4_code, 0, $request->total, $constant_number, $purchase_invoice, 'فاتورة مشتريات تم الدفع  عن طريق مورد');
                $this->restriction(4, 520100001, $request->total, 0, $constant_number, $purchase_invoice, 'فاتورة مشتريات تم الدفع عن طريق مورد');

                if ($request->cash_amount_total != '') {
                    $tree4 = Tree4::find($request->cash_name);

                    $this->restriction($tree4->id, $tree4->tree4_code, 0, $request->cash_amount_total, $constant_number, $purchase_invoice, 'فاتورة مشتريات تم الدفع بالكاش عن طريق مورد');
                    $this->restriction($tree4_supplier->id, $tree4_supplier->tree4_code, $request->cash_amount_total, 0, $constant_number, $purchase_invoice, 'فاتورة مشتريات تم الدفع بالكاش عن طريق مورد');
                }
                if ($request->bank_amount_total != '') {
                    $tree4 = Tree4::find($request->bank_name);

                    $this->restriction($tree4->id, $tree4->tree4_code, 0, $request->bank_amount_total, $constant_number, $purchase_invoice, 'فاتورة مشتريات تم الدفع بالبنك عن طريق مورد');
                    $this->restriction($tree4_supplier->id, $tree4_supplier->tree4_code, $request->bank_amount_total, 0, $constant_number, $purchase_invoice, 'فاتورة مشتريات تم الدفع بالبنك عن طريق مورد');
                }
            }

            if (($request->cash_amount_total == '' || $request->bank_amount_total == '') && $request->deferend_amount != 0.0) {
                $tree4_supplier = Tree4::find($request->supplier_id);

                $this->restriction($tree4_supplier->id, $tree4_supplier->tree4_code, 0, $request->total, $constant_number, $purchase_invoice, 'فاتورة مشتريات عن طريق الاجل ');
                $this->restriction(4, 520100001, $request->total, 0, $constant_number, $purchase_invoice, 'فاتورة مشتريات عن طريق الاجل ');
            }            
    
            DB::commit();

            return redirect()->route('entag-purchase-invoice')->with('success_updated', 'تم تحديث طلب الإنتاج بنجاح.');
        } catch (\Exception $exception) {
            DB::rollback();

            return redirect()->route('entag-purchase-invoice')
                ->withErrors(['error' => $exception->getMessage()])
                ->withInput();
        }
    }

    public function destroy( $id)
    {
        DB::beginTransaction();
        $purchase_invoice = PurchaseInvoice::with('details')->find($id);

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
            $productCard->note = 'حذف فاتورة طلب إنتاج'; // وصف الحركة
            $productCard->quantity_in = 0; // الكمية الواردة
            $productCard->quantity_out = $qty; // لا يوجد صرف في هذه الحركة
            $productCard->balance = $blance - $qty; // الرصيد بعد الحركة
            $productCard->type = 10; // نوع الحركة (قاتورة طلب إنتاج)
            $productCard->save();
            $product->stocks()->syncWithoutDetaching([
                $purchase_invoice->stock_id => ['quantity' => $newQuantity],
            ]);
        
        }

        $saleInvoices = SaleInvoice::where('entag_ERF_id',$purchase_invoice->id)->get();

        if ($saleInvoices) {
            foreach ($saleInvoices as $item) {
                SaleInvoiceDetail::where('sale_invoice_id',$item->id)->delete();
                StockDetail::where(['type' =>11,'sale_invoice_id' => $item->id])->delete();            
            }
        }
        SaleInvoice::where('entag_ERF_id',$purchase_invoice->id)->delete();
        Expense::where('entag_ERF_id',$purchase_invoice->id)->delete();
        
      
        PurchaseInvoiceDetail::where('purchase_invoice_id',$purchase_invoice->id)->delete();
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

    private function restriction($tree_id, $tree4_code, $madin, $dain, $constant_number, $purchase_invoice, $node): Restriction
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
                'type' => 2,
                'purchase_invoice_id' => $purchase_invoice->id,
                'user_id' => Auth::id(),
                'branch_id' => session('branch_id'),
            ],
        );
    } 
    
    
    function purchaseInvoicePrivewByStatus($id) {

        if ($id == 0) {
        /// طلبات قيد التنفيذ
        $purchase_invoices = PurchaseInvoice::where('entag_status_purchase',$id)
        ->where('branch_id', session('branch_id'))
        ->orderByDesc('invoice_number')->get();

        }else{
        // طلبات تم تنفيذها
        $purchase_invoices = PurchaseInvoice::where('entag_status_purchase',$id)
        ->where('branch_id', session('branch_id'))
        ->orderByDesc('invoice_number')->get();
        }

        return view('talab_entag/preview',compact('purchase_invoices','id'));

    }
    
    function report() {

        $products = Product::where('category_id', 2)->orderBy('name')->get();

        return view('talab_entag/entag_report/index', compact('products'));
    }

    function reportShow(Request $request) {

          $start = $request->start;
          $end = $request->end;        
      if ($request->report_type == 1) {
        //  الخام المستهلك حسب الفترة 
            $sale_invoices = SaleInvoice::where('entag_ERF_id','!=',null)->
            with(['details'=>function($q){
                $q->with('product');
            }])->where('entage_status',1)
              ->whereBetween('created_at',[
                Carbon::parse($start)->startOfDay(),
                Carbon::parse($end)->endOfDay()])                    
            ->with('stock','purchaseInvoice')->where('branch_id', session('branch_id'))
            ->orderBy('id', 'DESC')->get();
        
            return view('talab_entag/entag_report/show_report',compact('sale_invoices','start','end'));
        
        }else if($request->report_type == 2){
           //  الانتاج حسب الفترة
            $purchase_invoices = PurchaseInvoice::where('supplier_id',null)->
            with(['details'=>function($q){
                $q->with('product');
            }])->where('entag_status_purchase','=',1)->
            whereBetween('created_at', [
                Carbon::parse($start)->startOfDay(),
                Carbon::parse($end)->endOfDay()])                
            ->where('branch_id', session('branch_id'))
            ->orderBy('id','DESC')->get();
                     
            return view('talab_entag/entag_report/show_entag_report',compact('purchase_invoices','start','end'));

        }else if($request->report_type == 3){
            //  المصروفات الماليه للانتاج حسب الفترة
            $expenses = Expense::with('purchaseInvoice')->where('entag_ERF_id','!=',null)
            ->whereBetween('created_at', [
                Carbon::parse($start)->startOfDay(),
                Carbon::parse($end)->endOfDay()])
            ->where('branch_id', session('branch_id'))->get();

            return view('talab_entag/entag_report/expens_entag_report',compact('expenses','start','end'));

        }else if($request->report_type == 4){
            // تكلفة الانتاج حسب الفترة
            $productId = $request->product_id;

            $query = PurchaseInvoice::where('supplier_id', null)
                ->where('entag_status_purchase', 1)
                ->whereBetween('invoice_date', [$start, $end])
                ->where('branch_id', session('branch_id'))
                ->with(['details' => function ($q) use ($productId) {
                    $q->with(['product', 'unit'])
                        ->when($productId, function ($query) use ($productId) {
                            $query->where('product_id', $productId);
                        });
                }]);

            if ($productId) {
                $query->whereHas('details', function ($q) use ($productId) {
                    $q->where('product_id', $productId);
                });
            }

            $purchase_invoices = $query->orderBy('invoice_date')->orderBy('id')->get();
            $selected_product = $productId ? Product::find($productId) : null;

            return view('talab_entag/entag_report/production_cost_report', compact(
                'purchase_invoices',
                'start',
                'end',
                'selected_product'
            ));
        }
        
    }    
    
}
