<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreCustomerRequest;
use App\Http\Requests\Customer\UpdateCustomerRequest;
use App\Models\Area;
use App\Models\Customer;
use App\Models\CustomerType;
use App\Models\Expense;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceReturn;
use App\Models\Restriction;
use App\Models\Revenue;
use App\Models\SaleInvoice;
use App\Models\SaleInvoiceReturn;
use App\Models\Tree4;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $query = Customer::with(['tree4', 'representative', 'area', 'customerType']);

        if ($request->filled('area_id')) {
            $query->where('area_id', $request->area_id);
        }
        if ($request->filled('customer_type_id')) {
            $query->where('customer_type_id', $request->customer_type_id);
        }
        if ($request->filled('representative_id')) {
            $query->where('representative_id', $request->representative_id);
        }

        $customers = $query->orderBy('name')->get();

        $tree4Ids = $customers->pluck('tree4_id')->filter()->unique()->values();
        $balances = $tree4Ids->isEmpty()
            ? collect()
            : Restriction::whereIn('tree4_id', $tree4Ids)
                ->groupBy('tree4_id')
                ->selectRaw('tree4_id, SUM(madin) - SUM(dain) as balance')
                ->pluck('balance', 'tree4_id');

        foreach ($customers as $customer) {
            $customer->debt = (float) ($balances[$customer->tree4_id] ?? 0);
        }

        $areas = Area::statusActive()->orderBy('name')->get();
        $types = CustomerType::statusActive()->orderBy('name')->get();
        $representatives = Tree4::whereTree3_code(1206)->where('status', 1)->orderBy('tree4_name')->get();

        return view('customer.index', compact('customers', 'areas', 'types', 'representatives'));
    }

    public function create(): View
    {
        $areas = Area::statusActive()->orderBy('name')->get();
        $types = CustomerType::statusActive()->orderBy('name')->get();
        $representatives = Tree4::whereTree3_code(1206)->where('status', 1)->orderBy('tree4_name')->get();

        return view('customer.create', compact('areas', 'types', 'representatives'));
    }

    public function store(StoreCustomerRequest $request): RedirectResponse
    {
        $validated = $request->validate([
            'representative_id' => 'nullable|exists:tree4s,id',
            'area_id' => 'nullable|exists:areas,id',
            'customer_type_id' => 'nullable|exists:customer_types,id',
        ]);

        try {
            DB::beginTransaction();
            $this->createCustomerWithTree4($request->only(['name', 'email', 'phone', 'address']) + $validated);
            DB::commit();
            return redirect()->route('customer.index')->with('success_created', 'تمت اضافة البيانات بنجاح');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'حدث خطأ اثناء العملية');
        }
    }

    public function update(UpdateCustomerRequest $request, Customer $customer): RedirectResponse
    {
        $validated = $request->validate([
            'representative_id' => 'nullable|exists:tree4s,id',
            'area_id' => 'nullable|exists:areas,id',
            'customer_type_id' => 'nullable|exists:customer_types,id',
        ]);

        try {
            DB::beginTransaction();

            $tree4 = $customer->tree4_id
                ? Tree4::find($customer->tree4_id)
                : Tree4::where('tree4_name', $customer->name)->where('tree3_code', 1205)->first();

            if (!$tree4) {
                $tree4 = $this->createTree4Account($request->name);
            } else {
                $tree4->update([
                    'tree4_name' => $request->name,
                ]);
            }

            $customer->update([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'address' => $request->address,
                'tree4_id' => $tree4->id,
                'representative_id' => $validated['representative_id'] ?? null,
                'area_id' => $validated['area_id'] ?? null,
                'customer_type_id' => $validated['customer_type_id'] ?? null,
            ]);

            DB::commit();

            return back()->with('success_updated', 'تم تحديث البيانات بنجاج');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'حدث خطأ اثناء العملية');
        }
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        $saleInvoice_count = SaleInvoice::where('bank_name', '!=', null)->count();
        $saleInvoiceReturn_count = SaleInvoiceReturn::where('bank_name', '!=', null)->count();
        $purchaseInvoice_count = PurchaseInvoice::where('bank_name', '!=', null)->count();
        $purchaseInvoiceReturn_count = PurchaseInvoiceReturn::where('bank_name', '!=', null)->count();
        $expense_count = Expense::where('bank_name', '!=', null)->count();
        $revenue_count = Revenue::where('bank_name', '!=', null)->count();

        if ($saleInvoice_count >= 1 || $saleInvoiceReturn_count >= 1 || $purchaseInvoice_count >= 1
            || $purchaseInvoiceReturn_count >= 1 || $expense_count >= 1 || $revenue_count >= 1) {
            return back()->with('error', 'لا يمكن حذف العميل!');
        }

        try {
            DB::beginTransaction();
            if ($customer->tree4_id) {
                Tree4::where('id', $customer->tree4_id)->delete();
            } else {
                Tree4::where('tree4_name', $customer->name)->where('tree3_code', 1205)->delete();
            }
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
        $newStatus = !$customer->status;
        if ($customer->tree4_id) {
            Tree4::where('id', $customer->tree4_id)->update(['status' => $newStatus]);
        } else {
            Tree4::where('tree4_name', $customer->name)->where('tree3_code', 1205)->update(['status' => $newStatus]);
        }
        $customer->update(['status' => $newStatus]);
        return response()->json(['status' => $customer->status]);
    }

    public function select2(Request $request): JsonResponse
    {
        $search = $request->get('q');
        $query = Tree4::query()
            ->where('status', 1)
            ->when($search, function ($query) use ($search) {
                $query->where('tree4_name', 'like', '%' . $search . '%');
            });

        $tree4 = $query->whereTree3_code(1205)->get();

        $formattedResults = $tree4->map(function ($item) {
            return [
                'id' => $item->id,
                'text' => $item->tree4_name,
            ];
        });
        return response()->json($formattedResults);
    }

    public function addCustomer(Request $request): JsonResponse
    {
        try {
            DB::beginTransaction();

            $customer = $this->createCustomerWithTree4($request->only(['name', 'email', 'phone', 'address']));

            DB::commit();
            return response()->json([
                'success' => true,
                'newCustomer' => [
                    'id' => $customer->tree4_id,
                    'name' => $customer->name,
                ],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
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
        $query = Tree4::where('tree4_name', $request->name)->where('tree3_code', 1205);
        if ($id) {
            $query->where('id', '!=', $id);
        }
        $exists = $query->exists();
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

    private function createCustomerWithTree4(array $data): Customer
    {
        $tree4 = $this->createTree4Account($data['name']);

        return Customer::create([
            'name' => $data['name'],
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
            'tree4_id' => $tree4->id,
            'representative_id' => $data['representative_id'] ?? null,
            'area_id' => $data['area_id'] ?? null,
            'customer_type_id' => $data['customer_type_id'] ?? null,
        ]);
    }

    private function createTree4Account(string $name): Tree4
    {
        $tree4 = Tree4::whereTree3_code(1205)->orderBy('id', 'DESC')->first();
        $tree4_code = $tree4 ? $tree4->tree4_code + 1 : '120500001';

        return Tree4::create([
            'tree4_name' => $name,
            'tree4_code' => $tree4_code,
            'tree3_id' => 12,
            'tree3_code' => 1205,
            'user_id' => Auth::id(),
        ]);
    }
}
