<?php

namespace App\Http\Controllers;

use App\Models\Currency;
use App\Models\ExchangeRate;
use App\Models\Product;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ExchangeRateController extends Controller
{
    public function index(Request $request): View
    {
        $filterCurrencies = Currency::where('is_base', false)->orderBy('name_ar')->get();
        $rateableCurrencies = Currency::rateable()->orderBy('name_ar')->get();

        $summary = Currency::rateable()
            ->with('latestExchangeRate')
            ->orderBy('name_ar')
            ->get();

        $exchangeRates = ExchangeRate::with(['currency', 'creator'])
            ->when($request->filled('currency_id'), function ($query) use ($request) {
                $query->where('currency_id', $request->integer('currency_id'));
            })
            ->when($request->filled('from'), function ($query) use ($request) {
                $query->whereDate('effective_date', '>=', $request->input('from'));
            })
            ->when($request->filled('to'), function ($query) use ($request) {
                $query->whereDate('effective_date', '<=', $request->input('to'));
            })
            ->orderByDesc('effective_date')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('exchange_rate.index', compact(
            'filterCurrencies',
            'rateableCurrencies',
            'summary',
            'exchangeRates',
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'currency_id' => ['required', 'integer', 'exists:currencies,id'],
            'rate' => ['required', 'numeric', 'gt:0', 'decimal:0,8'],
            'effective_date' => [
                'required',
                'date',
                Rule::unique('exchange_rates')->where(
                    fn ($query) => $query->where('currency_id', $request->integer('currency_id')),
                ),
            ],
        ], [
            'rate.decimal' => 'السعر يجب ألا يزيد عن 8 أرقام عشرية.',
            'effective_date.unique' => 'يوجد سعر صرف لهذه العملة في هذا التاريخ.',
        ]);

        $currency = Currency::find($request->integer('currency_id'));

        if (!$currency || !$currency->is_active || $currency->is_base) {
            return back()
                ->withErrors(['currency_id' => 'يجب اختيار عملة أجنبية نشطة.'])
                ->withInput();
        }

        ExchangeRate::create([
            'currency_id' => $currency->id,
            'rate' => $request->input('rate'),
            'effective_date' => $request->input('effective_date'),
            'created_by' => Auth::id(),
        ]);

        return back()->with('success_created', 'تمت إضافة سعر الصرف بنجاح.');
    }

    public function update(Request $request, ExchangeRate $exchangeRate): RedirectResponse
    {
        $request->validate([
            'currency_id' => ['required', 'integer', 'exists:currencies,id'],
            'rate' => ['required', 'numeric', 'gt:0', 'decimal:0,8'],
            'effective_date' => [
                'required',
                'date',
                Rule::unique('exchange_rates')
                    ->where(fn ($query) => $query->where('currency_id', $request->integer('currency_id')))
                    ->ignore($exchangeRate->id),
            ],
        ], [
            'rate.decimal' => 'السعر يجب ألا يزيد عن 8 أرقام عشرية.',
            'effective_date.unique' => 'يوجد سعر صرف لهذه العملة في هذا التاريخ.',
        ]);

        $currency = Currency::find($request->integer('currency_id'));

        if (!$currency || !$currency->is_active || $currency->is_base) {
            return back()
                ->withErrors(['currency_id' => 'يجب اختيار عملة أجنبية نشطة.'])
                ->withInput();
        }

        $exchangeRate->update([
            'currency_id' => $currency->id,
            'rate' => $request->input('rate'),
            'effective_date' => $request->input('effective_date'),
        ]);

        return back()->with('success_updated', 'تم تحديث سعر الصرف بنجاح.');
    }

    public function destroy(ExchangeRate $exchangeRate): RedirectResponse
    {
        $exchangeRate->delete();

        return back()->with('success_deleted', 'تم حذف سعر الصرف بنجاح.');
    }

    public function lookup(Request $request): JsonResponse
    {
        $request->validate([
            'currency_id' => ['required', 'integer', 'exists:currencies,id'],
            'date' => ['required', 'date'],
        ]);

        $currencyId = $request->integer('currency_id');
        $currency = Currency::find($currencyId);

        if ($currency && $currency->is_base) {
            return response()->json([
                'rate' => '1',
                'effective_date' => null,
                'exact' => true,
            ]);
        }

        $requestedDate = \Carbon\Carbon::parse($request->input('date'))->toDateString();
        $match = ExchangeRate::forDate($currencyId, $requestedDate);

        if (!$match) {
            return response()->json([
                'rate' => null,
                'effective_date' => null,
                'exact' => false,
            ]);
        }

        $effectiveDate = $match->effective_date->toDateString();

        return response()->json([
            'rate' => ExchangeRate::formatRate($match->rate, false),
            'effective_date' => $effectiveDate,
            'exact' => $effectiveDate === $requestedDate,
        ]);
    }

    public function updateProductPrices(): RedirectResponse
    {
        $usd = Currency::where('code', 'USD')->first();

        if (!$usd) {
            return back()->with('error', 'لم يتم العثور على عملة الدولار الأمريكي.');
        }

        $rate = ExchangeRate::rateFor($usd->id, now()->toDateString());

        if ($rate === null) {
            return back()->with('error', 'لا يوجد سعر صرف للدولار الأمريكي حتى تاريخ اليوم.');
        }

        $rate = (float) $rate;

        try {
            DB::transaction(function () use ($rate) {
                Product::with('units')->chunkById(200, function ($products) use ($rate) {
                    foreach ($products as $product) {
                        foreach ($product->units as $unit) {
                            $product->units()->updateExistingPivot($unit->id, [
                                'price' => (float) ($unit->pivot->price_usd ?? 0) * $rate,
                                'price_purchase' => (float) ($unit->pivot->price_purchase_usd ?? 0) * $rate,
                            ]);
                        }
                    }
                });
            });
        } catch (Exception $exception) {
            return back()->with('error', 'حدث خطأ أثناء تحديث أسعار المنتجات.');
        }

        return back()->with('success_updated', 'تم تحديث أسعار المنتجات بسعر الدولار بنجاح.');
    }
}
