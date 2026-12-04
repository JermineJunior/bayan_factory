<?php

namespace App\Http\Controllers;

use App\Models\Tree4;
use App\Models\Expense;
use App\Models\Revenue;
use App\Models\Customer;
use Illuminate\View\View;
use App\Models\SaleInvoice;
use Illuminate\Http\Request;
use App\Models\PurchaseInvoice;
use App\Models\SaleInvoiceReturn;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Models\PurchaseInvoiceReturn;
use Illuminate\Http\RedirectResponse;
use App\Http\Requests\Customer\StoreCustomerRequest;
use App\Http\Requests\Customer\UpdateCustomerRequest;

class CustomerController extends Controller
{
    public function index(): View
    {
        $customers = Customer::get();
        foreach ($customers as $customer) {
            $tree_id = Tree4::where('tree4_name', $customer->name)->first();
            if (!$tree_id) {
                continue;
            }
            $customer->customer_id = $tree_id->id;
        }
        return view('customer.index', compact('customers'));
    }

    public function store(StoreCustomerRequest $request): RedirectResponse
    {
        try {
            DB::beginTransaction();
            Customer::create(
                attributes: [
                    'name' => $request->name,
                    'email' => $request->email,
                    'phone' => $request->phone,
                    'address' => $request->address,
                ],
            );

            $tree4 = Tree4::whereTree3_code(1205)->orderBy('id', 'DESC')->first();
            $tree4_code = $tree4 ? $tree4->tree4_code + 1 : '120500001';

            Tree4::create(
                attributes: [
                    'tree4_name' => $request->name,
                    'tree4_code' => $tree4_code,
                    'tree3_id' => 12,
                    'tree3_code' => 1205,
                    'user_id' => Auth::id(),
                ],
            );
            DB::commit();
            return back()->with('success_created', 'تمت اضافة البيانات بنجاح');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'حدث خطأ اثناء العملية');
        }
    }

    public function update(UpdateCustomerRequest $request, Customer $customer): RedirectResponse
    {
        try {
            DB::beginTransaction();
            $tree4 = Tree4::whereTree4_name($customer->name)->first();
            $customer->update(
                attributes: [
                    'name' => $request->name,
                    'email' => $request->email,
                    'phone' => $request->phone,
                    'address' => $request->address,
                ],
            );

            $tree4->update([
                'tree4_name' => $request->name, // bug here
            ]);
            Db::commit();

            return back()->with('success_updated', 'تم تحديث البيانات بنجاج');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'حدث خطأ اثناء العملية');
        }
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        $saleInvoice_count = SaleInvoice::where('bank_name','!=',null)->count();
        $saleInvoiceReturn_count = SaleInvoiceReturn::where('bank_name','!=',null)->count();
        $purchaseInvoice_count = PurchaseInvoice::where('bank_name','!=',null)->count();
        $purchaseInvoiceReturn_count = PurchaseInvoiceReturn::where('bank_name','!=',null)->count();
        $expense_count = Expense::where('bank_name','!=',null)->count();
        $revenue_count = Revenue::where('bank_name','!=',null)->count();
      
        if ($saleInvoice_count >= 1 || $saleInvoiceReturn_count>=1 || $purchaseInvoice_count >= 1
        || $purchaseInvoiceReturn_count >=1 || $expense_count >= 1 || $revenue_count>= 1) {
    
            return back()->with('error','لا يمكن حذف العميل!');
        }else{
      
            $customer->delete();
        }     

        try {
            DB::beginTransaction();
            Tree4::whereTree4_name($customer->name)->delete();
            $customer->delete();
            DB::commit();
            return back()->with('success_deleted', 'تم الحذف بنجاح ');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'حدث خطأ اثناء العملية');
        }
    }

    public function toggleStatus(Customer $customer): JsonResponse
    {
        Tree4::whereTree4_name($customer->name)->update([
            'status' => !$customer->status,
        ]);
        $customer->update(['status' => !$customer->status]);
        return response()->json(['status' => $customer->status]);
    }

    public function select2(Request $request): JsonResponse
    {
        $search = $request->get(key: 'q');
        $query = Tree4::query()
            ->where('status', 1)
            ->when($search, function ($query) use ($search) {
                $query->where('tree4_name', 'like', '%' . $search . '%');
            });

        $tree4 = $query->whereTree3_code(1205)->get();

        $formattedResults = $tree4->map(function ($item) {
            return [
                'id' => $item->id,
                'text' => $item->tree4_name, // الحقل الذي سيظهر في Select2
            ];
        });
        return response()->json($formattedResults);
    }

    public function addCustomer(Request $request): JsonResponse
    {
        try {
            DB::beginTransaction();

            Customer::create([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'address' => $request->address,
            ]);

            $tree4 = Tree4::whereTree3_code(1205)->orderBy('id', 'DESC')->first();
            $tree4_code = $tree4 ? $tree4->tree4_code + 1 : '120500001';

            $customer = Tree4::create([
                'tree4_name' => $request->name,
                'tree4_code' => $tree4_code,
                'tree3_id' => 12,
                'tree3_code' => 1205,
                'user_id' => Auth::id(),
            ]);

            DB::commit();
            return response()->json([
                'success' => true,
                'newCustomer' => [
                    'id' => $customer->id,
                    'name' => $customer->tree4_name,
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
        $exists = Customer::where('email', $request->email)->where('id', '!=', $id)->exists();
        return response()->json(['isUnique' => !$exists]);
    }

    public function checkName(Request $request): JsonResponse
    {
        $id = $request->input('id');
        $exists = Tree4::where(['tree4_name' => $request->name])
            ->where('id', '!=', $id)
            ->exists();
        return response()->json(['isUnique' => !$exists]);
    }

    public function checkPhone(Request $request): JsonResponse
    {
        $id = $request->input('id');
        $exists = Customer::where(['phone' => $request->phone])
            ->where('id', '!=', $id)
            ->exists();
        return response()->json(['isUnique' => !$exists]);
    }
}
