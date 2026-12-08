<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEmployeeVacationRequest;
use App\Http\Requests\UpdateEmployeeVacationRequest;
use App\Models\EmployeeVacation;
use App\Models\emps;
use App\Models\SystemOperation;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class EmployeeVacationController extends Controller
{
    public function index(): View
    {
        $employees = emps::query()
            ->with('latestVacation')
            ->orderBy('id')
            ->get();

        $vacationSummaries = $employees->map(function (emps $emp): array {
            $entitlement = $emp->calculateVacationEntitlement();

            return [
                'id' => $emp->id,
                'name_emp' => $emp->name_emp,
                'branch' => $emp->branch,
                'salary' => round((float) ($emp->salary ?? 0), 2),
                'hire_date' => $entitlement['hire_date'],
                'last_return_date' => $entitlement['last_return_date'],
                'last_vacation_id' => $entitlement['last_vacation_id'],
                'completed_first_year' => $entitlement['completed_first_year'],
                'entitled_days' => $entitlement['entitled_days'],
                'daily_salary' => $entitlement['daily_salary'],
                'entitled_amount' => $entitlement['entitled_amount'],
            ];
        });

        $totalEntitledDays = round((float) $vacationSummaries->sum('entitled_days'), 2);
        $totalEntitledAmount = round((float) $vacationSummaries->sum('entitled_amount'), 2);

        $vacationRecords = EmployeeVacation::query()
            ->with('employee')
            ->orderByDesc('return_date')
            ->orderByDesc('id')
            ->get();

        return view('emp_vacations', compact(
            'employees',
            'vacationSummaries',
            'vacationRecords',
            'totalEntitledDays',
            'totalEntitledAmount'
        ));
    }

    public function store(StoreEmployeeVacationRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $vacation = EmployeeVacation::query()->create($validated);
        $employee = emps::query()->find($validated['emp_id']);

        SystemOperation::query()->create([
            'user_id' => auth()->id(),
            'operation_type' => 'إضافة',
            'details' => 'تسجيل عودة من إجازة للموظف: '.($employee->name_emp ?? $validated['emp_id']).' - تاريخ العودة: '.$vacation->return_date->format('Y-m-d'),
            'status' => 'successful',
        ]);

        return redirect()
            ->route('emp_vacations.index')
            ->with('success', 'تم تسجيل تاريخ عودة الموظف من الإجازة بنجاح.');
    }

    public function update(UpdateEmployeeVacationRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $vacation = EmployeeVacation::query()->findOrFail($validated['id']);

        $vacation->update([
            'emp_id' => $validated['emp_id'],
            'return_date' => $validated['return_date'],
        ]);

        $employee = emps::query()->find($validated['emp_id']);

        SystemOperation::query()->create([
            'user_id' => auth()->id(),
            'operation_type' => 'تعديل',
            'details' => 'تعديل تاريخ عودة من إجازة للموظف: '.($employee->name_emp ?? $validated['emp_id']).' - تاريخ العودة: '.$validated['return_date'],
            'status' => 'successful',
        ]);

        return redirect()
            ->route('emp_vacations.index')
            ->with('success', 'تم تعديل سجل الإجازة بنجاح.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $vacation = EmployeeVacation::query()->with('employee')->findOrFail($id);
        $empName = $vacation->employee->name_emp ?? (string) $vacation->emp_id;
        $returnDate = $vacation->return_date ? $vacation->return_date->format('Y-m-d') : '-';

        $vacation->delete();

        SystemOperation::query()->create([
            'user_id' => auth()->id(),
            'operation_type' => 'حذف',
            'details' => 'حذف سجل إجازة للموظف: '.$empName.' - تاريخ العودة: '.$returnDate,
            'status' => 'successful',
        ]);

        return redirect()
            ->route('emp_vacations.index')
            ->with('success', 'تم حذف سجل الإجازة بنجاح.');
    }
}
