<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImportDatabaseBackupRequest extends FormRequest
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
            'backup_file' => [
                'required',
                'file',
                'max:51200',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value && method_exists($value, 'getClientOriginalExtension')) {
                        $ext = strtolower((string) $value->getClientOriginalExtension());
                        if ($ext !== 'sql') {
                            $fail('يجب أن يكون الملف المرفوع بصيغة .sql فقط.');
                        }
                    }
                },
            ],
            'confirm_restore' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'backup_file.required' => 'يرجى اختيار ملف النسخة الاحتياطية (.sql) للاستيراد.',
            'backup_file.file' => 'الملف المرفوع غير صالح.',
            'backup_file.max' => 'حجم ملف النسخة الاحتياطية يجب ألا يتجاوز 50 ميجابايت.',
            'confirm_restore.accepted' => 'يرجى تأكيد الموافقة على استبدال البيانات الحالية قبل تنفيذ الاستيراد.',
        ];
    }
}
