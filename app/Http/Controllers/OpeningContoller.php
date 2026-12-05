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
use App\Http\Requests\Opening\StoreOpeningRequest;

class OpeningContoller extends Controller
{
    public function index(): View
    {
        $operations = Restriction::with(['tree4', 'currency'])->where('branch_id',session('branch_id'))
        ->orderBy('id','desc')->get();
        return view('opening.index', compact('operations'));
    }

    public function create(): View
    {
        $constant_number=0;
        $invoice = Restriction::latest()->first();
        if ($invoice != null) {
            $constant_number = $invoice->invoice_number +1;
        } else {
            $constant_number ++;
        }        
        $trees = Tree4::whereStatus(1)->orderBy('id','desc')->get();
        $currencies = Currency::active()->orderBy('code')->get();
        $baseCurrency = Currency::base();

        return view('opening.create', compact('constant_number','trees', 'currencies', 'baseCurrency'));
    }

    public function store(StoreOpeningRequest $request): RedirectResponse
    {
        $baseCurrency = Currency::base();
        $currencyId = (int) $request->input('currency_id');
        $rate = ExchangeRate::rateFor($currencyId, $request->date);

        if ($rate === null) {
            return back()->withErrors(['currency_id' => 'لا يوجد سعر صرف لهذه العملة في هذا التاريخ'])->withInput();
        }

        $rate = (float) $rate;
        $original = (float) str_replace(',', '', (string) $request->price);
        $price = round($original * $rate, 2);

        try {
            DB::beginTransaction();
            if ($request->accountType == 1) {
                $dain = Tree4::find($request->account);
            } elseif ($request->accountType == 2) {
                $madin = Tree4::find($request->account);
            }
            

            if ($request->accountType == 2) {
                Restriction::create([
                    'tree4_id' => $madin->id,
                    'tree4_code' => $madin->tree4_code,
                    'madin' => $price,
                    'dain' => 0,
                    'date' => $request->date,
                    'node' => $request->note,
                    'constant_number' => $request->constant_number,
                    'type' => 7,
                    'branch_id' => session('branch_id'),
                    'user_id' => Auth::id(),
                    'base_currency_id' => $baseCurrency?->id,
                    'currency_id' => $currencyId,
                    'exchange_rate' => $rate,
                    'madin_original' => $original,
                    'dain_original' => 0,
                ]);
            }

            if ($request->accountType == 1) {
                Restriction::create([
                    'tree4_id' => $dain->id,
                    'tree4_code' => $dain->tree4_code,
                    'madin' => 0,
                    'dain' => $price,
                    'date' => $request->date,
                    'node' => $request->note,
                    'constant_number' => $request->constant_number,
                    'type' => 7,
                    'branch_id' => session('branch_id'),
                    'user_id' => Auth::id(),
                    'base_currency_id' => $baseCurrency?->id,
                    'currency_id' => $currencyId,
                    'exchange_rate' => $rate,
                    'madin_original' => 0,
                    'dain_original' => $original,
                ]);
            }

            DB::commit();
            return redirect()->route('opening.index')->with('success_created', 'successfully created');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('opening.index')->withErrors($e->getMessage());
        }
    }

    public function destroy(Request $request): RedirectResponse
    {
        $operation = Restriction::find($request->id);
        if (!$operation) {
            return back()->withErrors('حدث خطا ما يرجى المحاولة مرة اخرى');
        }
        Restriction::where('constant_number', $operation->constant_number)->delete();
        return back()->with('success_deleted', 'successfully deleted');
    }
}
