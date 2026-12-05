<?php

namespace App\Http\Controllers;

use App\Models\Currency;
use App\Models\Restriction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CurrencyController extends Controller
{
    public function index(): View
    {
        $currencies = Currency::withCount('exchangeRates')
            ->orderByDesc('is_base')
            ->orderBy('name_ar')
            ->get();

        return view('currency.index', compact('currencies'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        $request->validate([
            'code' => ['required', 'string', 'max:10', Rule::unique('currencies', 'code')],
            'name_en' => ['required', 'string', 'max:100'],
            'name_ar' => ['required', 'string', 'max:100'],
            'symbol' => ['nullable', 'string', 'max:10'],
            'decimals' => ['required', 'integer', 'between:0,8'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'code.unique' => 'كود العملة مستخدم بالفعل.',
        ]);

        Currency::create([
            'code' => $request->code,
            'name_en' => $request->name_en,
            'name_ar' => $request->name_ar,
            'symbol' => $request->symbol,
            'decimals' => $request->decimals,
            'is_base' => false,
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success_created', 'تمت إضافة العملة بنجاح.');
    }

    public function update(Request $request, Currency $currency): RedirectResponse
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        $request->validate([
            'code' => [
                'required',
                'string',
                'max:10',
                Rule::unique('currencies', 'code')->ignore($currency->id),
            ],
            'name_en' => ['required', 'string', 'max:100'],
            'name_ar' => ['required', 'string', 'max:100'],
            'symbol' => ['nullable', 'string', 'max:10'],
            'decimals' => ['required', 'integer', 'between:0,8'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'code.unique' => 'كود العملة مستخدم بالفعل.',
        ]);

        $currency->update([
            'code' => $request->code,
            'name_en' => $request->name_en,
            'name_ar' => $request->name_ar,
            'symbol' => $request->symbol,
            'decimals' => $request->decimals,
            'is_active' => $currency->is_base ? true : $request->boolean('is_active'),
        ]);

        return back()->with('success_updated', 'تم تحديث العملة بنجاح.');
    }

    public function destroy(Currency $currency): RedirectResponse
    {
        if ($currency->is_base) {
            return back()->with('error', 'لا يمكن حذف العملة الأساسية.');
        }

        $usedInRestrictions = Restriction::query()
            ->where('currency_id', $currency->id)
            ->orWhere('base_currency_id', $currency->id)
            ->exists();

        if ($currency->exchangeRates()->exists() || $usedInRestrictions) {
            return back()->with('error', 'لا يمكن حذف عملة مرتبطة بأسعار صرف أو معاملات. قم بتعطيلها بدلاً من ذلك.');
        }

        $currency->delete();

        return back()->with('success_deleted', 'تم حذف العملة بنجاح.');
    }

    public function toggleStatus(Currency $currency): JsonResponse
    {
        if ($currency->is_base) {
            return response()->json([
                'message' => 'لا يمكن تعطيل العملة الأساسية.',
            ], 422);
        }

        $currency->update(['is_active' => !$currency->is_active]);

        return response()->json(['status' => $currency->is_active]);
    }
}
