<?php

namespace App\Http\Controllers;

use App\Models\CustomerType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerTypeController extends Controller
{
    public function index(): View
    {
        $customerTypes = CustomerType::withCount('customers')->orderBy('name')->get();
        return view('customer_type.index', compact('customerTypes'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('customer_types', 'name')],
        ], $this->messages());

        $type = CustomerType::create(['name' => $validated['name'], 'status' => 1]);

        if ($request->expectsJson()) {
            return response()->json(['id' => $type->id, 'name' => $type->name]);
        }

        return back()->with('success_created', 'تمت إضافة نوع العميل بنجاح.');
    }

    public function quickStore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('customer_types', 'name')],
        ], $this->messages());

        $type = CustomerType::create(['name' => $validated['name'], 'status' => 1]);
        return response()->json(['id' => $type->id, 'name' => $type->name]);
    }

    public function update(Request $request, CustomerType $customerType): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('customer_types', 'name')->ignore($customerType->id)],
        ], $this->messages());

        $customerType->update($validated);

        return back()->with('success_updated', 'تم تحديث نوع العميل بنجاح.');
    }

    public function destroy(CustomerType $customerType): RedirectResponse
    {
        if ($customerType->customers()->exists()) {
            return back()->with('error', 'لا يمكن حذف نوع العميل لوجود عملاء مرتبطين به.');
        }

        $customerType->delete();
        return back()->with('success_deleted', 'تم حذف نوع العميل بنجاح.');
    }

    public function toggleStatus(CustomerType $customerType): JsonResponse
    {
        $customerType->update(['status' => !$customerType->status]);
        return response()->json(['status' => $customerType->status]);
    }

    private function messages(): array
    {
        return [
            'name.required' => 'يرجى إدخال اسم نوع العميل.',
            'name.unique' => 'اسم نوع العميل موجود بالفعل.',
        ];
    }
}
