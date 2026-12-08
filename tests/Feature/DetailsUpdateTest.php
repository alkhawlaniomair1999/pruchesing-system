<?php

namespace Tests\Feature;

use App\Models\accounts;
use App\Models\Branch;
use App\Models\details;
use App\Models\items;
use App\Models\Suppliers;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DetailsUpdateTest extends TestCase
{
    use DatabaseTransactions;

    public function test_updating_detail_from_cash_to_credit_restores_box_balance_and_increases_supplier_credit(): void
    {
        $user = User::first() ?? User::factory()->create();
        $box = accounts::firstOrFail();
        $supplier = Suppliers::firstOrFail();
        $item = items::firstOrFail();
        $branch = Branch::firstOrFail();

        $initialBoxCredit = round((float) $box->credit, 2);
        $initialBoxBalance = round((float) $box->balance, 2);
        $initialSupplierCredit = round((float) $supplier->credit, 2);
        $initialSupplierBalance = round((float) $supplier->balance, 2);

        // 1. إضافة فاتورة نقداً من الصندوق بقيمة 500
        $this->actingAs($user)->post(route('details.store'), [
            'detail' => 'فاتورة مشتريات نقدية للتجربة',
            'invoice_number' => 'INV-EDIT-101',
            'totalPrice' => 500.00,
            'item' => $item->id,
            'quantity' => 10,
            'branch' => $branch->id,
            'payment_method' => 'cash',
            'account' => $box->id,
            'supplier' => $supplier->id,
            'date' => '2026-11-22',
            'tax' => 'True',
            'tax_supplier_id' => $supplier->id,
        ]);

        $detail = details::where('invoice_number', 'INV-EDIT-101')->firstOrFail();

        $box->refresh();
        $this->assertEquals(round($initialBoxCredit + 500.00, 2), round((float) $box->credit, 2));
        $this->assertEquals(round($initialBoxBalance - 500.00, 2), round((float) $box->balance, 2));

        // 2. تعديل الفاتورة من نقد إلى آجل على المورد
        $updateResponse = $this->actingAs($user)->post(route('details.update'), [
            'id' => $detail->id,
            'detail' => 'فاتورة مشتريات محولة إلى آجل',
            'invoice_number' => 'INV-EDIT-101',
            'totalPrice' => 500.00,
            'item' => $item->id,
            'quantity' => 10,
            'branch' => $branch->id,
            'payment_method' => 'credit',
            'account' => $box->id,
            'supplier' => $supplier->id,
            'date' => '2026-11-22',
            'tax' => 'True',
            'tax_supplier_id' => $supplier->id,
        ]);

        $updateResponse->assertSessionHas('success');

        $detail->refresh();
        $box->refresh();
        $supplier->refresh();

        $this->assertEquals('credit', $detail->payment_method);
        $this->assertEquals($supplier->id, $detail->account_id);

        // التأكد من خروج المبلغ من دائن الصندوق وعودة رصيد الصندوق كما كان
        $this->assertEquals($initialBoxCredit, round((float) $box->credit, 2));
        $this->assertEquals($initialBoxBalance, round((float) $box->balance, 2));

        // التأكد من زيادة دائن المورد بقيمة 500 وتحديث رصيده
        $this->assertEquals(round($initialSupplierCredit + 500.00, 2), round((float) $supplier->credit, 2));
        $this->assertEquals(round($initialSupplierBalance - 500.00, 2), round((float) $supplier->balance, 2));
    }

    public function test_updating_credit_detail_to_another_supplier_does_not_touch_cash_account(): void
    {
        $user = User::first() ?? User::factory()->create();
        $box = accounts::firstOrFail();
        $suppliers = Suppliers::take(2)->get();
        $supplier1 = $suppliers->first();
        $supplier2 = $suppliers->last();
        $item = items::firstOrFail();
        $branch = Branch::firstOrFail();

        $initialBoxCredit = round((float) $box->credit, 2);
        $initialSup1Credit = round((float) $supplier1->credit, 2);
        $initialSup2Credit = round((float) $supplier2->credit, 2);

        $this->actingAs($user)->post(route('details.store'), [
            'detail' => 'فاتورة آجلة للمورد الأول',
            'invoice_number' => 'INV-EDIT-102',
            'totalPrice' => 300.00,
            'item' => $item->id,
            'quantity' => 5,
            'branch' => $branch->id,
            'payment_method' => 'credit',
            'account' => $box->id,
            'supplier' => $supplier1->id,
            'date' => '2026-11-22',
            'tax' => 'False',
        ]);

        $detail = details::where('invoice_number', 'INV-EDIT-102')->firstOrFail();

        // تغيير المورد من المورد الأول إلى المورد الثاني
        $this->actingAs($user)->post(route('details.update'), [
            'id' => $detail->id,
            'detail' => 'فاتورة آجلة للمورد الثاني',
            'invoice_number' => 'INV-EDIT-102',
            'totalPrice' => 300.00,
            'item' => $item->id,
            'quantity' => 5,
            'branch' => $branch->id,
            'payment_method' => 'credit',
            'account' => $box->id,
            'supplier' => $supplier2->id,
            'date' => '2026-11-22',
            'tax' => 'False',
        ]);

        $box->refresh();
        $supplier1->refresh();
        $supplier2->refresh();

        $this->assertEquals($initialBoxCredit, round((float) $box->credit, 2));
        $this->assertEquals($initialSup1Credit, round((float) $supplier1->credit, 2));
        $this->assertEquals(round($initialSup2Credit + 300.00, 2), round((float) $supplier2->credit, 2));
    }

    public function test_storing_multi_item_invoice_creates_all_items_and_updates_supplier_balance_at_once(): void
    {
        $user = User::first() ?? User::factory()->create();
        $supplier = Suppliers::firstOrFail();
        $branch = Branch::firstOrFail();
        $itemsList = items::take(3)->get();

        $initialSupplierCredit = round((float) $supplier->credit, 2);
        $initialSupplierBalance = round((float) $supplier->balance, 2);

        $response = $this->actingAs($user)->post(route('details.store'), [
            'invoice_number' => 'INV-MULTI-5001',
            'date' => '2026-11-22',
            'branch' => $branch->id,
            'payment_method' => 'credit',
            'supplier' => $supplier->id,
            'tax' => 'True',
            'tax_supplier_id' => $supplier->id,
            'items' => [
                [
                    'item' => $itemsList[0]->id,
                    'detail' => 'صنف 1 في الفاتورة',
                    'quantity' => 10,
                    'totalPrice' => 115.00,
                ],
                [
                    'item' => $itemsList[1]->id,
                    'detail' => 'صنف 2 في الفاتورة',
                    'quantity' => 5,
                    'totalPrice' => 230.00,
                ],
                [
                    'item' => $itemsList[2]->id,
                    'detail' => 'صنف 3 في الفاتورة',
                    'quantity' => 2,
                    'totalPrice' => 57.50,
                ],
            ],
        ]);

        $response->assertSessionHas('success');

        $createdRecords = details::where('invoice_number', 'INV-MULTI-5001')->get();
        $this->assertCount(3, $createdRecords);
        $this->assertEquals(402.50, round((float) $createdRecords->sum('total'), 2));
        $this->assertEquals(350.00, round((float) $createdRecords->sum('price'), 2));

        $supplier->refresh();
        $this->assertEquals(round($initialSupplierCredit + 402.50, 2), round((float) $supplier->credit, 2));
        $this->assertEquals(round($initialSupplierBalance - 402.50, 2), round((float) $supplier->balance, 2));
    }
}
