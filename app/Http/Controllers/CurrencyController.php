<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Currency;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class CurrencyController extends Controller
{
    public function index()
    {
        $currency = Currency::first();
        return view('currency.index', compact('currency'));
    }

    public function storeOrUpdate(Request $request)
    {
        try {
            DB::beginTransaction();

            $request->validate([
                'price_usd' => ['required', 'numeric', 'min:0'],
            ]);

            // ✅ تحديث أو إنشاء سعر الدولار
            $currency = Currency::updateOrCreate(
                [],
                [
                    'price_usd' => $request->price_usd,
                    'user_id' => Auth::id(),
                ],
            );

            // ✅ تحميل كل المنتجات مع الوحدات المرتبطة بها
            $products = Product::with('units')->get();

            foreach ($products as $product) {
                foreach ($product->units as $unit) {
                    // ✅ تحديث الأسعار في الجدول الوسيط (pivot)
                    $product->units()->updateExistingPivot($unit->id, [
                        'price' => $unit->pivot->price_usd * $currency->price_usd,
                        'price_purchase' => $unit->pivot->price_purchase_usd * $currency->price_usd,
                    ]);
                }
            }

            DB::commit();
            return back()->with('success', 'تم حفظ سعر الدولار وتحديث الأسعار بنجاح ✅');
        } catch (Exception $e) {
            DB::rollBack();
            return back()->with('error', 'حدث خطأ أثناء تحديث الأسعار ❌');
        }
    }

    public function getLatest()
    {
        $currency = DB::table('currencies')->orderByDesc('id')->first();
        return response()->json(['price_usd' => $currency->price_usd ?? 0]);
    }
}
