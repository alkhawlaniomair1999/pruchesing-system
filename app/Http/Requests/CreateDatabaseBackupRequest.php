<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateDatabaseBackupRequest extends FormRequest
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
            'label' => ['nullable', 'string', 'max:60'],
            'tables' => ['nullable', 'array'],
            'tables.*' => ['string', 'regex:/^[A-Za-z0-9_]+$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'label.max' => 'اسم النسخة الاختياري يجب ألا يتجاوز 60 حرفاً.',
            'tables.array' => 'تنسيق الجداول المختارة غير صحيح.',
            'tables.*.regex' => 'أحد أسماء الجداول المختارة غير صالح.',
        ];
    }
}
