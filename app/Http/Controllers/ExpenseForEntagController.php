<?php

namespace App\Http\Controllers;

use App\Models\Tree4;
use App\Models\Expense;
use App\Models\Restriction;
use Illuminate\Http\Request;
use App\Models\PurchaseInvoice;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Http\Requests\Expense\StoreExpenseRequest;
use Auth;

class ExpenseForEntagController extends Controller
{
    public function index()
    {
        $purchase_invoices = PurchaseInvoice::where('entag_status_purchase','=',0)
        ->where('supplier_id','=',null)
        ->where('entag_status_purchase',0)->get();

        $expenses = Expense::with('purchaseInvoice')->where('entag_ERF_id','!=',null)
        ->where('branch_id', session('branch_id'))->get();
        $banks = Tree4::where('tree3_code', 1203)->get();
        $safes = Tree4::where('tree3_code', 1202)->get();
        $madins = Tree4::get();

        return view('expense_for_entag/index', compact('expenses','purchase_invoices','madins', 'banks', 'safes'));
  
    }

    public function store(StoreExpenseRequest $request)
    {
 
        try {
            DB::beginTransaction();
            $sum = 0;
            $expense = Expense::create([
                'entag_ERF_id' => $request->entag_ERF_id,
                'madin_id' => $request->madin,
                'bank_id' => $request->dain_id[1] ?? null,
                'cach_id' => $request->dain_id[0] ?? null,
                'cach_name' => $request->dain_name[0] ?? null,
                'bank_name' => $request->dain_name[1] ?? null,
                'branch_id' => session('branch_id'),
                'note' => $request->note,
            ]);

            $last_constant_number = Restriction::max('constant_number');
            
            $constant_number = $last_constant_number ? $last_constant_number + 1 : 1;

            foreach ($request->dain_id as $index => $dainId) {
                if (!$dainId || !isset($request->dain_name[$index]) || !$request->dain_name[$index]) {
                    continue;
                }
                $dain = Tree4::findOrFail($dainId);

                $this->restriction($dain->id, $dain->tree4_code, 0, $request->dain_name[$index], $constant_number, $expense, $request->note);
                $sum += $request->dain_name[$index];
            }

            $madin = Tree4::findOrFail($request->madin);
            $this->restriction($madin->id, $madin->tree4_code, $sum, 0, $constant_number, $expense, $request->note);

            DB::commit();
            return redirect()->route('expense.show', $expense->id);
        } catch (\Exception $exception) {
            DB::rollback();
            return back()->withErrors(['error' => $exception->getMessage()]);
        }
    }

    public function show(Expense $expense)
    {
        return view('expense_for_entag/print', compact('expense'));
    }

    public function update(UpdateExpenseRequest $request, Expense $expense): RedirectResponse|View
    {
        try {
            DB::beginTransaction();
            $expense->delete();
            $sum = 0;

            $expense = Expense::create([
                'madin_id' => $request->madin,
                'bank_id' => $request->dain_id[1] ?? null,
                'cach_id' => $request->dain_id[0] ?? null,
                'cach_name' => $request->dain_name[0] ?? null,
                'bank_name' => $request->dain_name[1] ?? null,
                'branch_id' => session('branch_id'),
                'note' => $request->note,
            ]);

            $last_constant_number = Restriction::max('constant_number');
            $constant_number = $last_constant_number ? $last_constant_number + 1 : 1;

            foreach ($request->dain_id as $index => $dainId) {
                if (!$dainId || !isset($request->dain_name[$index]) || !$request->dain_name[$index]) {
                    continue;
                }
                $dain = Tree4::findOrFail($dainId);

                $this->restriction($dain->id, $dain->tree4_code, 0, $request->dain_name[$index], $constant_number, $expense, $request->note);
                $sum += $request->dain_name[$index];
            }

            $madin = Tree4::findOrFail($request->madin);
            $this->restriction($madin->id, $madin->tree4_code, $sum, 0, $constant_number, $expense, $request->note);

            DB::commit();
            return redirect()->route('expense.show', $expense->id);
        } catch (\Exception $exception) {
            DB::rollback();
            return back()->withErrors(['error' => $exception->getMessage()]);
        }
    }

    public function destroy(Expense $expense)
    {
        try {
            DB::beginTransaction();
            $expense->delete();
            DB::commit();
            return back()->with('success_deleted', 'successfully deleted');
        } catch (\Exception $exception) {
            DB::rollback();
            return back()->withErrors(['error' => $exception->getMessage()]);
        }
    }

    private function restriction($tree_id, $tree4_code, $madin, $dain, $constant_number, $expense, $node): Restriction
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
                'expense_id' => $expense->id,
                'type' => 9,
                'branch_id' => session('branch_id'),
                'user_id' => Auth::id(),
            ],
        );
    }    
}
