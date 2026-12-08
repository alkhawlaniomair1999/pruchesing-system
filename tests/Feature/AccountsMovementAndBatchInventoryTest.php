<?php

namespace Tests\Feature;

use App\Models\accounts;
use App\Models\AccountTransfer;
use App\Models\Branch;
use App\Models\casher_procs;
use App\Models\cashers;
use App\Models\details;
use App\Models\inventories;
use App\Models\items;
use App\Models\Payment;
use App\Models\Suppliers;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AccountsMovementAndBatchInventoryTest extends TestCase
{
    use DatabaseTransactions;

    public function test_accounts_movement_report_calculates_box_and_bank_movements_and_running_balance(): void
    {
        $user = User::first() ?? User::factory()->create();
        $branch = Branch::create(['branch' => 'فرع اختبار حركة الحسابات']);
        $item = items::firstOrFail();
        $supplier = Suppliers::firstOrFail();

        $box = accounts::create([
            'account' => 'صندوق اختبار الحركة',
            'type' => 'box',
            'branch_id' => $branch->id,
            'debt' => 1550.00,
            'credit' => 500.00,
            'balance' => 1050.00,
        ]);

        $bank = accounts::create([
            'account' => 'بنك اختبار الحركة',
            'type' => 'bank',
            'branch_id' => $branch->id,
            'debt' => 3100.00,
            'credit' => 150.00,
            'balance' => 2950.00,
        ]);

        $casher = cashers::create([
            'casher' => 'كاشير اختبار الحركة',
            'branch_id' => $branch->id,
        ]);

        // 1. مبيعات كاشير (+500 للصندوق، +800 للبنك)
        casher_procs::create([
            'casher_id' => $casher->id,
            'box_account_id' => $box->id,
            'date' => '2026-12-03',
            'total' => 1300.00,
            'cash' => 500.00,
            'bank' => 800.00,
            'out' => 0.00,
            'plus' => 0.00,
        ]);

        // 2. مشتريات نقدية (-200 من الصندوق) ومرتجع نقدي (+50 للصندوق)
        details::create([
            'detail' => 'شراء نقدي تجريبي',
            'quantity' => 2,
            'invoice_number' => 'MOV-101',
            'price' => 200.00,
            'total' => 200.00,
            'item_id' => $item->id,
            'branch_id' => $branch->id,
            'payment_method' => 'cash',
            'account_id' => $box->id,
            'tax' => 'False',
            'date' => '2026-12-04',
        ]);

        details::create([
            'detail' => 'مرتجع نقدي تجريبي',
            'quantity' => -1,
            'invoice_number' => 'MOV-102',
            'price' => -50.00,
            'total' => -50.00,
            'item_id' => $item->id,
            'branch_id' => $branch->id,
            'payment_method' => 'cash',
            'account_id' => $box->id,
            'tax' => 'False',
            'date' => '2026-12-04',
        ]);

        // 3. سند دفع مورد (-150 من البنك)
        Payment::create([
            'supplier' => $supplier->id,
            'account' => $bank->id,
            'amount' => 150.00,
            'date' => '2026-12-05',
            'details' => 'سداد تجريبي من البنك',
        ]);

        // 4. تحويل من الصندوق إلى البنك (300)
        AccountTransfer::create([
            'transfer_number' => 'TRF-TEST-9901',
            'from_account_id' => $box->id,
            'to_account_id' => $bank->id,
            'amount' => 300.00,
            'date' => '2026-12-05',
            'notes' => 'إيداع نقدي للبنك',
            'user_id' => $user->id,
        ]);

        // فحص كشف الصندوق
        $boxResponse = $this->actingAs($user)->post(route('reports.accounts_movement'), [
            'account_id' => $box->id,
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-06',
        ]);

        $boxResponse->assertOk();
        $boxLedgers = $boxResponse->viewData('accountLedgers');
        $this->assertCount(1, $boxLedgers);
        $this->assertEquals(1000.00, $boxLedgers[0]['previous_balance']);
        $this->assertEquals(550.00, $boxLedgers[0]['period_inflow']);
        $this->assertEquals(500.00, $boxLedgers[0]['period_outflow']);
        $this->assertEquals(1050.00, $boxLedgers[0]['ending_balance']);
        $this->assertCount(4, $boxLedgers[0]['movements']);

        // فحص كشف البنك
        $bankResponse = $this->actingAs($user)->get(route('reports.accounts_movement', [
            'account_id' => $bank->id,
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-06',
        ]));

        $bankResponse->assertOk();
        $bankLedgers = $bankResponse->viewData('accountLedgers');
        $this->assertCount(1, $bankLedgers);
        $this->assertEquals(2000.00, $bankLedgers[0]['previous_balance']);
        $this->assertEquals(1100.00, $bankLedgers[0]['period_inflow']);
        $this->assertEquals(150.00, $bankLedgers[0]['period_outflow']);
        $this->assertEquals(2950.00, $bankLedgers[0]['ending_balance']);
        $this->assertCount(3, $bankLedgers[0]['movements']);

        // فحص التقرير الشامل لجميع الصناديق والبنك
        $allResponse = $this->actingAs($user)->get(route('reports.accounts_movement', [
            'account_type' => 'all',
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-06',
        ]));

        $allResponse->assertOk()
            ->assertSee('صندوق اختبار الحركة')
            ->assertSee('بنك اختبار الحركة');
    }

    public function test_inventory_form_stores_multiple_items_at_once_with_quantity_and_amount_modes(): void
    {
        $user = User::first() ?? User::factory()->create();
        $branch = Branch::create(['branch' => 'فرع اختبار جرد متعدد']);
        $item1 = items::create(['item' => 'صنف جرد متعدد 1', 'unit_price' => 20.00]);
        $item2 = items::create(['item' => 'صنف جرد متعدد 2', 'unit_price' => 15.00]);

        $response = $this->actingAs($user)->post(route('inventory.store'), [
            'branch_id' => $branch->id,
            'month' => 12,
            'year' => 2026,
            'items' => [
                [
                    'item_id' => $item1->id,
                    'entry_type' => 'quantity',
                    'quantity' => 7.5,
                    'unit_price' => 25.00,
                ],
                [
                    'item_id' => $item2->id,
                    'entry_type' => 'amount',
                    'last_inventory' => 450.50,
                ],
            ],
        ]);

        $response->assertRedirect()->assertSessionHas('success');

        $savedRows = inventories::where('branch_id', $branch->id)
            ->where('month', 12)
            ->where('year', 2026)
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $savedRows);
        $this->assertEquals($item1->id, $savedRows[0]->item_id);
        $this->assertEquals('quantity', $savedRows[0]->entry_type);
        $this->assertEquals(7.5, (float) $savedRows[0]->quantity);
        $this->assertEquals(187.50, (float) $savedRows[0]->last_inventory);

        $this->assertEquals($item2->id, $savedRows[1]->item_id);
        $this->assertEquals('amount', $savedRows[1]->entry_type);
        $this->assertNull($savedRows[1]->quantity);
        $this->assertEquals(450.50, (float) $savedRows[1]->last_inventory);
    }

    public function test_inventory_batch_store_validates_missing_quantity_for_quantity_mode(): void
    {
        $user = User::first() ?? User::factory()->create();
        $branch = Branch::firstOrFail();
        $item = items::firstOrFail();

        $response = $this->actingAs($user)->post(route('inventory.store'), [
            'branch_id' => $branch->id,
            'month' => 12,
            'year' => 2026,
            'items' => [
                [
                    'item_id' => $item->id,
                    'entry_type' => 'quantity',
                    'quantity' => null,
                ],
            ],
        ]);

        $response->assertSessionHasErrors('items.0.quantity');
    }

    public function test_details_and_casher_proc_index_default_to_yesterday_data(): void
    {
        $user = User::first() ?? User::factory()->create();
        $branch = Branch::firstOrFail();
        $item = items::firstOrFail();
        $account = accounts::where('type', 'box')->first() ?? accounts::firstOrFail();
        $casher = cashers::firstOrFail();

        $yesterday = now()->subDay()->toDateString();
        $olderDate = now()->subDays(6)->toDateString();

        details::create([
            'detail' => 'تفصيل يوم أمس الافتراضي',
            'quantity' => 1,
            'invoice_number' => 'YEST-001',
            'price' => 100.00,
            'total' => 100.00,
            'item_id' => $item->id,
            'branch_id' => $branch->id,
            'payment_method' => 'cash',
            'account_id' => $account->id,
            'tax' => 'False',
            'date' => $yesterday,
        ]);

        details::create([
            'detail' => 'تفصيل قديم قبل ستة أيام',
            'quantity' => 1,
            'invoice_number' => 'OLD-001',
            'price' => 100.00,
            'total' => 100.00,
            'item_id' => $item->id,
            'branch_id' => $branch->id,
            'payment_method' => 'cash',
            'account_id' => $account->id,
            'tax' => 'False',
            'date' => $olderDate,
        ]);

        $detailsResp = $this->actingAs($user)->get(route('details.index'));
        $detailsResp->assertOk()
            ->assertViewHas('dateFrom', $yesterday)
            ->assertViewHas('dateTo', $yesterday)
            ->assertViewHas('isDefaultYesterday', true)
            ->assertSee('تفصيل يوم أمس الافتراضي')
            ->assertDontSee('تفصيل قديم قبل ستة أيام');

        $customDetailsResp = $this->actingAs($user)->get(route('details.index', [
            'date_from' => $olderDate,
            'date_to' => $olderDate,
        ]));
        $customDetailsResp->assertOk()
            ->assertViewHas('isDefaultYesterday', false)
            ->assertSee('تفصيل قديم قبل ستة أيام')
            ->assertDontSee('تفصيل يوم أمس الافتراضي');

        $yesterdayCasherProc = casher_procs::create([
            'casher_id' => $casher->id,
            'box_account_id' => $account->id,
            'date' => $yesterday,
            'total' => 9876.54,
            'cash' => 4000.00,
            'bank' => 5876.54,
            'out' => 0.00,
            'plus' => 0.00,
        ]);

        $olderCasherProc = casher_procs::create([
            'casher_id' => $casher->id,
            'box_account_id' => $account->id,
            'date' => $olderDate,
            'total' => 5432.19,
            'cash' => 2000.00,
            'bank' => 3432.19,
            'out' => 0.00,
            'plus' => 0.00,
        ]);

        $casherResp = $this->actingAs($user)->get(route('casher_proc.index'));
        $casherResp->assertOk()
            ->assertViewHas('dateFrom', $yesterday)
            ->assertViewHas('dateTo', $yesterday)
            ->assertViewHas('isDefaultYesterday', true);

        $shownCasherIds = $casherResp->viewData('casher_proc')->pluck('id')->all();
        $this->assertContains($yesterdayCasherProc->id, $shownCasherIds);
        $this->assertNotContains($olderCasherProc->id, $shownCasherIds);

        $customCasherResp = $this->actingAs($user)->get(route('casher_proc.index', [
            'date_from' => $olderDate,
            'date_to' => $olderDate,
        ]));
        $customCasherResp->assertOk()
            ->assertViewHas('isDefaultYesterday', false);

        $customCasherIds = $customCasherResp->viewData('casher_proc')->pluck('id')->all();
        $this->assertContains($olderCasherProc->id, $customCasherIds);
        $this->assertNotContains($yesterdayCasherProc->id, $customCasherIds);
    }
}
