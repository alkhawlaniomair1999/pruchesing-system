<?php

namespace Tests\Feature;

use App\Models\accounts;
use App\Models\Branch;
use App\Models\Department;
use App\Models\details;
use App\Models\items;
use App\Models\Suppliers;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ExcludedDeptAndSuppliersBalancesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_withdrawals_and_accrued_expenses_department_is_excluded_from_income_statements_and_inventory(): void
    {
        $user = User::first() ?? User::factory()->create();
        $branch = Branch::firstOrFail();
        $account = accounts::firstOrFail();

        $excludedDept = Department::find(29) ?? Department::create([
            'name' => 'مسحوبات ومصروفات مستحقة',
            'sort_order' => 11,
        ]);

        $excludedItem = items::create([
            'item' => 'مسحوبات شخصية اختبارية 3333',
            'department_id' => $excludedDept->id,
        ]);

        details::create([
            'item_id' => $excludedItem->id,
            'branch_id' => $branch->id,
            'account_id' => $account->id,
            'detail' => 'مسحوبات مالك مستثناة',
            'quantity' => 1,
            'price' => 3333.00,
            'tax' => 'False',
            'total' => 3333.00,
            'payment_method' => 'cash',
            'date' => '2028-07-10',
        ]);

        // 1. قائمة الدخل التفصيلية
        $detailed = $this->actingAs($user)->post(route('reports.income_statement'), [
            'date_from' => '2028-07-01',
            'date_to' => '2028-07-31',
        ]);
        $detailed->assertOk()
            ->assertDontSee('مسحوبات شخصية اختبارية 3333')
            ->assertDontSee('3,333.00');
        $this->assertEquals(0.0, (float) $detailed->viewData('totalGaExpenses'));

        // 2. قائمة الدخل التجميعية حسب القسم
        $summary = $this->actingAs($user)->post(route('reports.income_statement_summary'), [
            'date_from' => '2028-07-01',
            'date_to' => '2028-07-31',
        ]);
        $summary->assertOk()
            ->assertDontSee('مسحوبات شخصية اختبارية 3333')
            ->assertDontSee('3,333.00');
        $this->assertEquals(0.0, (float) $summary->viewData('totalGaExpenses'));

        // 3. قائمة الدخل المختصرة
        $brief = $this->actingAs($user)->post(route('reports.income_statement_brief'), [
            'date_from' => '2028-07-01',
            'date_to' => '2028-07-31',
        ]);
        $brief->assertOk();
        $this->assertEquals(0.0, (float) $brief->viewData('totalGaExpenses'));
        $this->assertEquals(0.0, (float) $brief->viewData('totalCogs'));

        // 4. تقرير المخزون الشهري
        $inventoryReport = $this->actingAs($user)->post(route('reports.inventory'), [
            'month' => 7,
            'year' => 2028,
            'branch_ids' => [$branch->id],
        ]);
        $inventoryReport->assertOk()
            ->assertDontSee('مسحوبات شخصية اختبارية 3333')
            ->assertDontSee('3,333.00');

        // 5. شاشة إدخال المخزون
        $inventoryPage = $this->actingAs($user)->get(route('inventory.index'));
        $inventoryPage->assertOk()
            ->assertDontSee('مسحوبات شخصية اختبارية 3333');
    }

    public function test_suppliers_balances_report_lists_only_non_zero_suppliers_and_supports_filters(): void
    {
        $user = User::first() ?? User::factory()->create();
        $branch = Branch::firstOrFail();
        $item = items::firstOrFail();

        $owedToSupplier = Suppliers::create([
            'supplier' => 'مورد دائن اختباري غير صفري',
            'tax_number' => '310000000000001',
            'debt' => 100.00,
            'credit' => 600.00,
            'balance' => -500.00,
        ]);

        $owedBySupplier = Suppliers::create([
            'supplier' => 'مورد مدين اختباري غير صفري',
            'tax_number' => '310000000000002',
            'debt' => 900.00,
            'credit' => 200.00,
            'balance' => 700.00,
        ]);

        Suppliers::create([
            'supplier' => 'مورد صفري اختباري مستبعد',
            'tax_number' => '310000000000003',
            'debt' => 400.00,
            'credit' => 400.00,
            'balance' => 0.00,
        ]);

        // عرض جميع الموردين ذوي الرصيد != 0
        $allResp = $this->actingAs($user)->get(route('reports.suppliers_balances'));
        $allResp->assertOk()
            ->assertSee('مورد دائن اختباري غير صفري')
            ->assertSee('مورد مدين اختباري غير صفري')
            ->assertDontSee('مورد صفري اختباري مستبعد');

        // تصفية المستحق للموردين فقط (دائن)
        $owedToResp = $this->actingAs($user)->post(route('reports.suppliers_balances'), [
            'balance_type' => 'owed_to_supplier',
        ]);
        $owedToResp->assertOk()
            ->assertSee('مورد دائن اختباري غير صفري')
            ->assertDontSee('مورد مدين اختباري غير صفري')
            ->assertDontSee('مورد صفري اختباري مستبعد');

        // تصفية المستحق على الموردين فقط (مدين)
        $owedByResp = $this->actingAs($user)->post(route('reports.suppliers_balances'), [
            'balance_type' => 'owed_by_supplier',
        ]);
        $owedByResp->assertOk()
            ->assertSee('مورد مدين اختباري غير صفري')
            ->assertDontSee('مورد دائن اختباري غير صفري')
            ->assertDontSee('مورد صفري اختباري مستبعد');

        // التحقق من التصفية "حتى تاريخ" (فاتورة آجلة بقيمة 500 بعد تاريخ القطع تجعل رصيده قبلها صفراً)
        details::create([
            'item_id' => $item->id,
            'branch_id' => $branch->id,
            'account_id' => $owedToSupplier->id,
            'supplier_id' => $owedToSupplier->id,
            'detail' => 'فاتورة بعد تاريخ القطع',
            'invoice_number' => 'SUP-CUT-1',
            'quantity' => 1,
            'price' => 500.00,
            'tax' => 'False',
            'total' => 500.00,
            'payment_method' => 'credit',
            'date' => '2028-08-15',
        ]);

        $asOfResp = $this->actingAs($user)->get(route('reports.suppliers_balances', [
            'date_to' => '2028-08-01',
        ]));
        $asOfResp->assertOk()
            ->assertDontSee('مورد دائن اختباري غير صفري')
            ->assertSee('مورد مدين اختباري غير صفري');
    }
}
