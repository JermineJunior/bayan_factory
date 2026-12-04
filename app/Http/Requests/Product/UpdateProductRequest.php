<?php

namespace App\Http\Requests\Product;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'barcode' =>['max:255',Rule::unique('products','barcode')->ignore($this->product->id,'id')],
            'name' => ['required','string','max:255',Rule::unique('products','name')->ignore($this->product->id,'id')],
            'category_id' => 'required|exists:categories,id',
            'product_type_id' => [
                'nullable',
                Rule::exists('product_types', 'id')
                    ->where(fn ($query) => $query->where('category_id', $this->input('category_id'))),
            ],
            'stock_id.*' => 'required|exists:stocks,id',
            'reorder_level' => 'nullable|integer|min:0',
            'units.*.unit_id' => 'required|exists:units,id',
        ];
    }

    public function messages()
    {
        return [
            'barcode.unique' => 'الباركود يجب أن يكون فريدًا.',
            'name.required' => 'يرجى إدخال اسم المنتج.',
            'name.unique' => 'اسم المنتج يجب أن يكون فريدًا.',
            'category_id.required' => 'يرجى اختيار الشركة.',
            'category_id.exists' => 'الشركة المحدد غير موجود.',
            'product_type_id.exists' => 'نوع المنتج المحدد لا يتبع تصنيف المنتج.',
            'stock_id.*.required' => 'يرجى اختيار المخزن.',
            'stock_id.*.exists' => 'المخزن المحدد غير موجود.',
            'reorder_level.required' => 'يرجى إدخال مستوى إعادة الطلب.',
            'expire_date.required' => 'يرجى تحديد تاريخ الصلاحية.',
            'expire_date.after_or_equal' => 'تاريخ الصلاحية يجب أن يكون اليوم أو بعده.',
            'units.*.unit_id.required' => 'يرجى اختيار الوحدة.',
            'units.*.unit_id.exists' => 'الوحدة المحددة غير موجودة.',
        ];
    }
}
