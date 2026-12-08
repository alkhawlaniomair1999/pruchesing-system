<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePurchaseReturnRequest extends FormRequest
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
        $mode = $this->input('return_mode', 'item');

        if ($mode === 'invoice') {
            return [
                'return_mode' => ['required', 'in:invoice,item'],
                'invoice_number' => ['required', 'string', 'max:255'],
                'return_date' => ['required', 'date'],
                'reason' => ['nullable', 'string', 'max:255'],
                'invoice_items' => ['required', 'array', 'min:1'],
                'invoice_items.*.detail_id' => ['required', 'integer', 'exists:details,id'],
                'invoice_items.*.selected' => ['nullable', 'boolean'],
                'invoice_items.*.returned_quantity' => ['nullable', 'numeric', 'min:0.001'],
                'invoice_items.*.return_total' => ['nullable', 'numeric', 'min:0.01'],
            ];
        }

        return [
            'return_mode' => ['required', 'in:invoice,item'],
            'original_detail_id' => ['nullable', 'integer', 'exists:details,id'],
            'invoice_number' => ['nullable', 'string', 'max:255'],
            'item_id' => ['required', 'integer', 'exists:items,id'],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'payment_method' => ['required', 'in:cash,credit'],
            'account_id' => [
                'required_if:payment_method,cash',
                'nullable',
                'integer',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($this->input('payment_method') === 'cash' && (int) $value !== 0 && ! \App\Models\accounts::where('id', $value)->exists()) {
                        $fail('الحساب المختار غير موجود.');
                    }
                },
            ],
            'supplier_account_id' => ['required_if:payment_method,credit', 'nullable', 'integer', 'exists:suppliers,id'],
            'tax' => ['required', 'in:True,False'],
            'tax_supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'returned_quantity' => ['nullable', 'numeric', 'min:0.001'],
            'total_amount' => ['required', 'numeric', 'min:0.01'],
            'return_date' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'invoice_number.required' => 'يرجى اختيار رقم الفاتورة.',
            'invoice_items.required' => 'يرجى تحديد صنف واحد على الأقل من الفاتورة للإرجاع.',
            'item_id.required' => 'يرجى اختيار الصنف.',
            'item_id.exists' => 'الصنف المختار غير موجود.',
            'branch_id.required' => 'يرجى اختيار الفرع.',
            'payment_method.required' => 'يرجى اختيار طريقة الدفع.',
            'account_id.required_if' => 'يرجى اختيار الحساب عند الدفع نقداً.',
            'supplier_account_id.required_if' => 'يرجى اختيار المورد عند الدفع آجلاً.',
            'returned_quantity.numeric' => 'الكمية المرتجعة يجب أن تكون رقماً.',
            'returned_quantity.min' => 'الكمية المرتجعة يجب أن تكون أكبر من صفر.',
            'total_amount.required' => 'يرجى إدخال إجمالي مبلغ المرتجع.',
            'total_amount.min' => 'مبلغ المرتجع يجب أن يكون أكبر من صفر.',
            'return_date.required' => 'يرجى تحديد تاريخ المرتجع.',
        ];
    }
}
