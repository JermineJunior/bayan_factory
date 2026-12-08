<?php

namespace App\Http\Controllers;

use App\Models\Tree4;
use App\Models\Expense;
use App\Models\Currency;
use App\Models\ExchangeRate;
use App\Models\Restriction;
use Illuminate\Http\Request;
use App\Models\PurchaseInvoice;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Expense\StoreExpenseRequest;
use App\Http\Requests\Expense\UpdateExpenseRequest;
use Auth;

class ExpenseForEntagController extends Controller
{
    public function index()
    {
        $expenses = Expense::with(['purchaseInvoice', 'currency', 'restrictions'])->where('entag_ERF_id','!=',null)
        ->where('branch_id', session('branch_id'))->get();

        return view('expense_for_entag/index', compact('expenses'));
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
        $purchase_invoices = PurchaseInvoice::where('entag_status_purchase','=',0)
            ->where('supplier_id','=',null)
            ->where('entag_status_purchase',0)->get();
        $banks = Tree4::where('tree3_code', 1203)->get();
        $safes = Tree4::where('tree3_code', 1202)->get();
        $madins = Tree4::get();
        $currencies = Currency::active()->orderBy('code')->get();
        $baseCurrency = Currency::base();
        $entryDate = $expense?->date?->toDateString() ?? optional($expense?->restrictions->first())->date ?? today()->toDateString();

        return view('expense_for_entag.form', compact('expense', 'purchase_invoices', 'madins', 'banks', 'safes', 'currencies', 'baseCurrency', 'entryDate'));
    }

    public function store(StoreExpenseRequest $request)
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
            $sum = 0;
            $sumOriginal = 0;
            $expense = Expense::create([
                'entag_ERF_id' => $request->entag_ERF_id,
                'madin_id' => $request->madin,
                'bank_id' => $request->dain_id[1] ?? null,
                'cach_id' => $request->dain_id[0] ?? null,
                'cach_name' => $cashSdg,
                'bank_name' => $bankSdg,
                'branch_id' => session('branch_id'),
                'date' => $date,
                'note' => $request->note,
                'base_currency_id' => $baseCurrency?->id,
                'currency_id' => $currencyId,
                'exchange_rate' => $rate,
                'usd_rate' => $usdRate,
                'cash_original' => $cashOriginal,
                'bank_original' => $bankOriginal,
            ]);

            $last_constant_number = Restriction::max('constant_number');
            
            $constant_number = $last_constant_number ? $last_constant_number + 1 : 1;

            foreach ($request->dain_id as $index => $dainId) {
                if (!$dainId || !isset($request->dain_name[$index]) || !$request->dain_name[$index]) {
                    continue;
                }
                $dain = Tree4::findOrFail($dainId);
                $original = (float) str_replace(',', '', (string) $request->dain_name[$index]);
                $amount = round($original * $rate, 2);

                $this->restriction($dain->id, $dain->tree4_code, 0, $amount, $constant_number, $expense, $request->note, $baseCurrency?->id, $currencyId, $rate, $usdRate, $date, 0, $original);
                $sum += $amount;
                $sumOriginal += $original;
            }

            $madin = Tree4::findOrFail($request->madin);
            $this->restriction($madin->id, $madin->tree4_code, $sum, 0, $constant_number, $expense, $request->note, $baseCurrency?->id, $currencyId, $rate, $usdRate, $date, $sumOriginal, 0);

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
            $oldExpenseId = $expense->id;
            $expense->delete();
            Restriction::where('expense_id', $oldExpenseId)->delete();
            $sum = 0;
            $sumOriginal = 0;

            $expense = Expense::create([
                'entag_ERF_id' => $request->entag_ERF_id,
                'madin_id' => $request->madin,
                'bank_id' => $request->dain_id[1] ?? null,
                'cach_id' => $request->dain_id[0] ?? null,
                'cach_name' => $cashSdg,
                'bank_name' => $bankSdg,
                'branch_id' => session('branch_id'),
                'date' => $date,
                'note' => $request->note,
                'base_currency_id' => $baseCurrency?->id,
                'currency_id' => $currencyId,
                'exchange_rate' => $rate,
                'usd_rate' => $usdRate,
                'cash_original' => $cashOriginal,
                'bank_original' => $bankOriginal,
            ]);

            $last_constant_number = Restriction::max('constant_number');
            $constant_number = $last_constant_number ? $last_constant_number + 1 : 1;

            foreach ($request->dain_id as $index => $dainId) {
                if (!$dainId || !isset($request->dain_name[$index]) || !$request->dain_name[$index]) {
                    continue;
                }
                $dain = Tree4::findOrFail($dainId);
                $original = (float) str_replace(',', '', (string) $request->dain_name[$index]);
                $amount = round($original * $rate, 2);

                $this->restriction($dain->id, $dain->tree4_code, 0, $amount, $constant_number, $expense, $request->note, $baseCurrency?->id, $currencyId, $rate, $usdRate, $date, 0, $original);
                $sum += $amount;
                $sumOriginal += $original;
            }

            $madin = Tree4::findOrFail($request->madin);
            $this->restriction($madin->id, $madin->tree4_code, $sum, 0, $constant_number, $expense, $request->note, $baseCurrency?->id, $currencyId, $rate, $usdRate, $date, $sumOriginal, 0);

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

    private function restriction($tree_id, $tree4_code, $madin, $dain, $constant_number, $expense, $node, $baseCurrencyId = null, $currencyId = null, $rate = 1, $usdRate = null, $date = null, $madinOriginal = 0, $dainOriginal = 0): Restriction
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
                'base_currency_id' => $baseCurrencyId,
                'currency_id' => $currencyId,
                'exchange_rate' => $rate,
                'usd_rate' => $usdRate,
                'madin_original' => $madinOriginal,
                'dain_original' => $dainOriginal,
            ],
        );
    }    
}
