<?php

namespace App\Http\Controllers;

use App\Models\Tree4;
use App\Models\Expense;
use Illuminate\View\View;
use App\Models\Restriction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use App\Http\Requests\Expense\StoreExpenseRequest;
use App\Http\Requests\Expense\UpdateExpenseRequest;

class ExpenseController extends Controller
{
    public function index(): View
    {
        $expenses = Expense::with('madin')->where('branch_id', session('branch_id'))->orderBy('id','desc')->get();
        $banks = Tree4::where('tree3_code', 1203)->get();
        $safes = Tree4::where('tree3_code', 1202)->get();
        $madins = Tree4::get();
     
        return view('expense.index', compact('expenses', 'madins', 'banks', 'safes'));
    }

    public function store(StoreExpenseRequest $request): RedirectResponse|View
    {
       
        try {
            DB::beginTransaction();
            $note = null;
            if ($request->process_no != null) {
                $note = $request->note.' رقم العملية '.'('.$request->process_no.')';
            }else{
                $note = $request->note;
            }
           
            $sum = 0;
            $expense = Expense::create([
                'madin_id' => $request->madin,
                'bank_id' => $request->dain_id[1] ?? null,
                'cach_id' => $request->dain_id[0] ?? null,
                'cach_name' => $request->dain_name[0] ?? null,
                'bank_name' => $request->dain_name[1] ?? null,
                'branch_id' => session('branch_id'),
                'note' => $note,
            ]);

            $last_constant_number = Restriction::max('constant_number');
            $constant_number = $last_constant_number ? $last_constant_number + 1 : 1;

            if ($request->dain_name != null && $request->dain_id != null) {
                // مدفوع كاش
                if ($request->dain_name[0] != null) {
                    $tree4 = Tree4::find($request->dain_id[0]); // الحساب المدين
                    $tree4_customer = Tree4::find($request->madin); /// الحساب الدائن
                    $total = $request->dain_name[0] ;

                    Restriction::create([
                        'tree4_id' => $tree4->id, // الحساب الدائن
                        'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => 0,  
                        'dain' => $total, 
                        'date' => today(),
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'expense_id' => $expense->id,
                        'type' => 9,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]); 

              
                    Restriction::create([
                        'tree4_id' => $tree4_customer->id, /// الحساب المدين
                        'tree4_code' => $tree4->tree4_code, 
                        'madin' => $total, 
                        'dain' => 0,  
                        'date' => today(),
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'expense_id' => $expense->id,
                        'type' => 9,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);                     
                }

                // مدفوع بالبنك
                if ($request->dain_name[1] != null) {
                    $tree4 = Tree4::find($request->dain_id[1]); // الحساب المدين
                    $tree4_customer = Tree4::find($request->madin); /// الحساب الدائن
                    $total = $request->dain_name[1] ;

                    Restriction::create([
                        'tree4_id' => $tree4->id, // الحساب الدائن
                        'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => 0,   
                        'dain' => $total, 
                        'date' => today(),
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'expense_id' => $expense->id,
                        'type' => 9,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]); 
              
                    Restriction::create([
                        'tree4_id' => $tree4_customer->id,  /// الحساب المدين
                        'tree4_code' => $tree4->tree4_code, 
                        'madin' => $total,
                        'dain' => 0, 
                        'date' => today(),
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'expense_id' => $expense->id,
                        'type' => 9,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]); 
                }
            }             

            // foreach ($request->dain_id as $index => $dainId) {
            //     if (!$dainId || !isset($request->dain_name[$index]) || !$request->dain_name[$index]) {
            //         continue;
            //     }
            //     $dain = Tree4::findOrFail($dainId);

            //     $this->restriction($dain->id, $dain->tree4_code, 0, $request->dain_name[$index], $constant_number, $expense, $request->note);
            //     $sum += $request->dain_name[$index];
            // }

            // $madin = Tree4::findOrFail($request->madin);
            // $this->restriction($madin->id, $madin->tree4_code, $sum, 0, $constant_number, $expense, $request->note);

            DB::commit();
            return redirect()->route('expense.show', $expense->id);
        } catch (\Exception $exception) {
            DB::rollback();
            return back()->withErrors(['error' => $exception->getMessage()]);
        }
    }

    public function show(Expense $expense): View
    {
        return view('expense.print', compact('expense'));
    }

    public function update(UpdateExpenseRequest $request, Expense $expense): RedirectResponse|View
    {
        try {
            DB::beginTransaction();

            $old_expense_id = $expense->id;
            $expense->delete();
            $note = null;
            if ($request->process_no != null) {
                $note = $request->note.' رقم العملية '.'('.$request->process_no.')';
            }else{
                $note = $request->note;
            }
            
            $sum = 0;
            $expense = Expense::create([
                'madin_id' => $request->madin,
                'bank_id' => $request->dain_id[1] ?? null,
                'cach_id' => $request->dain_id[0] ?? null,
                'cach_name' => $request->dain_name[0] ?? null,
                'bank_name' => $request->dain_name[1] ?? null,
                'branch_id' => session('branch_id'),
                'note' => $note,
            ]);

            $last_constant_number = Restriction::max('constant_number');
            $constant_number = $last_constant_number ? $last_constant_number + 1 : 1;

            Restriction::where('expense_id',$old_expense_id)->delete();

            if ($request->dain_name != null && $request->dain_id != null) {
                // مدفوع كاش
                if ($request->dain_name[0] != null) {
                    $tree4 = Tree4::find($request->dain_id[0]); // الحساب المدين
                    $tree4_customer = Tree4::find($request->madin); /// الحساب الدائن
                    $total = $request->dain_name[0] ;

                    Restriction::create([
                        'tree4_id' => $tree4->id, // الحساب الدائن
                        'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => 0,  
                        'dain' => $total, 
                        'date' => today(),
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'expense_id' => $expense->id,
                        'type' => 9,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]); 

              
                    Restriction::create([
                        'tree4_id' => $tree4_customer->id, /// الحساب المدين
                        'tree4_code' => $tree4->tree4_code, 
                        'madin' => $total, 
                        'dain' => 0,  
                        'date' => today(),
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'expense_id' => $expense->id,
                        'type' => 9,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]);                     
                }

                // مدفوع بالبنك
                if ($request->dain_name[1] != null) {
                    $tree4 = Tree4::find($request->dain_id[1]); // الحساب المدين
                    $tree4_customer = Tree4::find($request->madin); /// الحساب الدائن
                    $total = $request->dain_name[1] ;

                    Restriction::create([
                        'tree4_id' => $tree4->id, // الحساب الدائن
                        'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => 0,   
                        'dain' => $total, 
                        'date' => today(),
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'expense_id' => $expense->id,
                        'type' => 9,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]); 
              
                    Restriction::create([
                        'tree4_id' => $tree4_customer->id,  /// الحساب المدين
                        'tree4_code' => $tree4->tree4_code, 
                        'madin' => $total,
                        'dain' => 0, 
                        'date' => today(),
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'expense_id' => $expense->id,
                        'type' => 9,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                    ]); 
                }
            }                

            // foreach ($request->dain_id as $index => $dainId) {
            //     if (!$dainId || !isset($request->dain_name[$index]) || !$request->dain_name[$index]) {
            //         continue;
            //     }
            //     $dain = Tree4::findOrFail($dainId);

            //     $this->restriction($dain->id, $dain->tree4_code, 0, $request->dain_name[$index], $constant_number, $expense, $request->note);
            //     $sum += $request->dain_name[$index];
            // }

            // $madin = Tree4::findOrFail($request->madin);
            // $this->restriction($madin->id, $madin->tree4_code, $sum, 0, $constant_number, $expense, $request->note);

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
            /////////////// حذف كل العمليات الحسابيه المتعلقه بالحركة /////////////
            Restriction::where('expense_id',$expense->id)->delete();
            /////////////// حذف كل العمليات الحسابيه المتعلقه بالحركة /////////////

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
