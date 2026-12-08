<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreInventoryRequest extends FormRequest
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
        $baseRules = [
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
            'year' => ['required', 'integer', 'min:2020', 'max:2100'],
        ];

        if ($this->has('items')) {
            return array_merge($baseRules, [
                'items' => ['required', 'array', 'min:1'],
                'items.*.item_id' => ['required', 'integer', 'exists:items,id'],
                'items.*.entry_type' => ['nullable', 'in:quantity,amount'],
                'items.*.quantity' => ['required_unless:items.*.entry_type,amount', 'nullable', 'numeric', 'min:0'],
                'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
                'items.*.last_inventory' => ['required_if:items.*.entry_type,amount', 'nullable', 'numeric', 'min:0'],
            ]);
        }

        return array_merge($baseRules, [
            'item_id' => ['required', 'integer', 'exists:items,id'],
            'entry_type' => ['nullable', 'in:quantity,amount'],
            'quantity' => ['required_unless:entry_type,amount', 'nullable', 'numeric', 'min:0'],
            'unit_price' => ['nullable', 'numeric', 'min:0'],
            'last_inventory' => ['required_if:entry_type,amount', 'nullable', 'numeric', 'min:0'],
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.required' => 'يرجى إضافة صنف واحد على الأقل للمخزون.',
            'items.min' => 'يرجى إضافة صنف واحد على الأقل للمخزون.',
            'items.*.item_id.required' => 'يرجى اختيار الصنف في كل صف.',
            'items.*.item_id.exists' => 'أحد الأصناف المختارة غير موجود في النظام.',
            'items.*.quantity.required_unless' => 'يرجى إدخال كمية مخزون آخر المدة في الصفوف المعتمدة على الكمية.',
            'items.*.quantity.numeric' => 'يجب أن تكون الكمية رقماً صحيحاً أو عشرياً.',
            'items.*.quantity.min' => 'الكمية يجب ألا تقل عن صفر.',
            'items.*.unit_price.numeric' => 'يجب أن يكون سعر الوحدة اليدوي رقماً صحيحاً أو عشرياً.',
            'items.*.unit_price.min' => 'سعر الوحدة يجب ألا يقل عن صفر.',
            'items.*.last_inventory.required_if' => 'يرجى إدخال مبلغ رصيد آخر المدة في الصفوف المعتمدة على المبلغ المباشر.',
            'items.*.last_inventory.numeric' => 'يجب أن يكون مبلغ رصيد آخر المدة رقماً صحيحاً أو عشرياً.',
            'item_id.required' => 'يرجى اختيار الصنف.',
            'item_id.exists' => 'الصنف المختار غير موجود في النظام.',
            'branch_id.required' => 'يرجى اختيار الفرع.',
            'branch_id.exists' => 'الفرع المختار غير موجود في النظام.',
            'month.required' => 'يرجى اختيار الشهر.',
            'year.required' => 'يرجى اختيار السنة.',
            'quantity.required_unless' => 'يرجى إدخال كمية مخزون آخر المدة.',
            'quantity.numeric' => 'يجب أن تكون الكمية رقماً صحيحاً أو عشرياً.',
            'quantity.min' => 'الكمية يجب ألا تقل عن صفر.',
            'unit_price.numeric' => 'يجب أن يكون سعر الوحدة اليدوي رقماً صحيحاً أو عشرياً.',
            'unit_price.min' => 'سعر الوحدة يجب ألا يقل عن صفر.',
            'last_inventory.required_if' => 'يرجى إدخال مبلغ رصيد آخر المدة.',
            'last_inventory.numeric' => 'يجب أن يكون مبلغ رصيد آخر المدة رقماً صحيحاً أو عشرياً.',
        ];
    }
}
