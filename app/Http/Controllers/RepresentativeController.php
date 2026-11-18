<?php

namespace App\Http\Controllers;

use App\Models\Tree4;
use App\Models\Expense;
use App\Models\Revenue;
use Illuminate\View\View;
use App\Models\SaleInvoice;
use Illuminate\Http\Request;
use App\Models\Representative;
use App\Models\PurchaseInvoice;
use App\Models\SaleInvoiceReturn;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Models\PurchaseInvoiceReturn;
use Illuminate\Http\RedirectResponse;
use App\Http\Requests\Representative\StoreRepresentativeRequest;
use App\Http\Requests\Representative\UpdateRepresentativeRequest;

class RepresentativeController extends Controller
{
    public function index(): View
    {
        $representatives = Representative::get();
        return view('representative.index', compact('representatives'));
    }

    public function store(StoreRepresentativeRequest $request): RedirectResponse
    {
        // try {
            DB::beginTransaction();
            Representative::create(
                attributes: [
                    'name' => $request->name,
                    'email' => $request->email,
                    'phone' => $request->phone,
                    'address' => $request->address,
                ],
            );

            $tree4 = Tree4::whereTree3_code(1206)->orderBy('id', 'DESC')->first();
            $tree4_code = $tree4 ? $tree4->tree4_code + 1 : '120600001';

            Tree4::create(
                attributes: [
                    'tree4_name' => $request->name,
                    'tree4_code' => $tree4_code,
                    'tree3_id' => 13,
                    'tree3_code' => 1206,
                    'user_id' => Auth::id(),
                ],
            );

            DB::commit();
            return back()->with('success_created', 'تمت اضافة البيانات بنجاح');
        // } catch (\Exception $e) {
        //     DB::rollBack();
        //     return back()->with('error', 'حدث خطأ اثناء العملية');
        // }
    }

    public function update(UpdateRepresentativeRequest $request, Representative $representative): RedirectResponse
    {
        try {
            DB::beginTransaction();

            $tree4 = Tree4::whereTree4_name($representative->name)->first();

            $representative->update(
                attributes: [
                    'name' => $request->name,
                    'email' => $request->email,
                    'phone' => $request->phone,
                    'address' => $request->address,
                ],
            );

            $tree4->update([
                'name' => $request->name,
            ]);

            Db::commit();

            return back()->with('success_updated', 'تم تحديث البيانات بنجاج');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'حدث خطأ اثناء العملية');
        }
    }

    public function destroy(Representative $representative): RedirectResponse
    {

        $saleInvoice_count = SaleInvoice::where('bank_name','!=',null)->count();
        $saleInvoiceReturn_count = SaleInvoiceReturn::where('bank_name','!=',null)->count();
        $purchaseInvoice_count = PurchaseInvoice::where('bank_name','!=',null)->count();
        $purchaseInvoiceReturn_count = PurchaseInvoiceReturn::where('bank_name','!=',null)->count();
        $expense_count = Expense::where('bank_name','!=',null)->count();
        $revenue_count = Revenue::where('bank_name','!=',null)->count();
      
        if ($saleInvoice_count >= 1 || $saleInvoiceReturn_count>=1 || $purchaseInvoice_count >= 1
        || $purchaseInvoiceReturn_count >=1 || $expense_count >= 1 || $revenue_count>= 1) {
    dd('noe');
            return back()->with('error','لا يمكن حذف العميل!');
        }else{
       dd('done');
            $unit->delete();
        }  
                
        try {
            DB::beginTransaction();
            Tree4::whereTree4_name($representative->name)->delete();
            $representative->delete();
            DB::commit();
            return back()->with('success_deleted', 'تم الحذف بنجاح ');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'حدث خطأ اثناء العملية');
        }
    }

    public function toggleStatus(Representative $representative): JsonResponse
    {
        Tree4::whereTree4_name($representative->name)
            ->update([
                'status' => !$representative->status,
            ]);
        $representative->update(['status' => !$representative->status]);
        return response()->json(['status' => $representative->status]);
    }

    public function select2(Request $request): JsonResponse
    {
        $search = $request->get(key: 'q');
        $query = Tree4::query()
            ->where('status', 1)
            ->when($search, function ($query) use ($search) {
                $query->where('tree4_name', 'like', '%' . $search . '%');
            });

        $tree4 = $query->whereTree3_code(2302)->get();

        $formattedResults = $tree4->map(function ($item) {
            return [
                'id' => $item->id,
                'text' => $item->tree4_name, // الحقل الذي سيظهر في Select2
            ];
        });
        return response()->json($formattedResults);
    }

    public function addRepresentative(Request $request): JsonResponse
    {
        try {
            DB::beginTransaction();

            Representative::create([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'address' => $request->address,
            ]);

            $tree4 = Tree4::whereTree3_code(1206)->orderBy('id', 'DESC')->first();
            $tree4_code = $tree4 ? $tree4->tree4_code + 1 : '120600001';

            $representative = Tree4::create(
                attributes: [
                    'tree4_name' => $request->name,
                    'tree4_code' => $tree4_code,
                    'tree3_id' => 13,
                    'tree3_code' => 1206,
                    'user_id' => Auth::id(),
                ],
            );

            DB::commit();
            return response()->json([
                'success' => true,
                'newRepresentative' => [
                    'id' => $representative->id,
                    'name' => $representative->tree4_name,
                ],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(
                [
                    'success' => false,
                    'message' => $e->getMessage(),
                ],
                500,
            );
        }
    }

    public function checkEmail(Request $request): JsonResponse
    {
        $id = $request->input('id');
        $exists = Representative::where(['email' => $request->emai])->where('id', '!=', $id)->exists(); // تحقق من وجود الباركود في قاعدة البيانات
        return response()->json(['isUnique' => !$exists]);
    }

    public function checkName(Request $request): JsonResponse
    {
        $id = $request->input('id');
        $exists = Representative::where(['name' => $request->nam])->where('id', '!=', $id)->exists(); // تحقق من وجود الباركود في قاعدة البيانات
        return response()->json(['isUnique' => !$exists]);
    }

    public function checkPhone(Request $request): JsonResponse
    {
        $id = $request->input('id');
        $exists = Representative::where(['phone' => $request->phon])->where('id', '!=', $id)->exists(); // تحقق من وجود الباركود في قاعدة البيانات
        return response()->json(['isUnique' => !$exists]);
    }
}
