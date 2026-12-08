<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateInventoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'id' => ['required', 'integer', 'exists:inventories,id'],
            'item_id' => ['required', 'integer', 'exists:items,id'],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
            'year' => ['required', 'integer', 'min:2020', 'max:2100'],
            'entry_type' => ['nullable', 'in:quantity,amount'],
            'quantity' => ['required_unless:entry_type,amount', 'nullable', 'numeric', 'min:0'],
            'unit_price' => ['nullable', 'numeric', 'min:0'],
            'last_inventory' => ['required_if:entry_type,amount', 'nullable', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id.required' => 'معرف السجل مطلوب للتعديل.',
            'id.exists' => 'سجل المخزون غير موجود.',
            'item_id.required' => 'يرجى اختيار الصنف.',
            'branch_id.required' => 'يرجى اختيار الفرع.',
            'month.required' => 'يرجى اختيار الشهر.',
            'year.required' => 'يرجى اختيار السنة.',
            'quantity.required_unless' => 'يرجى إدخال كمية مخزون آخر المدة.',
            'quantity.numeric' => 'يجب أن تكون الكمية رقماً صحيحاً أو عشرياً.',
            'unit_price.numeric' => 'يجب أن يكون سعر الوحدة اليدوي رقماً صحيحاً أو عشرياً.',
            'last_inventory.required_if' => 'يرجى إدخال مبلغ رصيد آخر المدة.',
        ];
    }
}
