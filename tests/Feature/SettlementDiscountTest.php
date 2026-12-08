<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\details;
use App\Models\items;
use App\Models\SettlementDiscount;
use App\Models\Suppliers;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SettlementDiscountTest extends TestCase
{
    use DatabaseTransactions;

    public function test_settlement_discounts_page_can_be_rendered(): void
    {
        $user = User::first() ?? User::factory()->create();

        $response = $this->actingAs($user)->get(route('settlement-discounts.index'));

        $response->assertStatus(200);
        $response->assertSee('خصم سداد الفواتير');
    }

    public function test_storing_discount_preserves_daily_details_but_lowers_reports_and_updates_supplier_statement(): void
    {
        $user = User::first() ?? User::factory()->create();
        $supplier = Suppliers::firstOrFail();
        $branch = Branch::firstOrFail();
        $itemsList = items::take(2)->get();
        $item1 = $itemsList->first();
        $item2 = $itemsList->last();

        $invoiceNo = 'INV-DISC-7701';

        // إنشاء صنفين في فاتورة واحدة بقيمة إجمالية 1000 (600 + 400)
        $detail1 = details::create([
            'detail' => 'صنف أول في الفاتورة',
            'quantity' => 10,
            'invoice_number' => $invoiceNo,
            'total' => 600.00,
            'tax' => 'False',
            'price' => 600.00,
            'payment_method' => 'credit',
            'date' => '2026-11-15',
            'item_id' => $item1->id,
            'branch_id' => $branch->id,
            'account_id' => $supplier->id,
            'supplier_id' => null,
        ]);

        $detail2 = details::create([
            'detail' => 'صنف ثاني في الفاتورة',
            'quantity' => 5,
            'invoice_number' => $invoiceNo,
            'total' => 400.00,
            'tax' => 'False',
            'price' => 400.00,
            'payment_method' => 'credit',
            'date' => '2026-11-15',
            'item_id' => $item2->id,
            'branch_id' => $branch->id,
            'account_id' => $supplier->id,
            'supplier_id' => null,
        ]);

        $initialSupplierDebt = round((float) $supplier->debt, 2);
        $initialSupplierBalance = round((float) $supplier->balance, 2);

        // تسجيل خصم سداد بقيمة 100 على الفاتورة
        $response = $this->actingAs($user)->post(route('settlement-discounts.store'), [
            'invoice_number' => $invoiceNo,
            'supplier_id' => $supplier->id,
            'discount_amount' => 100.00,
            'discount_date' => '2026-11-20',
            'notes' => 'خصم سداد نقدي',
        ]);

        $response->assertRedirect(route('settlement-discounts.index'));
        $response->assertSessionHas('success');

        // 1. التأكد من بقاء القيمة الأصلية للفاتورة في جدول التسجيل اليومي (details) بدون أي تغيير
        $detail1->refresh();
        $detail2->refresh();
        $this->assertEquals(600.00, round((float) $detail1->total, 2));
        $this->assertEquals(400.00, round((float) $detail2->total, 2));

        // 2. التأكد من تخفيض قيمة الأصناف ونزل خلال المدة في التقارير تناسبياً (600 تصبح 540، و400 تصبح 360)
        $adjustedRecords = SettlementDiscount::applyDiscountsToDetailRecords(
            details::where('invoice_number', $invoiceNo)->orderBy('id')->get()
        );
        $adj1 = $adjustedRecords->firstWhere('id', $detail1->id);
        $adj2 = $adjustedRecords->firstWhere('id', $detail2->id);

        $this->assertEquals(540.00, round((float) $adj1->total, 2));
        $this->assertEquals(540.00, round((float) $adj1->price, 2));
        $this->assertEquals(360.00, round((float) $adj2->total, 2));
        $this->assertEquals(360.00, round((float) $adj2->price, 2));

        // 3. التأكد من تحديث رصيد المورد
        $supplier->refresh();
        $this->assertEquals(round($initialSupplierDebt + 100.00, 2), round((float) $supplier->debt, 2));
        $this->assertEquals(round($initialSupplierBalance + 100.00, 2), round((float) $supplier->balance, 2));

        // 4. التأكد من ظهور عملية خصم السداد في كشف حساب المورد
        $statementResponse = $this->actingAs($user)->post(route('reports.supplier_statement'), [
            'supplier_id' => $supplier->id,
            'date_from' => '2026-11-01',
            'date_to' => '2026-11-30',
        ]);
        $statementResponse->assertStatus(200);
        $statementResponse->assertSee('خصم سداد');
        $statementResponse->assertSee($invoiceNo);
    }

    public function test_deleting_settlement_discount_reverses_supplier_balance_and_restores_report_values(): void
    {
        $user = User::first() ?? User::factory()->create();
        $supplier = Suppliers::firstOrFail();
        $branch = Branch::firstOrFail();
        $item = items::firstOrFail();

        $invoiceNo = 'INV-DISC-7702';

        $detail = details::create([
            'detail' => 'صنف فاتورة خصم للحذف',
            'quantity' => 4,
            'invoice_number' => $invoiceNo,
            'total' => 200.00,
            'tax' => 'False',
            'price' => 200.00,
            'payment_method' => 'credit',
            'date' => '2026-11-16',
            'item_id' => $item->id,
            'branch_id' => $branch->id,
            'account_id' => $supplier->id,
            'supplier_id' => null,
        ]);

        $initialDebt = round((float) $supplier->debt, 2);
        $initialBalance = round((float) $supplier->balance, 2);

        $this->actingAs($user)->post(route('settlement-discounts.store'), [
            'invoice_number' => $invoiceNo,
            'supplier_id' => $supplier->id,
            'discount_amount' => 20.00,
            'discount_date' => '2026-11-21',
        ]);

        $discount = SettlementDiscount::where('invoice_number', $invoiceNo)->firstOrFail();

        $deleteResponse = $this->actingAs($user)->delete(route('settlement-discounts.destroy', $discount->id));
        $deleteResponse->assertSessionHas('success');

        $this->assertNull(SettlementDiscount::find($discount->id));

        $supplier->refresh();
        $this->assertEquals($initialDebt, round((float) $supplier->debt, 2));
        $this->assertEquals($initialBalance, round((float) $supplier->balance, 2));

        $adjustedRecords = SettlementDiscount::applyDiscountsToDetailRecords(
            details::where('invoice_number', $invoiceNo)->get()
        );
        $this->assertEquals(200.00, round((float) $adjustedRecords->first()->total, 2));
    }
}
