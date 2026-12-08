<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSettlementDiscountRequest extends FormRequest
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
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'invoice_number' => ['required', 'string', 'max:255'],
            'discount_amount' => ['required', 'numeric', 'min:0.01'],
            'discount_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'supplier_id.required' => 'يرجى اختيار المورد.',
            'supplier_id.exists' => 'المورد المختار غير موجود.',
            'invoice_number.required' => 'يرجى اختيار أو إدخال رقم الفاتورة.',
            'discount_amount.required' => 'يرجى إدخال مبلغ الخصم.',
            'discount_amount.numeric' => 'مبلغ الخصم يجب أن يكون رقماً.',
            'discount_amount.min' => 'مبلغ الخصم يجب أن يكون أكبر من صفر.',
            'discount_date.required' => 'يرجى تحديد تاريخ الخصم.',
            'discount_date.date' => 'تاريخ الخصم غير صالح.',
        ];
    }
}
