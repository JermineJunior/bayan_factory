<?php

namespace App\Http\Controllers;

use App\Models\Tree4;
use App\Models\Expense;
use App\Models\Currency;
use App\Models\ExchangeRate;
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
        $expenses = Expense::with(['madin', 'currency', 'restrictions'])->where('branch_id', session('branch_id'))->orderBy('id','desc')->get();

        return view('expense.index', compact('expenses'));
    }

    public function create(): View
    {
        return $this->formView(null);
    }

    public function edit(Expense $expense): View
    {
        return $this->formView($expense);
    }

    private function formView(?Expense $expense): View
    {
        $expense?->load('restrictions');
        $banks = Tree4::where('tree3_code', 1203)->get();
        $safes = Tree4::where('tree3_code', 1202)->get();
        $madins = Tree4::get();
        $currencies = Currency::active()->orderBy('code')->get();
        $baseCurrency = Currency::base();
        $entryDate = $expense?->date?->toDateString() ?? optional($expense?->restrictions->first())->date ?? today()->toDateString();

        return view('expense.form', compact('expense', 'madins', 'banks', 'safes', 'currencies', 'baseCurrency', 'entryDate'));
    }

    public function store(StoreExpenseRequest $request): RedirectResponse|View
    {
        $baseCurrency = Currency::base();
        $currencyId = (int) $request->input('currency_id');
        $date = $request->input('date') ?: today()->toDateString();
        $rate = ExchangeRate::rateFor($currencyId, $date);

        if ($rate === null) {
            return back()->withErrors(['currency_id' => 'لا يوجد سعر صرف لهذه العملة في هذا التاريخ'])->withInput();
        }

        $rate = (float) $rate;
        $usdCurrencyId = Currency::reference()?->id;
        $usdRate = ((int) $currencyId === (int) $usdCurrencyId) ? (string) $rate : ExchangeRate::usdRateFor($date);
        $cashOriginal = (float) str_replace(',', '', (string) ($request->dain_name[0] ?? 0));
        $bankOriginal = (float) str_replace(',', '', (string) ($request->dain_name[1] ?? 0));
        $cashSdg = round($cashOriginal * $rate, 2);
        $bankSdg = round($bankOriginal * $rate, 2);

        try {
            DB::beginTransaction();
            $note = null;
            if ($request->process_no != null) {
                $note = $request->note.' رقم العملية '.'('.$request->process_no.')';
            }else{
                $note = $request->note;
            }
           
            $expense = Expense::create([
                'entag_ERF_id' => $request->entag_ERF_id,
                'madin_id' => $request->madin,
                'bank_id' => $request->dain_id[1] ?? null,
                'cach_id' => $request->dain_id[0] ?? null,
                'cach_name' => $cashSdg,
                'bank_name' => $bankSdg,
                'branch_id' => session('branch_id'),
                'date' => $date,
                'note' => $note,
                'base_currency_id' => $baseCurrency?->id,
                'currency_id' => $currencyId,
                'exchange_rate' => $rate,
                'usd_rate' => $usdRate,
                'cash_original' => $cashOriginal,
                'bank_original' => $bankOriginal,
            ]);

            $last_constant_number = Restriction::max('constant_number');
            $constant_number = $last_constant_number ? $last_constant_number + 1 : 1;

            if ($request->dain_name != null && $request->dain_id != null) {
                // مدفوع كاش
                if ($request->dain_name[0] != null) {
                    $tree4 = Tree4::find($request->dain_id[0]); // الحساب المدين
                    $tree4_customer = Tree4::find($request->madin); /// الحساب الدائن
                    $total = $cashSdg;

                    Restriction::create([
                        'tree4_id' => $tree4->id, // الحساب الدائن
                        'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => 0,  
                        'dain' => $total, 
                        'date' => $date,
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'expense_id' => $expense->id,
                        'type' => 9,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                        'base_currency_id' => $baseCurrency?->id,
                        'currency_id' => $currencyId,
                        'exchange_rate' => $rate,
                        'usd_rate' => $usdRate,
                        'madin_original' => 0,
                        'dain_original' => $cashOriginal,
                    ]); 

              
                    Restriction::create([
                        'tree4_id' => $tree4_customer->id, /// الحساب المدين
                        'tree4_code' => $tree4->tree4_code, 
                        'madin' => $total, 
                        'dain' => 0,  
                        'date' => $date,
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'expense_id' => $expense->id,
                        'type' => 9,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                        'base_currency_id' => $baseCurrency?->id,
                        'currency_id' => $currencyId,
                        'exchange_rate' => $rate,
                        'usd_rate' => $usdRate,
                        'madin_original' => $cashOriginal,
                        'dain_original' => 0,
                    ]);                     
                }

                // مدفوع بالبنك
                if ($request->dain_name[1] != null) {
                    $tree4 = Tree4::find($request->dain_id[1]); // الحساب المدين
                    $tree4_customer = Tree4::find($request->madin); /// الحساب الدائن
                    $total = $bankSdg;

                    Restriction::create([
                        'tree4_id' => $tree4->id, // الحساب الدائن
                        'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => 0,   
                        'dain' => $total, 
                        'date' => $date,
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'expense_id' => $expense->id,
                        'type' => 9,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                        'base_currency_id' => $baseCurrency?->id,
                        'currency_id' => $currencyId,
                        'exchange_rate' => $rate,
                        'usd_rate' => $usdRate,
                        'madin_original' => 0,
                        'dain_original' => $bankOriginal,
                    ]); 
              
                    Restriction::create([
                        'tree4_id' => $tree4_customer->id,  /// الحساب المدين
                        'tree4_code' => $tree4->tree4_code, 
                        'madin' => $total,
                        'dain' => 0, 
                        'date' => $date,
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'expense_id' => $expense->id,
                        'type' => 9,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                        'base_currency_id' => $baseCurrency?->id,
                        'currency_id' => $currencyId,
                        'exchange_rate' => $rate,
                        'usd_rate' => $usdRate,
                        'madin_original' => $bankOriginal,
                        'dain_original' => 0,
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
        $baseCurrency = Currency::base();
        $oldCurrencyId = $expense->currency_id;
        $oldDate = $expense->date?->toDateString();
        $oldRate = $expense->exchange_rate;
        $oldUsdRate = $expense->usd_rate;
        $currencyId = (int) $request->input('currency_id');
        $date = $request->input('date') ?: today()->toDateString();

        if ((int) $oldCurrencyId === $currencyId && $oldDate === $date && $oldRate !== null) {
            $rate = (float) $oldRate;
        } else {
            $rate = ExchangeRate::rateFor($currencyId, $date);

            if ($rate === null) {
                return back()->withErrors(['currency_id' => 'لا يوجد سعر صرف لهذه العملة في هذا التاريخ'])->withInput();
            }

            $rate = (float) $rate;
        }

        $usdCurrencyId = Currency::reference()?->id;
        if ($oldDate === $date && $oldUsdRate !== null) {
            $usdRate = (string) $oldUsdRate;
        } else {
            $usdRate = ((int) $currencyId === (int) $usdCurrencyId) ? (string) $rate : ExchangeRate::usdRateFor($date);
        }

        $cashOriginal = (float) str_replace(',', '', (string) ($request->dain_name[0] ?? 0));
        $bankOriginal = (float) str_replace(',', '', (string) ($request->dain_name[1] ?? 0));
        $cashSdg = round($cashOriginal * $rate, 2);
        $bankSdg = round($bankOriginal * $rate, 2);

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
            
            $expense = Expense::create([
                'entag_ERF_id' => $request->entag_ERF_id,
                'madin_id' => $request->madin,
                'bank_id' => $request->dain_id[1] ?? null,
                'cach_id' => $request->dain_id[0] ?? null,
                'cach_name' => $cashSdg,
                'bank_name' => $bankSdg,
                'branch_id' => session('branch_id'),
                'date' => $date,
                'note' => $note,
                'base_currency_id' => $baseCurrency?->id,
                'currency_id' => $currencyId,
                'exchange_rate' => $rate,
                'usd_rate' => $usdRate,
                'cash_original' => $cashOriginal,
                'bank_original' => $bankOriginal,
            ]);

            $last_constant_number = Restriction::max('constant_number');
            $constant_number = $last_constant_number ? $last_constant_number + 1 : 1;

            Restriction::where('expense_id',$old_expense_id)->delete();

            if ($request->dain_name != null && $request->dain_id != null) {
                // مدفوع كاش
                if ($request->dain_name[0] != null) {
                    $tree4 = Tree4::find($request->dain_id[0]); // الحساب المدين
                    $tree4_customer = Tree4::find($request->madin); /// الحساب الدائن
                    $total = $cashSdg;

                    Restriction::create([
                        'tree4_id' => $tree4->id, // الحساب الدائن
                        'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => 0,  
                        'dain' => $total, 
                        'date' => $date,
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'expense_id' => $expense->id,
                        'type' => 9,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                        'base_currency_id' => $baseCurrency?->id,
                        'currency_id' => $currencyId,
                        'exchange_rate' => $rate,
                        'usd_rate' => $usdRate,
                        'madin_original' => 0,
                        'dain_original' => $cashOriginal,
                    ]); 

              
                    Restriction::create([
                        'tree4_id' => $tree4_customer->id, /// الحساب المدين
                        'tree4_code' => $tree4->tree4_code, 
                        'madin' => $total, 
                        'dain' => 0,  
                        'date' => $date,
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'expense_id' => $expense->id,
                        'type' => 9,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                        'base_currency_id' => $baseCurrency?->id,
                        'currency_id' => $currencyId,
                        'exchange_rate' => $rate,
                        'usd_rate' => $usdRate,
                        'madin_original' => $cashOriginal,
                        'dain_original' => 0,
                    ]);                     
                }

                // مدفوع بالبنك
                if ($request->dain_name[1] != null) {
                    $tree4 = Tree4::find($request->dain_id[1]); // الحساب المدين
                    $tree4_customer = Tree4::find($request->madin); /// الحساب الدائن
                    $total = $bankSdg;

                    Restriction::create([
                        'tree4_id' => $tree4->id, // الحساب الدائن
                        'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => 0,   
                        'dain' => $total, 
                        'date' => $date,
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'expense_id' => $expense->id,
                        'type' => 9,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                        'base_currency_id' => $baseCurrency?->id,
                        'currency_id' => $currencyId,
                        'exchange_rate' => $rate,
                        'usd_rate' => $usdRate,
                        'madin_original' => 0,
                        'dain_original' => $bankOriginal,
                    ]); 
              
                    Restriction::create([
                        'tree4_id' => $tree4_customer->id,  /// الحساب المدين
                        'tree4_code' => $tree4->tree4_code, 
                        'madin' => $total,
                        'dain' => 0, 
                        'date' => $date,
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'expense_id' => $expense->id,
                        'type' => 9,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                        'base_currency_id' => $baseCurrency?->id,
                        'currency_id' => $currencyId,
                        'exchange_rate' => $rate,
                        'usd_rate' => $usdRate,
                        'madin_original' => $bankOriginal,
                        'dain_original' => 0,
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

    private function restriction($tree_id, $tree4_code, $madin, $dain, $constant_number, $expense, $node, $date = null): Restriction
    {
        return Restriction::create(
            attributes: [
                'tree4_id' => $tree_id,
                'tree4_code' => $tree4_code,
                'madin' => $madin,
                'dain' => $dain,
                'date' => $date ?? $expense->date?->toDateString() ?? today()->toDateString(),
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
