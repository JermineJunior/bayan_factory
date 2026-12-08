<?php

namespace App\Http\Controllers;

use App\Models\Tree4;
use App\Models\Currency;
use App\Models\ExchangeRate;
use Illuminate\View\View;
use App\Models\Restriction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use App\Http\Requests\Revenue\StoreRevenueRequest;
use App\Http\Requests\Revenue\UpdateRevenueRequest;
use App\Models\Revenue;

class RevenueController extends Controller
{
    public function index(): View
    {
        $revenues = Revenue::with(['currency', 'restrictions'])->where('branch_id',session('branch_id'))->orderBy('id','desc')->get();

        return view('revenue.index', compact('revenues'));
    }

    public function create(): View
    {
        return $this->formView(null);
    }

    public function edit(Revenue $revenue): View
    {
        return $this->formView($revenue);
    }

    private function formView(?Revenue $revenue): View
    {
        $revenue?->load('restrictions');
        $banks = Tree4::where('tree3_code', 1203)->get();
        $safes = Tree4::where('tree3_code', 1202)->get();
        $dains = Tree4::get();
        $currencies = Currency::active()->orderBy('code')->get();
        $baseCurrency = Currency::base();
        $entryDate = $revenue?->date?->toDateString() ?? optional($revenue?->restrictions->first())->date ?? today()->toDateString();

        return view('revenue.form', compact('revenue', 'dains', 'banks', 'safes', 'currencies', 'baseCurrency', 'entryDate'));
    }

    public function store(StoreRevenueRequest $request): View|RedirectResponse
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
        $cashOriginal = (float) str_replace(',', '', (string) ($request->madin_name[0] ?? 0));
        $bankOriginal = (float) str_replace(',', '', (string) ($request->madin_name[1] ?? 0));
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

            $revenue = Revenue::create([
                'dain_id' => $request->dain,
                'bank_id' => $request->madin_id[1] ?? null,
                'cach_id' => $request->madin_id[0] ?? null,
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

            //$request->madin_name[0] => مدفوع كاش
            //$request->madin_name[1] => مدفوع بالبنك
            if ($request->madin_name != null ) {
                // مدفوع كاش
                if ($request->madin_name[0] != null) {
                    $tree4 = Tree4::find($request->madin_id[0]); // الحساب المدين
                    $tree4_customer = Tree4::find($request->dain); /// الحساب الدائن
                    $total = $cashSdg;

                    Restriction::create([
                        'tree4_id' => $tree4->id,
                        'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => $total,   // الحساب المدين
                        'dain' => 0, 
                        'date' => $date,
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'revenue_id' => $revenue->id,
                        'type' => 8,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                        'base_currency_id' => $baseCurrency?->id,
                        'currency_id' => $currencyId,
                        'exchange_rate' => $rate,
                        'usd_rate' => $usdRate,
                        'madin_original' => $cashOriginal,
                        'dain_original' => 0,
                    ]); 
              
                    Restriction::create([
                        'tree4_id' => $tree4_customer->id,
                        'tree4_code' => $tree4->tree4_code, 
                        'madin' => 0,
                        'dain' => $total,  /// الحساب الدائن
                        'date' => $date,
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'revenue_id' => $revenue->id,
                        'type' => 8,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                        'base_currency_id' => $baseCurrency?->id,
                        'currency_id' => $currencyId,
                        'exchange_rate' => $rate,
                        'usd_rate' => $usdRate,
                        'madin_original' => 0,
                        'dain_original' => $cashOriginal,
                    ]);                     
                }

                // مدفوع بالبنك
                if ($request->madin_name[1] != null) {
                    $tree4 = Tree4::find($request->madin_id[1]); // الحساب المدين
                    $tree4_customer = Tree4::find($request->dain); /// الحساب الدائن
                    $total = $bankSdg;

                    Restriction::create([
                        'tree4_id' => $tree4->id, // الحساب المدين
                        'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => $total,   
                        'dain' => 0, 
                        'date' => $date,
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'revenue_id' => $revenue->id,
                        'type' => 8,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                        'base_currency_id' => $baseCurrency?->id,
                        'currency_id' => $currencyId,
                        'exchange_rate' => $rate,
                        'usd_rate' => $usdRate,
                        'madin_original' => $bankOriginal,
                        'dain_original' => 0,
                    ]); 
              
                    Restriction::create([
                        'tree4_id' => $tree4_customer->id,  /// الحساب الدائن
                        'tree4_code' => $tree4->tree4_code, 
                        'madin' => 0,
                        'dain' => $total, 
                        'date' => $date,
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'revenue_id' => $revenue->id,
                        'type' => 8,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                        'base_currency_id' => $baseCurrency?->id,
                        'currency_id' => $currencyId,
                        'exchange_rate' => $rate,
                        'usd_rate' => $usdRate,
                        'madin_original' => 0,
                        'dain_original' => $bankOriginal,
                    ]); 
                }
            }
       
            // Restriction::create(
            //     attributes: [
            //         'tree4_id' => $tree_id,
            //         'tree4_code' => $tree4_code,
            //         'madin' => $madin,
            //         'dain' => $dain,
            //         'date' => today(),
            //         'node' => $node,
            //         'constant_number' => $constant_number,
            //         'revenue_id' => $revenue->id,
            //         'type' => 8,
            //         'branch_id' => session('branch_id'),
            //         'user_id' => Auth::id(),
            //     ],
            // );            

            // foreach ($request->madin_id as $index => $madinId) {
            //     if (!$madinId || !isset($request->madin_name[$index]) || !$request->madin_name[$index]) {
            //         continue;
            //     }
            //     $madin = Tree4::findOrFail($madinId);
            //     $this->restriction($madin->id, $madin->tree4_code, $request->madin_name[$index], 0, $constant_number, $revenue, $request->note);
            //     $sum += $request->madin_name[$index];
            // }
            // $dain = Tree4::findOrFail($request->dain);
            // $this->restriction($dain->id, $dain->tree4_code, 0, $sum, $constant_number, $revenue, $request->note);
		
            DB::commit();
            // return view('revenue.print', ['revenue' => $operation]);
            return redirect()->route('revenue.show', $revenue->id);
        } catch (\Exception $exception) {
            DB::rollback();
            return back()->withErrors(['error' => $exception->getMessage()]);
        }
    }

    public function show(Revenue $revenue): View
    {
        return view('revenue.print', compact('revenue'));
    }

    public function update(UpdateRevenueRequest $request, Revenue $revenue): RedirectResponse|View
    {
        $baseCurrency = Currency::base();
        $oldCurrencyId = $revenue->currency_id;
        $oldDate = $revenue->date?->toDateString();
        $oldRate = $revenue->exchange_rate;
        $oldUsdRate = $revenue->usd_rate;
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

        $cashOriginal = (float) str_replace(',', '', (string) ($request->madin_name[0] ?? 0));
        $bankOriginal = (float) str_replace(',', '', (string) ($request->madin_name[1] ?? 0));
        $cashSdg = round($cashOriginal * $rate, 2);
        $bankSdg = round($bankOriginal * $rate, 2);

        try {
            DB::beginTransaction();
            $old_revenue_id = $revenue->id;
            $revenue->delete();

            $note = null;
            if ($request->process_no != null) {
                $note = $request->note.' رقم العملية '.'('.$request->process_no.')';
            }    else{
                $note = $request->note;
            }    
                        
            $revenue = Revenue::create([
                'dain_id' => $request->dain,
                'bank_id' => $request->madin_id[1] ?? null,
                'cach_id' => $request->madin_id[0] ?? null,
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

            Restriction::where('revenue_id',$old_revenue_id)->delete();

            $last_constant_number = Restriction::max('constant_number');
            $constant_number = $last_constant_number ? $last_constant_number + 1 : 1;

            //$request->madin_name[0] => مدفوع كاش
            //$request->madin_name[1] => مدفوع بالبنك
            if ($request->madin_name != null && $request->madin_id != null) {
                // مدفوع كاش
                if ($request->madin_name[0] != null) {
                    $tree4 = Tree4::find($request->madin_id[0]); // الحساب المدين
                    $tree4_customer = Tree4::find($request->dain); /// الحساب الدائن
                    $total = $cashSdg;

                    Restriction::create([
                        'tree4_id' => $tree4->id,
                        'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => $total,   // الحساب المدين
                        'dain' => 0, 
                        'date' => $date,
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'revenue_id' => $revenue->id,
                        'type' => 8,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                        'base_currency_id' => $baseCurrency?->id,
                        'currency_id' => $currencyId,
                        'exchange_rate' => $rate,
                        'usd_rate' => $usdRate,
                        'madin_original' => $cashOriginal,
                        'dain_original' => 0,
                    ]); 
              
                    Restriction::create([
                        'tree4_id' => $tree4_customer->id,
                        'tree4_code' => $tree4->tree4_code, 
                        'madin' => 0,
                        'dain' => $total,  /// الحساب الدائن
                        'date' => $date,
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'revenue_id' => $revenue->id,
                        'type' => 8,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                        'base_currency_id' => $baseCurrency?->id,
                        'currency_id' => $currencyId,
                        'exchange_rate' => $rate,
                        'usd_rate' => $usdRate,
                        'madin_original' => 0,
                        'dain_original' => $cashOriginal,
                    ]);                     
                }

                // مدفوع بالبنك
                if ($request->madin_name[1] != null) {
                    $tree4 = Tree4::find($request->madin_id[1]); // الحساب المدين
                    $tree4_customer = Tree4::find($request->dain); /// الحساب الدائن
                    $total = $bankSdg;

                    Restriction::create([
                        'tree4_id' => $tree4->id, // الحساب المدين
                        'tree4_code' => $tree4_customer->tree4_code, 
                        'madin' => $total,   
                        'dain' => 0, 
                        'date' => $date,
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'revenue_id' => $revenue->id,
                        'type' => 8,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                        'base_currency_id' => $baseCurrency?->id,
                        'currency_id' => $currencyId,
                        'exchange_rate' => $rate,
                        'usd_rate' => $usdRate,
                        'madin_original' => $bankOriginal,
                        'dain_original' => 0,
                    ]); 
              
                    Restriction::create([
                        'tree4_id' => $tree4_customer->id,  /// الحساب الدائن
                        'tree4_code' => $tree4->tree4_code, 
                        'madin' => 0,
                        'dain' => $total, 
                        'date' => $date,
                        'node' => $note,
                        'constant_number' => $constant_number,
                        'revenue_id' => $revenue->id,
                        'type' => 8,
                        'user_id' => Auth::id(),
                        'branch_id' => session('branch_id'),
                        'base_currency_id' => $baseCurrency?->id,
                        'currency_id' => $currencyId,
                        'exchange_rate' => $rate,
                        'usd_rate' => $usdRate,
                        'madin_original' => 0,
                        'dain_original' => $bankOriginal,
                    ]); 
                }
            }            

            // foreach ($request->madin_id as $index => $madinId) {
            //     if (!$madinId || !isset($request->madin_name[$index]) || !$request->madin_name[$index]) {
            //         continue;
            //     }
            //     $madin = Tree4::findOrFail($madinId);
            //     $this->restriction($madin->id, $madin->tree4_code, $request->madin_name[$index], 0, $constant_number, $revenue, $request->note);
            //     $sum += $request->madin_name[$index];
            // }
            // $dain = Tree4::findOrFail($request->dain);
            // $this->restriction($dain->id, $dain->tree4_code, 0, $sum, $constant_number, $revenue, $request->note);
          
          
            DB::commit();
            return redirect()->route('revenue.show', $revenue->id);
        } catch (\Exception $exception) {
            DB::rollback();
            return back()->withErrors(['error' => $exception->getMessage()]);
        }
    }

    public function destroy(Revenue $revenue)
    {
        try {
            DB::beginTransaction();
            /////////////// حذف كل العمليات الحسابيه المتعلقه بالحركة /////////////
            Restriction::where('revenue_id',$revenue->id)->delete();
            /////////////// حذف كل العمليات الحسابيه المتعلقه بالحركة /////////////

            $revenue->delete();
            DB::commit();
            return back()->with('success_deleted', 'successfully deleted');
        } catch (\Exception $exception) {
            DB::rollback();
            return back()->withErrors(['error' => $exception->getMessage()]);
        }
    }

    private function restriction($tree_id, $tree4_code, $madin, $dain, $constant_number, $revenue, $node, $date = null): Restriction
    {
       
        return Restriction::create(
            attributes: [
                'tree4_id' => $tree_id,
                'tree4_code' => $tree4_code,
                'madin' => $madin,
                'dain' => $dain,
                'date' => $date ?? $revenue->date?->toDateString() ?? today()->toDateString(),
                'node' => $node,
                'constant_number' => $constant_number,
                'revenue_id' => $revenue->id,
                'type' => 8,
                'branch_id' => session('branch_id'),
                'user_id' => Auth::id(),
            ],
        );
    }
}
