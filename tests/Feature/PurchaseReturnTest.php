<?php

namespace Tests\Feature;

use App\Models\accounts;
use App\Models\Branch;
use App\Models\details;
use App\Models\items;
use App\Models\PurchaseReturn;
use App\Models\Suppliers;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PurchaseReturnTest extends TestCase
{
    use DatabaseTransactions;

    public function test_purchase_returns_page_can_be_rendered(): void
    {
        $user = User::first() ?? User::factory()->create();

        $response = $this->actingAs($user)->get(route('purchase-returns.index'));

        $response->assertStatus(200);
        $response->assertSee('مرتجع المشتريات');
    }

    public function test_item_return_creates_negative_detail_and_adjusts_cash_account_balance(): void
    {
        $user = User::first() ?? User::factory()->create();
        $item = items::firstOrFail();
        $branch = Branch::firstOrFail();
        $account = accounts::firstOrFail();

        $initialCredit = round((float) $account->credit, 2);
        $initialBalance = round((float) $account->balance, 2);

        $response = $this->actingAs($user)->post(route('purchase-returns.store'), [
            'return_mode' => 'item',
            'item_id' => $item->id,
            'branch_id' => $branch->id,
            'payment_method' => 'cash',
            'account_id' => $account->id,
            'tax' => 'True',
            'returned_quantity' => 5,
            'total_amount' => 115.00,
            'return_date' => '2026-11-22',
            'reason' => 'تلف جزء من البضاعة',
        ]);

        $response->assertRedirect(route('purchase-returns.index'));
        $response->assertSessionHas('success');

        $purchaseReturn = PurchaseReturn::latest('id')->first();
        $this->assertNotNull($purchaseReturn);
        $this->assertEquals('item', $purchaseReturn->return_type);
        $this->assertEquals(5.000, (float) $purchaseReturn->returned_quantity);
        $this->assertEquals(100.00, (float) $purchaseReturn->price_before_tax);
        $this->assertEquals(15.00, (float) $purchaseReturn->tax_amount);
        $this->assertEquals(115.00, (float) $purchaseReturn->total_amount);

        // التحقق من إنشاء قيد عكسي سالب في جدول details لضبط المخزون والتقارير
        $linkedDetail = details::find($purchaseReturn->linked_detail_id);
        $this->assertNotNull($linkedDetail);
        $this->assertEquals(-5.000, (float) $linkedDetail->quantity);
        $this->assertEquals(-100.00, (float) $linkedDetail->price);
        $this->assertEquals(-115.00, (float) $linkedDetail->total);

        // التحقق من تعديل رصيد الحساب النقدي
        $account->refresh();
        $this->assertEquals(round($initialCredit - 115.00, 2), round((float) $account->credit, 2));
        $this->assertEquals(round($initialBalance + 115.00, 2), round((float) $account->balance, 2));
    }

    public function test_invoice_return_with_partial_quantity_adjusts_supplier_and_reports(): void
    {
        $user = User::first() ?? User::factory()->create();
        $item = items::firstOrFail();
        $branch = Branch::firstOrFail();
        $supplier = Suppliers::firstOrFail();

        // إنشاء فاتورة مشتريات آجلة بكمية 10 وإجمالي 230
        $originalDetail = details::create([
            'detail' => 'شراء تجريبي للفاتورة',
            'quantity' => 10,
            'invoice_number' => 'INV-TEST-9901',
            'total' => 230.00,
            'tax' => 'True',
            'price' => 200.00,
            'payment_method' => 'credit',
            'date' => '2026-11-20',
            'item_id' => $item->id,
            'branch_id' => $branch->id,
            'account_id' => $supplier->id,
            'supplier_id' => $supplier->id,
        ]);

        $initialSupplierCredit = round((float) $supplier->credit, 2);
        $initialSupplierBalance = round((float) $supplier->balance, 2);

        // إرجاع كمية 3 من أصل 10 من الفاتورة (بمبلغ 69.00)
        $response = $this->actingAs($user)->post(route('purchase-returns.store'), [
            'return_mode' => 'invoice',
            'invoice_number' => 'INV-TEST-9901',
            'return_date' => '2026-11-22',
            'reason' => 'مرتجع جزئي من الفاتورة',
            'invoice_items' => [
                [
                    'detail_id' => $originalDetail->id,
                    'selected' => 1,
                    'returned_quantity' => 3,
                    'return_total' => 69.00,
                ],
            ],
        ]);

        $response->assertRedirect(route('purchase-returns.index'));
        $response->assertSessionHas('success');

        $purchaseReturn = PurchaseReturn::where('original_detail_id', $originalDetail->id)->first();
        $this->assertNotNull($purchaseReturn);
        $this->assertEquals('invoice', $purchaseReturn->return_type);
        $this->assertEquals(3.000, (float) $purchaseReturn->returned_quantity);
        $this->assertEquals(69.00, (float) $purchaseReturn->total_amount);

        // التحقق من تعديل رصيد المورد
        $supplier->refresh();
        $this->assertEquals(round($initialSupplierCredit - 69.00, 2), round((float) $supplier->credit, 2));
        $this->assertEquals(round($initialSupplierBalance + 69.00, 2), round((float) $supplier->balance, 2));

        // التحقق من ظهور المرتجع في كشف حساب المورد في جانب المدين
        $statementResponse = $this->actingAs($user)->post(route('reports.supplier_statement'), [
            'supplier_id' => $supplier->id,
            'date_from' => '2026-11-01',
            'date_to' => '2026-11-30',
        ]);
        $statementResponse->assertStatus(200);
        $statementResponse->assertSee('مرتجع مشتريات');
    }

    public function test_deleting_purchase_return_reverses_balance_and_deletes_linked_detail(): void
    {
        $user = User::first() ?? User::factory()->create();
        $item = items::firstOrFail();
        $branch = Branch::firstOrFail();
        $account = accounts::firstOrFail();

        $initialCredit = round((float) $account->credit, 2);
        $initialBalance = round((float) $account->balance, 2);

        $this->actingAs($user)->post(route('purchase-returns.store'), [
            'return_mode' => 'item',
            'item_id' => $item->id,
            'branch_id' => $branch->id,
            'payment_method' => 'cash',
            'account_id' => $account->id,
            'tax' => 'False',
            'returned_quantity' => 2,
            'total_amount' => 50.00,
            'return_date' => '2026-11-22',
            'reason' => 'مرتجع للحذف',
        ]);

        $purchaseReturn = PurchaseReturn::latest('id')->firstOrFail();
        $linkedDetailId = $purchaseReturn->linked_detail_id;

        $deleteResponse = $this->actingAs($user)->delete(route('purchase-returns.destroy', $purchaseReturn->id));
        $deleteResponse->assertSessionHas('success');

        $this->assertNull(PurchaseReturn::find($purchaseReturn->id));
        $this->assertNull(details::find($linkedDetailId));

        $account->refresh();
        $this->assertEquals($initialCredit, round((float) $account->credit, 2));
        $this->assertEquals($initialBalance, round((float) $account->balance, 2));
    }
}
