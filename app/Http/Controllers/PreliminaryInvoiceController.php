<?php

namespace App\Http\Controllers;

use App\Models\Stock;
use App\Models\Tree4;
use App\Models\Product;
use Illuminate\View\View;
use App\Models\ProductCard;
use App\Models\Restriction;
use App\Models\SaleInvoice;
use App\Models\StockDetail;
use App\Models\PreliminaryInvoice;
use App\Models\Customer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use App\Http\Requests\SaleInvoiceReturn\StoreSaleInvoiceReturnRequest;
use App\Http\Requests\PreliminaryInvoice\StorePreliminaryInvoiceRequest;

class PreliminaryInvoiceController extends Controller
{
    public function index(): View
    {
        $preliminaryInvoices = PreliminaryInvoice::where('branch_id', session('branch_id'))
        ->orderByDesc('id','desc')->get();
        return view('preliminaryInvoice.index', compact('preliminaryInvoices'));
    }

    public function create(): View
    {
        $invoice_number=0;
        $invoice = PreliminaryInvoice::latest()->first();
        if ($invoice != null) {
            $invoice_number = $invoice->invoice_number +1;
        } else {
            $invoice_number ++;
        }   
    
        $customers = Tree4::whereTree3_code(1205)->whereStatus(1)->get();
        $representatives = Tree4::whereTree3_code(1206)->whereStatus(1)->get();
        $customerRepresentativeMap = Customer::whereNotNull('tree4_id')
            ->whereNotNull('representative_id')
            ->pluck('representative_id', 'tree4_id');
        // category_id = 2  منتج نهائى
        $products = Product::where('category_id',2)
        ->with('stocks', 'units')->orderBy('id','desc')
        ->where('status', 1)->get();
        $stocks = Stock::statusActive()->get();
        return view('preliminaryInvoice.create', compact('customers', 'stocks', 'invoice_number', 'representatives', 'products', 'customerRepresentativeMap'));
    }

    public function store(StorePreliminaryInvoiceRequest $request): RedirectResponse
    {
        // try {
            DB::beginTransaction();

        $invoice_number=0;
        $invoice = SaleInvoice::latest()->first();
        if ($invoice != null) {
            $invoice_number = $invoice->invoice_number +1;
        } else {
            $invoice_number ++;
        }            

            $preliminary_invoice = PreliminaryInvoice::create([
                'customer_id' => $request->customer_id,
                'representative_id' => $request->representative_id,
                'invoice_date' => $request->invoice_date,
                'invoice_number' => $invoice_number,
                'stock_id' => $request->stock_id,
                'sub_total_amount' => $request->sub_total,
                'discount_amount' => $request->discount,
                'tax_amount' => $request->tax,
                'tax_status' => $request->get('tax_status') ? 1 : 0,
                'total_amount' => $request->total,
                'branch_id' => session('branch_id'),
            ]);

            foreach ($request->product_id as $index => $product_id) {
                $preliminary_invoice->details()->create(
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
            }

            DB::commit();

            if ($request->invoice_save_type == null) {
                # حفظ و طباعة مباشر
                return redirect()->route('preliminaryInvoice-invoice-print', $preliminary_invoice);
            } else {
                #   حفظ و معاينه
                return redirect()->route('preliminaryInvoice-invoice-print-from', $preliminary_invoice);
            }                  

            // return redirect()->route('preliminaryInvoice.create')->with('success_created', 'successfully created');
        // } catch (\Exception $e) {
        //     DB::rollback();
        //     return redirect()->route('PreliminaryInvoice.index')->withErrors($e->getMessage());
        // }
    }

    public function transform(PreliminaryInvoice $preliminaryInvoice): View
    {
        $customers = Tree4::whereTree3_code(1205)->whereStatus(1)->get();
        // category_id = 2  منتج نهائى
        $products = Product::where('category_id',2)
        ->with('stocks', 'units')->orderBy('id','desc')
        ->where('status', 1)->get();        $representatives = Tree4::where('tree3_code', '1206')->get();
        $safes = Tree4::where('tree3_code', '1202')->get();
        $banks = Tree4::where('tree3_code', '1203')->get();
        $stocks = Stock::statusActive()->get();
        return view('preliminaryInvoice.transform', compact('preliminaryInvoice', 'representatives', 'products', 'customers', 'safes', 'banks', 'stocks'));
    }

    public function transform_store(PreliminaryInvoice $preliminaryInvoice, StoreSaleInvoiceReturnRequest $request): RedirectResponse
    {
        try {
            DB::beginTransaction();

            $preliminaryInvoice->delete();

            $invoice_status = $request->deferend_amount != '' ? 0 : 1;
            $sale_invoice = SaleInvoice::create(
                attributes: [
                    'customer_id' => $request->get('customer_id'),
                    'invoice_number' => $request->get('invoice_number'),
                    'stock_id' => $request->get('stock_id'),
                    'invoice_date' => $request->get('invoice_date'),
                    'sub_total_amount' => $request->get('sub_total'),
                    'discount_amount' => $request->get('discount'),
                    'tax_amount' => $request->get('tax'),
                    'total_amount' => $request->get('total'),
                    'payment_status' => $request->get('payment_status'),
                    'status' => 1,
                    'payment_method' => $request->get('payment_method'),
                    'cash_id' => $request->get('cash_id'),
                    'bank_id' => $request->get('bank_id'),
                    'cash_amount' => $request->get('cash_amount'),
                    'bank_amount' => $request->get('bank_amount'),
                    'branch_id' => session('branch_id'),
                    'invoice_status' => $invoice_status,
                ],
            );

            foreach ($request->product_id as $index => $product_id) {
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

            if ($request->payment_status == 0 && $request->customer_id == null) {
                $id = $request->cash_id != null ? $request->cash_id : ($request->bank_id != null ? $request->bank_id : '');
                if ($request->payment_method == 1 || $request->payment_method == 2) {
                    $tree4 = Tree4::find($id);

                    $this->restriction(3, 420100001, 0, $request->total, $constant_number, $sale_invoice, 'فاتورة مبيعات تم الدفع عن طريق الكاش');
                    $this->restriction($tree4->id, $tree4->tree4_code, $request->total, 0, $constant_number, $sale_invoice, 'فاتورة مبيعات تم الدفع عن طريق الكاش');
                } elseif ($request->payment_method == 3) {
                    $tree4_cash = Tree4::find($request->cash_id);
                    $tree4_bank = Tree4::find($request->bank_id);

                    $this->restriction(3, 420100001, 0, $request->total, $constant_number, $sale_invoice, 'فاتورة مبيعات تم الدفع عن طريق الكاش');
                    $this->restriction($tree4_cash->id, $tree4_cash->tree4_code, $request->cash_amount, 0, $constant_number, $sale_invoice, 'فاتورة مبيعات تم الدفع عن طريق الكاش');
                    $this->restriction($tree4_bank->id, $tree4_bank->tree4_code, $request->bank_amount, 0, $constant_number, $sale_invoice, 'فاتورة مبيعات تم الدفع عن طريق الكاش');
                }
            } elseif ($request->payment_status == 0 && $request->customer_id != null) {
                $tree4_customer = Tree4::find($request->customer_id);
                $id = $request->cash_id != null ? $request->cash_id : ($request->bank_id != null ? $request->bank_id : '');
                if ($request->payment_method == 1 || $request->payment_method == 2) {
                    $tree4 = Tree4::find($id);

                    $this->restriction($tree4_customer->id, $tree4_customer->tree4_code, $request->total, 0, $constant_number, $sale_invoice, 'فاتورة مبيعات تم الدفع بالكاش عن طريق عميل');
                    $this->restriction(3, 420100001, 0, $request->total, $constant_number, $sale_invoice, 'فاتورة مبيعات تم الدفع بالكاش عن طريق عميل');
                    $this->restriction($tree4->id, $tree4->tree4_code, $request->total, 0, $constant_number, $sale_invoice, 'فاتورة مبيعات تم الدفع بالكاش عن طريق عميل');
                    $this->restriction($tree4_customer->id, $tree4_customer->tree4_code, 0, $request->total, $constant_number, $sale_invoice, 'فاتورة مبيعات تم الدفع بالكاش عن طريق عميل');
                } elseif ($request->payment_method == 3) {
                    $tree4_cash = Tree4::find($request->cash_id);
                    $tree4_bank = Tree4::find($request->bank_id);

                    $this->restriction($tree4_customer->id, $tree4_customer->tree4_code, $request->total, 0, $constant_number, $sale_invoice, 'فاتورة مبيعات تم الدفع بالكاش عن طريق عميل');
                    $this->restriction(3, 420100001, 0, $request->total, $constant_number, $sale_invoice, 'فاتورة مبيعات تم الدفع بالكاش عن طريق عميل');
                    $this->restriction($tree4_cash->id, $tree4_cash->tree4_code, $request->cash_amount, 0, $constant_number, $sale_invoice, 'فاتورة مبيعات تم الدفع بالكاش عن طريق عميل');
                    $this->restriction($tree4_customer->id, $tree4_customer->tree4_code, 0, $request->cash_amount, $constant_number, $sale_invoice, 'فاتورة مبيعات تم الدفع بالكاش عن طريق عميل');
                    $this->restriction($tree4_bank->id, $tree4_bank->tree4_code, $request->bank_amount, 0, $constant_number, $sale_invoice, 'فاتورة مبيعات تم الدفع بالكاش عن طريق عميل');
                    $this->restriction($tree4_customer->id, $tree4_customer->tree4_code, 0, $request->bank_amount, $constant_number, $sale_invoice, 'فاتورة مبيعات تم الدفع بالكاش عن طريق عميل');
                }
            } elseif ($request->payment_status == 1 && $request->customer_id != null) {
                $tree4_customer = Tree4::find($request->customer_id);

                $this->restriction($tree4_customer->id, $tree4_customer->tree4_code, $request->total, 0, $constant_number, $sale_invoice, 'فاتورة مبيعات عن طريق الاجل ');
                $this->restriction(3, 420100001, 0, $request->total, $constant_number, $sale_invoice, 'فاتورة مبيعات عن طريق الاجل ');
            }

            DB::commit();

            if ($request->invoice_save_type == null) {
                # حفظ و طباعة مباشر
                return redirect()->route('sale_invoice.print', $sale_invoice);
            } else {
                #   حفظ و معاينه
                return redirect()->route('sale-invoice-print-from', $sale_invoice);
            }                  

            // return redirect()->route('sale_invoice.index')->with('success_created', 'Product created successfully.');
        } catch (\Exception $exception) {
            DB::rollback();
            return redirect()
                ->route('sale_invoice.index')
                ->withErrors(['error' => $exception->getMessage()])
                ->withInput();
        }
    }

    public function destroy(PreliminaryInvoice $preliminaryInvoice): RedirectResponse
    {
        $preliminaryInvoice->delete();

        return back()->with('success_deleted', 'Product deleted successfully.');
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
                'branch_id' => session('branch_id'),
                'user_id' => Auth::id(),
            ],
        );
    }

    public function print(PreliminaryInvoice $sale_invoice)
    {
        return view('preliminaryInvoice/print', compact('sale_invoice'));
    }

    public function viewPrint(PreliminaryInvoice $sale_invoice)
    {
 
        // $branch = Branch::find(session('branch_id'));
        return view('preliminaryInvoice/print_from_index', compact('sale_invoice'));
    }         
}
