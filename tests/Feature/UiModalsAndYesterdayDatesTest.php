<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class UiModalsAndYesterdayDatesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_entry_forms_default_to_yesterday_instead_of_today(): void
    {
        $user = User::factory()->create();
        $yesterday = now()->subDay()->toDateString();

        $pages = [
            'details.index' => 'id="date" name="date" value="'.$yesterday.'"',
            'casher_proc.index' => 'id="date" name="date" value="'.$yesterday.'"',
            'pay.index' => 'id="date" name="date" value="'.$yesterday.'"',
            'supplier.index' => 'id="date" name="date" value="'.$yesterday.'"',
            'receipt.index' => 'id="date" name="date" value="'.$yesterday.'"',
            'emps.index' => 'id="date_hirring" name="date_hirring" value="'.$yesterday.'"',
            'invoices.index' => 'id="invoice_date" name="invoice_date" value="'.$yesterday.'"',
            'account_transfer.index' => 'id="date" name="date" value="'.$yesterday.'"',
            'purchase-returns.index' => 'id="invoice_return_date" value="'.$yesterday.'"',
            'settlement-discounts.index' => 'value="'.$yesterday.'"',
            'emp_vacations.index' => 'id="return_date" name="return_date" value="'.$yesterday.'"',
        ];

        foreach ($pages as $routeName => $expectedFragment) {
            $response = $this->actingAs($user)->get(route($routeName));

            $response->assertOk();
            $response->assertSee($expectedFragment, false);
        }
    }

    public function test_edit_modals_have_unique_ids_and_data_attributes_without_collisions(): void
    {
        $user = User::factory()->create();

        $payResponse = $this->actingAs($user)->get(route('pay.index'));
        $payResponse->assertOk();
        $payResponse->assertSee('id="editPayId"', false);
        $payResponse->assertSee('id="editPayDate"', false);
        $this->assertSame(1, substr_count($payResponse->getContent(), 'id="date"'));

        $supplyResponse = $this->actingAs($user)->get(route('supplier.index'));
        $supplyResponse->assertOk();
        $supplyResponse->assertSee('id="editSupplyId"', false);
        $supplyResponse->assertSee('id="editSupplyDate"', false);
        $supplyResponse->assertSee('id="editAccountField"', false);
        $supplyResponse->assertSee('id="editPayType"', false);
        $this->assertSame(1, substr_count($supplyResponse->getContent(), 'id="date"'));
        $this->assertSame(1, substr_count($supplyResponse->getContent(), 'id="accountField"'));

        $casherResponse = $this->actingAs($user)->get(route('casher_proc.index'));
        $casherResponse->assertOk();
        $casherResponse->assertSee('id="editCasherProcId"', false);
        $casherResponse->assertSee("setSelectValue('editCasher'", false);

        $empResponse = $this->actingAs($user)->get(route('emps.index'));
        $empResponse->assertOk();
        $empResponse->assertSee('id="editDiscountForm"', false);
        $empResponse->assertSee('id="disEmpId"', false);
        $empResponse->assertSee('id="disEmpName"', false);
        $empResponse->assertSee('إدارة خصومات وسلف الموظف', false);

        $invoiceResponse = $this->actingAs($user)->get(route('invoices.index'));
        $invoiceResponse->assertOk();
        $invoiceResponse->assertSee('id="edit_invoice_id"', false);
        $invoiceResponse->assertSee('currentRow.dataset.invoiceDate', false);
    }

    public function test_users_and_init_and_receipt_pages_render_cleanly(): void
    {
        $user = User::factory()->create();

        $usersResponse = $this->actingAs($user)->get(route('users.index'));
        $usersResponse->assertOk();
        $this->assertSame(1, substr_count($usersResponse->getContent(), 'id="myModal"'));
        $usersResponse->assertSee('openEditUserModal(this)', false);
        $usersResponse->assertDontSee('z-index: 1;', false);

        $initResponse = $this->actingAs($user)->get(route('init.index'));
        $initResponse->assertOk();
        $initResponse->assertSee('escapeInitAttr', false);

        $receiptResponse = $this->actingAs($user)->get(route('receipt.index'));
        $receiptResponse->assertOk();
        $receiptResponse->assertSee("sortTable(5, 'receipt-table')", false);
        $receiptResponse->assertDontSee('toggleAccountField()', false);
    }

    public function test_global_assets_contain_yesterday_date_default_and_expanded_modal_styles(): void
    {
        $script = file_get_contents(public_path('assets/js/script.js'));
        $css = file_get_contents(public_path('assets/css/main.css'));

        $this->assertIsString($script);
        $this->assertStringContainsString('function getYesterdayIsoDate()', $script);
        $this->assertStringContainsString('function applyDefaultYesterdayDates(', $script);
        $this->assertStringContainsString('function setSelectValue(', $script);
        $this->assertStringNotContainsString('today.toISOString().split', $script);

        $this->assertIsString($css);
        $this->assertStringContainsString('max-width: 740px;', $css);
        $this->assertStringContainsString('@keyframes modalSlideIn', $css);
    }
}
