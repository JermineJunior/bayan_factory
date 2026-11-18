<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class InvoicePremiWithdrawStockUpdate extends FormRequest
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
            'customer_id' => 'nullable|exists:tree4s,id',
            'invoice_number' => 'required|numeric',
            'invoice_date' => 'required|date',
            'sub_total' => 'required|numeric|min:0',
            'discount_amount' => 'numeric|min:0',
            'total' => 'required|numeric|min:0',
            'cash_name' => 'nullable|exists:tree4s,id',
            'bank_name' => 'nullable|exists:tree4s,id',
            'cash_amount_total' => 'nullable|numeric',
            'bank_amount_total' => 'nullable|numeric',

            'product_id' => 'required|array',
            'product_id.*' => 'required|exists:products,id',

            'unit_id' => 'required|array',
            'unit_id.*' => 'required|numeric|exists:units,id',

            'qty' => 'required|array',
            'qty.*' => 'required|numeric|min:1',

            'price' => 'required|array',
            'price.*' => ['required', 'regex:/^\d+(\.\d{1,2})?$/'],

            'row_sub_total' => 'required|array',
            'row_sub_total.*' => 'required|numeric|min:0',
        ]; 
        
    }
}
