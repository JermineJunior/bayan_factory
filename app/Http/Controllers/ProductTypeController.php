<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\ProductType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductTypeController extends Controller
{
    public function index(Request $request): View
    {
        $categories = Category::whereIn('id', [1, 2])->orderBy('id')->get();

        $productTypes = ProductType::with('category')
            ->withCount('products')
            ->when($request->filled('category_id'), function ($query) use ($request) {
                $query->where('category_id', $request->category_id);
            })
            ->orderBy('category_id')
            ->orderBy('name')
            ->get();

        return view('product_type.index', compact('productTypes', 'categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('product_types', 'name')
                    ->where(fn ($query) => $query->where('category_id', $request->category_id)),
            ],
            'category_id' => ['required', 'exists:categories,id'],
        ], $this->messages());

        ProductType::create([
            'name' => $validated['name'],
            'category_id' => $validated['category_id'],
            'status' => 1,
        ]);

        return back()->with('success_created', 'تمت إضافة نوع المنتج بنجاح.');
    }

    public function update(Request $request, ProductType $productType): RedirectResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('product_types', 'name')
                    ->where(fn ($query) => $query->where('category_id', $request->category_id))
                    ->ignore($productType->id),
            ],
            'category_id' => ['required', 'exists:categories,id'],
        ], $this->messages());

        if ($productType->products()->exists() && (int) $validated['category_id'] !== (int) $productType->category_id) {
            return back()->withErrors([
                'error' => 'لا يمكن تغيير تصنيف نوع المنتج بعد ربطه بمنتجات.',
            ])->withInput();
        }

        $productType->update($validated);

        return back()->with('success_updated', 'تم تحديث نوع المنتج بنجاح.');
    }

    public function destroy(ProductType $productType): RedirectResponse
    {
        if ($productType->products()->exists()) {
            return back()->with('error', 'لا يمكن حذف نوع المنتج لوجود منتجات مرتبطة به. يمكنك تعطيله بدلاً من ذلك.');
        }

        $productType->delete();

        return back()->with('success_deleted', 'تم حذف نوع المنتج بنجاح.');
    }

    public function toggleStatus(ProductType $productType): JsonResponse
    {
        $productType->update(['status' => !$productType->status]);

        return response()->json(['status' => $productType->status]);
    }

    private function messages(): array
    {
        return [
            'name.required' => 'يرجى إدخال اسم نوع المنتج.',
            'name.unique' => 'اسم نوع المنتج موجود بالفعل في هذا التصنيف.',
            'category_id.required' => 'يرجى اختيار تصنيف نوع المنتج.',
            'category_id.exists' => 'التصنيف المحدد غير موجود.',
        ];
    }
}
