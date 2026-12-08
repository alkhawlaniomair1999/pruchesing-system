<?php

namespace App\Http\Requests;

use App\Models\emps;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateEmployeeVacationRequest extends FormRequest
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
            'id' => ['required', 'integer', 'exists:employee_vacations,id'],
            'emp_id' => ['required', 'integer', 'exists:emps,id'],
            'return_date' => ['required', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id.required' => 'معرف سجل الإجازة مطلوب.',
            'id.exists' => 'سجل الإجازة المطلوب تعديله غير موجود.',
            'emp_id.required' => 'يرجى اختيار الموظف.',
            'emp_id.exists' => 'الموظف المختار غير موجود.',
            'return_date.required' => 'يرجى إدخال تاريخ عودة الموظف.',
            'return_date.date' => 'تاريخ العودة المدخل غير صالح.',
        ];
    }

    /**
     * التحقق من إتمام الموظف لسنة كاملة من تاريخ التوظيف قبل تاريخ العودة.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $employee = emps::query()->find($this->input('emp_id'));
                if (! $employee || empty($employee->date_hirring)) {
                    $validator->errors()->add('emp_id', 'لا يوجد تاريخ توظيف مسجل لهذا الموظف.');

                    return;
                }

                $hireDate = Carbon::parse($employee->date_hirring)->startOfDay();
                $returnDate = Carbon::parse($this->input('return_date'))->startOfDay();
                $firstYearAnniversary = $hireDate->copy()->addYear();

                if ($returnDate->lt($firstYearAnniversary)) {
                    $validator->errors()->add(
                        'return_date',
                        'لا يمكن تسجيل إجازة للموظف قبل إتمام سنة كاملة من تاريخ التوظيف ('.$firstYearAnniversary->format('Y-m-d').').'
                    );
                }
            },
        ];
    }
}
