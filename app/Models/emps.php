<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class emps extends Model
{
    use HasFactory;

    protected $fillable = ['name_emp', 'branch', 'country', 'salary', 'date_hirring', 'updated_at', 'created_at'];

    public function vacations(): HasMany
    {
        return $this->hasMany(EmployeeVacation::class, 'emp_id');
    }

    public function latestVacation(): HasOne
    {
        return $this->hasOne(EmployeeVacation::class, 'emp_id')
            ->ofMany(['return_date' => 'max', 'id' => 'max']);
    }

    /**
     * حساب مستحقات إجازة الموظف (21 يوماً في السنة بعد إتمام أول سنة من تاريخ التوظيف).
     *
     * @return array{
     *     hire_date: ?string,
     *     last_return_date: ?string,
     *     last_vacation_id: ?int,
     *     completed_first_year: bool,
     *     entitled_days: float,
     *     daily_salary: float,
     *     entitled_amount: float
     * }
     */
    public function calculateVacationEntitlement(?Carbon $asOf = null): array
    {
        $today = ($asOf ? $asOf->copy() : Carbon::today())->startOfDay();
        $salary = (float) ($this->salary ?? 0);
        $dailySalary = $salary / 30;

        $latestVacation = $this->relationLoaded('latestVacation')
            ? $this->latestVacation
            : $this->latestVacation()->first();

        $lastReturnDate = $latestVacation && $latestVacation->return_date
            ? Carbon::parse($latestVacation->return_date)->startOfDay()
            : null;

        if (empty($this->date_hirring)) {
            return [
                'hire_date' => null,
                'last_return_date' => $lastReturnDate?->format('Y-m-d'),
                'last_vacation_id' => $latestVacation?->id,
                'completed_first_year' => false,
                'entitled_days' => 0.0,
                'daily_salary' => round($dailySalary, 2),
                'entitled_amount' => 0.0,
            ];
        }

        $hireDate = Carbon::parse($this->date_hirring)->startOfDay();
        $firstYearAnniversary = $hireDate->copy()->addYear();
        $completedFirstYear = $today->gte($firstYearAnniversary);

        if (! $completedFirstYear) {
            return [
                'hire_date' => $hireDate->format('Y-m-d'),
                'last_return_date' => $lastReturnDate?->format('Y-m-d'),
                'last_vacation_id' => $latestVacation?->id,
                'completed_first_year' => false,
                'entitled_days' => 0.0,
                'daily_salary' => round($dailySalary, 2),
                'entitled_amount' => 0.0,
            ];
        }

        $baseDate = $lastReturnDate ?? $hireDate;

        if ($baseDate->gte($today)) {
            $entitledDays = 0.0;
        } else {
            $fullYears = (int) $baseDate->diff($today)->y;
            $afterFullYears = $baseDate->copy()->addYears($fullYears);
            $remainingDays = (int) $afterFullYears->diffInDays($today);
            $daysInCurrentYear = (int) $afterFullYears->diffInDays($afterFullYears->copy()->addYear());

            $entitledDays = round(($fullYears + ($remainingDays / $daysInCurrentYear)) * 21, 2);
        }

        $entitledAmount = round($entitledDays * $dailySalary, 2);

        return [
            'hire_date' => $hireDate->format('Y-m-d'),
            'last_return_date' => $lastReturnDate?->format('Y-m-d'),
            'last_vacation_id' => $latestVacation?->id,
            'completed_first_year' => true,
            'entitled_days' => $entitledDays,
            'daily_salary' => round($dailySalary, 2),
            'entitled_amount' => $entitledAmount,
        ];
    }
}
