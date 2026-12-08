<?php

namespace Tests\Feature;

use App\Models\EmployeeVacation;
use App\Models\emps;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class EmployeeVacationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_employee_before_completing_first_year_has_zero_entitled_days_and_amount(): void
    {
        $today = Carbon::create(2026, 11, 19);

        $emp = emps::query()->create([
            'name_emp' => 'موظف جديد',
            'branch' => 'الرئيسي',
            'country' => 'السعودية',
            'salary' => '3000',
            'date_hirring' => '2025-11-20',
        ]);

        $entitlement = $emp->calculateVacationEntitlement($today);

        $this->assertFalse($entitlement['completed_first_year']);
        $this->assertSame(0.0, $entitlement['entitled_days']);
        $this->assertSame(0.0, $entitlement['entitled_amount']);
    }

    public function test_employee_completing_exact_one_year_gets_full_21_days_and_accurate_amount(): void
    {
        $today = Carbon::create(2026, 11, 19);

        $emp = emps::query()->create([
            'name_emp' => 'موظف أتم سنة',
            'branch' => 'الرئيسي',
            'country' => 'اليمن',
            'salary' => '3000',
            'date_hirring' => '2025-11-19',
        ]);

        $entitlement = $emp->calculateVacationEntitlement($today);

        $this->assertTrue($entitlement['completed_first_year']);
        $this->assertSame(21.0, $entitlement['entitled_days']);
        $this->assertSame(100.0, $entitlement['daily_salary']);
        $this->assertSame(2100.0, $entitlement['entitled_amount']);
    }

    public function test_employee_with_recorded_vacation_calculates_from_latest_return_date(): void
    {
        $today = Carbon::create(2026, 11, 19);

        $emp = emps::query()->create([
            'name_emp' => 'موظف عائد من إجازة',
            'branch' => 'الفرع 1',
            'country' => 'مصر',
            'salary' => '4500',
            'date_hirring' => '2023-01-01',
        ]);

        EmployeeVacation::query()->create([
            'emp_id' => $emp->id,
            'return_date' => '2024-06-01',
        ]);

        EmployeeVacation::query()->create([
            'emp_id' => $emp->id,
            'return_date' => '2025-11-19',
        ]);

        $entitlement = $emp->calculateVacationEntitlement($today);

        $this->assertTrue($entitlement['completed_first_year']);
        $this->assertSame('2025-11-19', $entitlement['last_return_date']);
        $this->assertSame(21.0, $entitlement['entitled_days']);
        $this->assertSame(150.0, $entitlement['daily_salary']);
        $this->assertSame(3150.0, $entitlement['entitled_amount']);
    }

    public function test_employee_returning_today_has_zero_accrued_days(): void
    {
        $today = Carbon::create(2026, 11, 19);

        $emp = emps::query()->create([
            'name_emp' => 'موظف عاد اليوم',
            'branch' => 'الفرع 1',
            'country' => 'السودان',
            'salary' => '3600',
            'date_hirring' => '2024-01-01',
        ]);

        EmployeeVacation::query()->create([
            'emp_id' => $emp->id,
            'return_date' => '2026-11-19',
        ]);

        $entitlement = $emp->calculateVacationEntitlement($today);

        $this->assertTrue($entitlement['completed_first_year']);
        $this->assertSame(0.0, $entitlement['entitled_days']);
        $this->assertSame(0.0, $entitlement['entitled_amount']);
    }

    public function test_authenticated_user_can_view_store_update_and_delete_employee_vacation(): void
    {
        $user = User::factory()->create();

        $emp = emps::query()->create([
            'name_emp' => 'خالد الاختبار',
            'branch' => 'الرئيسي',
            'country' => 'السعودية',
            'salary' => '3000',
            'date_hirring' => Carbon::today()->subYears(2)->format('Y-m-d'),
        ]);

        $returnDate = Carbon::today()->subMonths(6)->format('Y-m-d');

        $response = $this->actingAs($user)->post(route('emp_vacations.store'), [
            'emp_id' => $emp->id,
            'return_date' => $returnDate,
        ]);

        $response->assertRedirect(route('emp_vacations.index'));
        $this->assertDatabaseHas('employee_vacations', [
            'emp_id' => $emp->id,
            'return_date' => $returnDate,
        ]);

        $vacation = EmployeeVacation::query()->where('emp_id', $emp->id)->firstOrFail();

        $pageResponse = $this->actingAs($user)->get(route('emp_vacations.index'));
        $pageResponse->assertOk();
        $pageResponse->assertSee('خالد الاختبار');
        $pageResponse->assertSee($returnDate);

        $updatedReturnDate = Carbon::today()->subMonths(3)->format('Y-m-d');
        $updateResponse = $this->actingAs($user)->post(route('emp_vacations.update'), [
            'id' => $vacation->id,
            'emp_id' => $emp->id,
            'return_date' => $updatedReturnDate,
        ]);

        $updateResponse->assertRedirect(route('emp_vacations.index'));
        $this->assertDatabaseHas('employee_vacations', [
            'id' => $vacation->id,
            'return_date' => $updatedReturnDate,
        ]);

        $deleteResponse = $this->actingAs($user)->get(route('emp_vacations.destroy', $vacation->id));
        $deleteResponse->assertRedirect(route('emp_vacations.index'));
        $this->assertDatabaseMissing('employee_vacations', [
            'id' => $vacation->id,
        ]);
    }

    public function test_cannot_record_vacation_before_employee_completes_first_year(): void
    {
        $user = User::factory()->create();

        $emp = emps::query()->create([
            'name_emp' => 'موظف لم يكمل سنة',
            'branch' => 'الرئيسي',
            'country' => 'السعودية',
            'salary' => '3000',
            'date_hirring' => Carbon::today()->subMonths(6)->format('Y-m-d'),
        ]);

        $response = $this->actingAs($user)->post(route('emp_vacations.store'), [
            'emp_id' => $emp->id,
            'return_date' => Carbon::today()->format('Y-m-d'),
        ]);

        $response->assertSessionHasErrors('return_date');
        $this->assertDatabaseMissing('employee_vacations', [
            'emp_id' => $emp->id,
        ]);
    }

    public function test_guest_is_redirected_from_vacations_page(): void
    {
        $response = $this->get(route('emp_vacations.index'));
        $response->assertRedirect(route('login'));
    }
}
