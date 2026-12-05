<?php

namespace App\Http\Controllers;

use App\Models\Tree4;
use App\Models\Currency;
use App\Models\ExchangeRate;
use Illuminate\View\View;
use App\Models\Restriction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use App\Http\Requests\Compound\StoreCompoundRequest;

class CompoundContoller extends Controller
{
    public function create(): View
    {
        $constant_number=0;
        $maxInvoiceNumber = Restriction::latest()->first();
        if ($maxInvoiceNumber != null) {
            $constant_number = $maxInvoiceNumber->constant_number +1;
        } else {
            $constant_number ++;
        }         
        $trees = Tree4::get();
        $currencies = Currency::active()->orderBy('code')->get();
        $baseCurrency = Currency::base();
        return view('compound.create', compact('constant_number','trees', 'currencies', 'baseCurrency'));
    }

    public function store(StoreCompoundRequest $request): RedirectResponse
    {
        $baseCurrency = Currency::base();
        $currencyId = (int) $request->input('currency_id');
        $rate = ExchangeRate::rateFor($currencyId, $request->date);

        if ($rate === null) {
            return back()->withErrors(['currency_id' => 'لا يوجد سعر صرف لهذه العملة في هذا التاريخ'])->withInput();
        }

        $rate = (float) $rate;
        $madinOriginals = array_map(
            fn ($value) => (float) str_replace(',', '', (string) $value),
            (array) ($request->madin ? $request->price_madin : [])
        );
        $dainOriginals = array_map(
            fn ($value) => (float) str_replace(',', '', (string) $value),
            (array) ($request->dain ? $request->price_dain : [])
        );
        $madinAmounts = array_map(fn ($value) => round($value * $rate, 2), $madinOriginals);
        $dainAmounts = array_map(fn ($value) => round($value * $rate, 2), $dainOriginals);

        $difference = round(array_sum($madinAmounts) - array_sum($dainAmounts), 2);

        if (abs($difference) <= 0.05 && $difference > 0 && $dainAmounts) {
            $last = array_key_last($dainAmounts);
            $dainAmounts[$last] = round($dainAmounts[$last] + $difference, 2);
        } elseif (abs($difference) <= 0.05 && $difference < 0 && $madinAmounts) {
            $last = array_key_last($madinAmounts);
            $madinAmounts[$last] = round($madinAmounts[$last] - $difference, 2);
        }

        try {
            DB::beginTransaction();
            foreach ((array) $request->madin as $index => $madin) {
                $madin = Tree4::find($madin);

                Restriction::create([
                    'tree4_id' => $madin->id,
                    'tree4_code' => $madin->tree4_code,
                    'madin' => $madinAmounts[$index] ?? 0,
                    'dain' => 0,
                    'date' => $request->date,
                    'node' => $request->note,
                    'constant_number' => $request->constant_number,
                    'type' => 6,
                    'branch_id' => session('branch_id'),
                    'user_id' => Auth::id(),
                    'base_currency_id' => $baseCurrency?->id,
                    'currency_id' => $currencyId,
                    'exchange_rate' => $rate,
                    'madin_original' => $madinOriginals[$index] ?? 0,
                    'dain_original' => 0,
                ]);
            }

            foreach((array) $request->dain as $index => $dain){
                $dain = Tree4::find($dain);

                Restriction::create([
                    'tree4_id' => $dain->id,
                    'tree4_code' => $dain->tree4_code,
                    'madin' => 0,
                    'dain' => $dainAmounts[$index] ?? 0,
                    'date' => $request->date,
                    'node' => $request->note,
                    'constant_number' => $request->constant_number,
                    'type' => 6,
                    'branch_id' => session('branch_id'),
                    'user_id' => Auth::id(),
                    'base_currency_id' => $baseCurrency?->id,
                    'currency_id' => $currencyId,
                    'exchange_rate' => $rate,
                    'madin_original' => 0,
                    'dain_original' => $dainOriginals[$index] ?? 0,
                ]);
            }
            DB::commit();
            return redirect()->route('daily.show',$request->constant_number)->with('success_created', 'successfully created');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('daily.index')->withErrors($e->getMessage());
        }
    }

    public function destroy(Request $request):RedirectResponse 
    {
        $operation = Restriction::find($request->id);
        $operation = $operation->where('constant_number', $operation->constant_number)->delete();
        return back()->with('success_deleted', 'successfully deleted');
    }
}
