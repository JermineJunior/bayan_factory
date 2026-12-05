<?php

namespace App\Http\Controllers;

use App\Http\Requests\Daily\StoreDailyRequest;
use App\Models\Tree4;
use App\Models\Currency;
use App\Models\ExchangeRate;
use Illuminate\View\View;
use App\Models\Restriction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class DailyContoller extends Controller
{
    public function index(): View
    {
        // فقط السطور المدين، لتجنب التكرار
        $restrictions = Restriction::with(['tree4', 'user', 'currency'])
            ->where('branch_id',session('branch_id'))
            ->whereIn('type', [5, 6])
            ->orderByDesc('id')
            ->get();

        // نجمع القيود بحسب رقم المعاملة
        $grouped = $restrictions->groupBy('constant_number');

        $results = $grouped
            ->map(function ($group) {
                // كل عناصر هذا القيد
                $madinAccounts = [];
                $dainAccounts = [];
                $id = null;
                $date = null;
                $user = null;
                $type = null;
                $node = null;
                $constant_number = null;

                foreach ($group as $entry) {
                    $name = $entry->tree4->tree4_name ?? '';
                    if ($entry->madin > 0) {
                        $madinAccounts[] = $name . ' (' . number_format($entry->madin, 2) . ')';
                    }
                    if ($entry->dain > 0) {
                        $dainAccounts[] = $name . ' (' . number_format($entry->dain, 2) . ')';
                    }
                    $id = $entry->id;
                    $date = $entry->created_at->format('Y-m-d');
                    $user = $entry->user->name ?? '';
                    $type = $entry->type;
                    $node = $entry->node;
                    $constant_number = $entry->constant_number;
                }


                $first = $group->first();
                $isForeign = $first && $first->currency_id && $first->base_currency_id
                    && (int) $first->currency_id !== (int) $first->base_currency_id;

                return (object) [
                    'id' => $id,
                    'constant_number' => $constant_number,
                    'date' => $date,
                    'madin_name' => implode(' + ', $madinAccounts),
                    'dain_name' => implode(' + ', $dainAccounts),
                    'user' => $user,
                    'type' => $type,
                    'node' => $node,
                    'price' => $group->sum('madin') ?: $group->sum('dain'),
                    'price_original' => $group->sum('madin_original') ?: $group->sum('dain_original'),
                    'currency_code' => $isForeign ? ($first->currency->code ?? '') : null,
                    'exchange_rate' => (float) ($first->exchange_rate ?? 1),
                ];
            })
            ->values(); // ترتيب النتائج

        return view('daily.index', ['operations' => $results]);
    }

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
        return view('daily.create', compact('constant_number','trees', 'currencies', 'baseCurrency'));
    }

    public function store(StoreDailyRequest $request): RedirectResponse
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
            $madin = Tree4::find($request->madin);
            $dain = Tree4::find($request->dain);

            Restriction::create([
                'tree4_id' => $madin->id,
                'tree4_code' => $dain->tree4_code,
                'madin' => $price,
                'dain' => 0,
                'date' => $request->date,
                'node' => $request->node,
                'constant_number' => $request->constant_number,
                'type' => 5,
                'branch_id' => session('branch_id'),
                'user_id' => Auth::id(),
                'base_currency_id' => $baseCurrency?->id,
                'currency_id' => $currencyId,
                'exchange_rate' => $rate,
                'madin_original' => $original,
                'dain_original' => 0,
            ]);

            Restriction::create([
                'tree4_id' => $dain->id,
                'tree4_code' => $madin->tree4_code,
                'madin' => 0,
                'dain' => $price,
                'date' => $request->date,
                'node' => $request->node,
                'constant_number' => $request->constant_number,
                'type' => 5,
                'branch_id' => session('branch_id'),
                'user_id' => Auth::id(),
                'base_currency_id' => $baseCurrency?->id,
                'currency_id' => $currencyId,
                'exchange_rate' => $rate,
                'madin_original' => 0,
                'dain_original' => $original,
            ]);            

            DB::commit();
            return redirect()->route('daily.show',$request->constant_number)->with('success_created', 'successfully created');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('daily.index')->withErrors($e->getMessage());
        }
    }

    public function show($constant_number)
    {
        $restrictions = Restriction::with('tree4')->where('constant_number',$constant_number)->get();
        return view('daily.print',compact('restrictions'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $operation = Restriction::find($request->id);
        if (!$operation) {
            return back()->withErrors('حدث خطا ما يرجى المحاولة مرة اخرى');
        }
    
        Restriction::where(['type'=>5,'constant_number'=> $operation->constant_number])->delete();
        return back()->with('success_deleted', 'successfully deleted');
    }
}
    