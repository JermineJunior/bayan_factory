<?php

namespace App\Http\Controllers;

use Auth;
use App\Models\Bank;
use App\Models\Stock;
use App\Models\Tree4;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Unit;
use App\Models\ProductCard;
use App\Models\Restriction;
use App\Models\SaleInvoice;
use App\Models\StockDetail;
use App\Models\ProductUnits;
use Illuminate\Http\Request;
use App\Models\Representative;
use App\Models\PurchaseInvoice;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;

class EatmadTalabControler extends Controller
{
    function index() {
     
        $purchase_invoices = PurchaseInvoice::where('supplier_id',null)->orderBy('id','desc')
        ->where('branch_id', session('branch_id'))->get();
        return view('eatmad_talab/index', compact('purchase_invoices'));
    }

    public function create()
    {

        $invoice_number = PurchaseInvoice::max('invoice_number') + 1;
        $suppliers = Tree4::whereTree3_code(2301)->whereStatus(1)->get();
        $representatives = Representative::statusActive()->get();
        $stocks = Stock::statusActive()->get();
        $safes = Tree4::where('tree3_code', '1202')->get();
        $banks = Tree4::where('tree3_code', '1203')->get();
        $products = Product::with('stocks', 'units')->inRandomOrder()->take(5)->get();
        foreach ($banks as $bank) {
            $bank_no = Bank::where('name', $bank->tree4_name)->first();
            $bank->no_bank = $bank_no->no_bank;
        }
        return view('eatmad_talab/create', compact('suppliers', 'representatives', 'invoice_number', 'stocks', 'safes', 'banks', 'products'));
    }    


    function review($id) {
        $purchase_invoices = PurchaseInvoice::with('details')->where('branch_id', session('branch_id'))
        ->orderByDesc('invoice_number')->find($id);

        $sale_invoices = SaleInvoice::with('details')->where('entag_ERF_id',$purchase_invoices->id)->get();
        $total_amount = SaleInvoice::with('details')->where('entag_ERF_id',$purchase_invoices->id)->sum('total_amount');;
        $total_expenses_cash = Expense::with('purchaseInvoice')
        ->where('entag_ERF_id',$purchase_invoices->id)->sum('cach_name');
        $total_expenses_bank = Expense::with('purchaseInvoice')
        ->where('entag_ERF_id',$purchase_invoices->id)->sum('bank_name');

        $quantity=0;
        $unit_name='';
        foreach ($purchase_invoices->details as $item) {
            $unit_name = Unit::find($item->unit_id)->name;
            $quantity += $item->qty;
        }

        $total_cost = $total_amount +$total_expenses_cash +$total_expenses_bank;
        $price_unit = $total_cost/$quantity;
       
        $expenses = Expense::with('purchaseInvoice')->where('entag_ERF_id',$purchase_invoices->id)
        ->where('branch_id', session('branch_id'))->get();
     
        return view('eatmad_talab/review', compact('purchase_invoices',
        'sale_invoices','expenses','total_cost','price_unit','unit_name'));

    }

    function publishTalab($id) {
 
        DB::beginTransaction();
        $purchase_invoice = PurchaseInvoice::with('details')->find($id);
        $purchase_invoice->update(['entag_status_purchase'=>1]);

        ////////////// فواتير الخام المصروف للطلبية /////////////
        $sale_invoices = SaleInvoice::with('details')->where('entag_ERF_id',$purchase_invoice->id)->get();

        foreach ($sale_invoices as $key => $value) {
            $sale_invoice = SaleInvoice::find($value->id);
            $sale_invoice->update(['entage_status'=>1]);         
        }
   

        //////////  جمع اجمالي صرف الخام للطلبية  + جمع إجمالي المصروفات للطلبية  ////////////
        $total_amount = SaleInvoice::where('entag_ERF_id',$purchase_invoice->id)->sum('total_amount');
        $payed_cash = Expense::where('entag_ERF_id',$purchase_invoice->id)->sum('cach_name');
        $payed_bank = Expense::where('entag_ERF_id',$purchase_invoice->id)->sum('bank_name');
        $expenses_aount = $payed_cash+$payed_bank;
        $total_amount = $total_amount+ $expenses_aount;

        $price_befor =0;
        $price_after =0;
        foreach ($purchase_invoice->details as $value) {
        
                $product = Product::with('stocks','units')->find($value->product_id);
                $product_units = ProductUnits::where('product_id',$value->product_id)->get();

                /// حساب 40% من سعر الطوبه الحالي واضافة ال 40% الي سعر الطوبة ا
                $total = $total_amount / $value->qty; // حساب سعر الطوبة
                $price = $total + $total * 0.4; /// سعر الطوبة + 40% من سعر الطوبة 

                /////////// تحديث سعر المنتج /////////////
                foreach ($product_units as $key => $unit) {
                    $price_befor = $unit->price;
                    $unit = ProductUnits::find($unit->id);
                    $unit->update(['price'=>$price,'price_purchase'=>$price]);
                    $price_after = $price;
                }
                /////////// تحديث سعر المنتج /////////////

                $product_unit = $product->units()->where('unit_id', $value->unit_id)->first();
                
                $qty = ((float) str_replace(',', '', $value->qty) + 
                (float) str_replace(',', '', $value->bounce)) * $product_unit->pivot->conversion_factor;

                $productStock = $product->stocks()->where('stock_id', $product->stocks[0]->id)->first();

                StockDetail::create([
                    'product_id' => $value->product_id,
                    'unit_id' => $value->unit_id,
                    'stock_id' => $product->stocks[0]->id,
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
                        $product->stocks[0]->id => ['quantity' => $newQuantity],
                    ]);
                    $productCard = new ProductCard(); // تأكد من موديل ProductCard
                    $productCard->document_number = $purchase_invoice->invoice_number;
                    $productCard->product_id = $product->id;
                    $productCard->note = 'فاتورة إعتماد طلبيه رقم'.' '.$purchase_invoice->invoice_number; // وصف الحركة
                    $productCard->quantity_in = $qty; // الكمية الواردة
                    $productCard->quantity_out = 0; // لا يوجد صرف في هذه الحركة
                    $productCard->balance = $blance + $qty; // الرصيد بعد الحركة
                    $productCard->type = 10; // نوع الحركة (قاتورة إعتماد طلبيه)
                    $productCard->save();
                }

        }

        $purchase_invoice->update(['total_cost' =>$total_amount ,
        'price_befor'=>$price_befor,'price_after'=>$price_after]);

            // $last_constant_number = Restriction::max('constant_number');
            // $constant_number = $last_constant_number ? $last_constant_number + 1 : 1;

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
        
        // $expenses = Expense::with('purchaseInvoice')->where('entag_ERF_id',$purchase_invoice->id)
        // ->where('branch_id', session('branch_id'))->get();
  
      return back()->with('success_deleted', 'تم إعتماد الطلب بنجاح');
        // return view('eatmad_talab/review', compact('purchase_invoices','sale_invoices','expenses'));

    }


    
}
