<?php

namespace Tests\Feature;

use App\Models\accounts;
use App\Models\Branch;
use App\Models\casher_procs;
use App\Models\cashers;
use App\Models\Department;
use App\Models\details;
use App\Models\inventories;
use App\Models\items;
use App\Models\SettlementDiscount;
use App\Models\Suppliers;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class InventoryValuationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_quantity_inventory_is_valued_using_latest_invoice_before_tax_unit_price(): void
    {
        $user = User::first() ?? User::factory()->create();
        $branch = Branch::firstOrFail();
        $supplier = Suppliers::firstOrFail();
        $account = accounts::firstOrFail();
        $dept = Department::where('id', '!=', 10)->firstOrFail();
        $unit = Unit::firstOrFail();

        $item = items::create([
            'item' => 'صنف اختبار تقييم مخزون',
            'department_id' => $dept->id,
            'unit_id' => $unit->id,
        ]);

        // فاتورة أولى بتاريخ 2026-11-05 بسعر وحدة قبل الضريبة = 50.00
        details::create([
            'item_id' => $item->id,
            'branch_id' => $branch->id,
            'account_id' => $account->id,
            'supplier_id' => $supplier->id,
            'detail' => 'فاتورة أولى',
            'invoice_number' => 'INV-VAL-01',
            'quantity' => 10,
            'price' => 500.00,
            'tax' => 'True',
            'total' => 575.00,
            'payment_method' => 'credit',
            'date' => '2026-11-05',
        ]);

        // فاتورة أحدث بتاريخ 2026-11-20 بسعر وحدة قبل الضريبة = 69.00
        details::create([
            'item_id' => $item->id,
            'branch_id' => $branch->id,
            'account_id' => $account->id,
            'supplier_id' => $supplier->id,
            'detail' => 'فاتورة أحدث',
            'invoice_number' => 'INV-VAL-02',
            'quantity' => 10,
            'price' => 690.00,
            'tax' => 'True',
            'total' => 793.50,
            'payment_method' => 'credit',
            'date' => '2026-11-20',
        ]);

        // إدخال مخزون آخر المدة لشهر نوفمبر 2026 بالكمية فقط (4.5 وحدة)
        $this->actingAs($user)
            ->post(route('inventory.store'), [
                'item_id' => $item->id,
                'branch_id' => $branch->id,
                'month' => 11,
                'year' => 2026,
                'entry_type' => 'quantity',
                'quantity' => 4.5,
            ])
            ->assertSessionHas('success');

        $record = inventories::where('item_id', $item->id)
            ->where('year', 2026)
            ->where('month', 11)
            ->firstOrFail();

        $this->assertEquals('quantity', $record->entry_type);
        $this->assertEquals(4.5, (float) $record->quantity);
        // 4.5 × 69.00 = 310.50
        $this->assertEquals(310.50, (float) $record->last_inventory);

        // التحقق من عرض القيمة المالية (310.50) داخل تقرير المخزون
        $reportResponse = $this->actingAs($user)->post(route('reports.inventory'), [
            'month' => 11,
            'year' => 2026,
        ]);

        $reportResponse->assertOk();
        $reportResponse->assertSee('310.50');
    }

    public function test_report_dynamically_uses_newer_invoice_and_settlement_discount_for_quantity_inventory(): void
    {
        $user = User::first() ?? User::factory()->create();
        $branch = Branch::firstOrFail();
        $supplier = Suppliers::firstOrFail();
        $account = accounts::firstOrFail();
        $dept = Department::where('id', '!=', 10)->firstOrFail();

        $item = items::create([
            'item' => 'صنف اختبار إعادة التقييم التلقائي',
            'department_id' => $dept->id,
        ]);

        details::create([
            'item_id' => $item->id,
            'branch_id' => $branch->id,
            'account_id' => $account->id,
            'supplier_id' => $supplier->id,
            'detail' => 'فاتورة 1',
            'invoice_number' => 'INV-DYN-1',
            'quantity' => 10,
            'price' => 1000.00,
            'tax' => 'False',
            'total' => 1000.00,
            'payment_method' => 'credit',
            'date' => '2026-11-10',
        ]);

        // إدخال كمية 5 -> مبدئياً 5 × 100 = 500
        $this->actingAs($user)->post(route('inventory.store'), [
            'item_id' => $item->id,
            'branch_id' => $branch->id,
            'month' => 11,
            'year' => 2026,
            'entry_type' => 'quantity',
            'quantity' => 5,
        ])->assertSessionHas('success');

        // نزول فاتورة أحدث في نفس الشهر بسعر وحدة 80.00 مع خصم سداد 100 ريال على الفاتورة (إجمالي 800 - 100 = 700 -> سعر الوحدة = 70.00)
        details::create([
            'item_id' => $item->id,
            'branch_id' => $branch->id,
            'account_id' => $account->id,
            'supplier_id' => $supplier->id,
            'detail' => 'فاتورة أحدث مع خصم سداد',
            'invoice_number' => 'INV-DYN-2',
            'quantity' => 10,
            'price' => 800.00,
            'tax' => 'False',
            'total' => 800.00,
            'payment_method' => 'credit',
            'date' => '2026-11-25',
        ]);

        SettlementDiscount::create([
            'invoice_number' => 'INV-DYN-2',
            'supplier_id' => $supplier->id,
            'original_invoice_total' => 800.00,
            'discount_amount' => 100.00,
            'discount_date' => '2026-11-26',
        ]);

        $sums = inventories::sumMonetaryValuesByItem(2026, 11, $branch->id);
        // 5 × 70.00 = 350.00
        $this->assertEquals(350.00, (float) ($sums[$item->id] ?? 0));
    }

    public function test_manual_unit_price_fallback_and_direct_amount_preservation(): void
    {
        $user = User::first() ?? User::factory()->create();
        $branch = Branch::firstOrFail();
        $dept = Department::where('id', '!=', 10)->firstOrFail();

        $itemNoInvoice = items::create([
            'item' => 'صنف بدون فاتورة سابقة',
            'department_id' => $dept->id,
        ]);

        $initialOctSum = round((float) inventories::sumMonetaryValuesByItem(2026, 10, $branch->id)->sum(), 2);

        // إدخال بالكمية مع سعر يدوي احتياطي (4 × 25.50 = 102.00)
        $this->actingAs($user)->post(route('inventory.store'), [
            'item_id' => $itemNoInvoice->id,
            'branch_id' => $branch->id,
            'month' => 11,
            'year' => 2026,
            'entry_type' => 'quantity',
            'quantity' => 4,
            'unit_price' => 25.50,
        ])->assertSessionHas('success');

        $novSum = inventories::sumMonetaryValuesByItem(2026, 11, $branch->id);
        $this->assertEquals(102.00, (float) ($novSum[$itemNoInvoice->id] ?? 0));

        // التأكد من بقاء سجلات أكتوبر 2026 ذات المبلغ المباشر كما هي تماماً دون تأثر بإدخال نوفمبر
        $octSums = inventories::sumMonetaryValuesByItem(2026, 10, $branch->id);
        $this->assertEquals($initialOctSum, round((float) $octSums->sum(), 2));
    }

    public function test_validation_rejects_missing_quantity_for_quantity_entry_mode(): void
    {
        $user = User::first() ?? User::factory()->create();
        $branch = Branch::firstOrFail();
        $item = items::firstOrFail();

        $this->actingAs($user)
            ->post(route('inventory.store'), [
                'item_id' => $item->id,
                'branch_id' => $branch->id,
                'month' => 11,
                'year' => 2026,
                'entry_type' => 'quantity',
                'quantity' => null,
            ])
            ->assertSessionHasErrors(['quantity']);
    }

    public function test_inventory_report_adapts_layout_for_single_vs_multiple_selected_branches(): void
    {
        $user = User::first() ?? User::factory()->create();
        $branch1 = Branch::firstOrFail();
        $branch2 = Branch::create(['branch' => 'فرع اختبار ثاني']);
        $dept = Department::where('id', '!=', 10)->firstOrFail();

        $item = items::create([
            'item' => 'صنف اختبار تعدد الفروع',
            'department_id' => $dept->id,
        ]);

        inventories::create([
            'item_id' => $item->id,
            'branch_id' => $branch1->id,
            'month' => 11,
            'year' => 2026,
            'entry_type' => 'amount',
            'last_inventory' => 413.25,
        ]);

        inventories::create([
            'item_id' => $item->id,
            'branch_id' => $branch2->id,
            'month' => 11,
            'year' => 2026,
            'entry_type' => 'amount',
            'last_inventory' => 613.50,
        ]);

        // 1) اختيار فرع واحد فقط -> عرض مختصر بدون تكرار أعمدة الفرع/الإجمالي
        $singleResponse = $this->actingAs($user)->post(route('reports.inventory'), [
            'month' => 11,
            'year' => 2026,
            'branch_ids' => [$branch1->id],
        ]);

        $singleResponse->assertOk();
        $singleResponse->assertSee('الفرع: '.$branch1->branch);
        $singleResponse->assertDontSee('class="sub-header"', false);
        $singleResponse->assertSee('class="dept-merged-cell"', false);
        $singleResponse->assertSee('dept-theme-0', false);
        $singleResponse->assertSee('413.25');
        $singleResponse->assertDontSee('1,026.75');

        // 2) اختيار فرعين -> عرض مقارن متعدد الفروع مع عمود الإجمالي لكل مجموعة
        $multiResponse = $this->actingAs($user)->post(route('reports.inventory'), [
            'month' => 11,
            'year' => 2026,
            'branch_ids' => [$branch1->id, $branch2->id],
        ]);

        $multiResponse->assertOk();
        $multiResponse->assertSee('الفروع المحددة (2)');
        $multiResponse->assertSee('class="sub-header"', false);
        $multiResponse->assertSee($branch2->branch);
        $multiResponse->assertSee('1,026.75');
    }

    public function test_init_page_renders_inventory_sheet_with_merged_department_column(): void
    {
        $user = User::first() ?? User::factory()->create();

        $deptLate = Department::create(['name' => 'قسم اختبار أخير', 'sort_order' => 950]);
        $deptEarly = Department::create(['name' => 'قسم اختبار أول', 'sort_order' => 1]);

        $itemLate = items::create([
            'item' => 'صنف اختبار متأخر',
            'department_id' => $deptLate->id,
        ]);
        $itemEarly = items::create([
            'item' => 'صنف اختبار مبكر',
            'department_id' => $deptEarly->id,
        ]);

        $response = $this->actingAs($user)->get(route('init.index'));

        $response->assertOk();
        $response->assertSee('<th style="width: 82px;">القسم</th>', false);
        $response->assertSee('inv-sheet-dept-cell', false);
        $response->assertSee('rowspan="${groupRowSpan}"', false);
        $response->assertSee('data-dept-sort="1"', false);
        $response->assertSee('data-dept-sort="950"', false);
        $response->assertSeeInOrder([$itemEarly->item, $itemLate->item]);
    }

    public function test_income_statement_summary_displays_detailed_administrative_expenses(): void
    {
        $user = User::first() ?? User::factory()->create();
        $branch = Branch::firstOrFail();
        $account = accounts::firstOrFail();

        $gaDept = Department::find(10) ?? Department::create([
            'name' => 'المصروفات العمومية والإدارية',
            'sort_order' => 10,
        ]);

        $gaItem = items::create([
            'item' => 'مصروف إداري اختباري مفصل',
            'department_id' => $gaDept->id,
        ]);

        details::create([
            'item_id' => $gaItem->id,
            'branch_id' => $branch->id,
            'account_id' => $account->id,
            'detail' => 'فاتورة مصروف إداري',
            'quantity' => 1,
            'price' => 1250.00,
            'tax' => 'False',
            'total' => 1250.00,
            'payment_method' => 'cash',
            'date' => '2026-11-15',
        ]);

        $response = $this->actingAs($user)->post(route('reports.income_statement_summary'), [
            'date_from' => '2026-11-01',
            'date_to' => '2026-11-30',
        ]);

        $response->assertOk();
        $response->assertSee('بند المصروف العمومي والإداري');
        $response->assertSee('مصروف إداري اختباري مفصل');
        $response->assertSee('1,250.00');
    }

    public function test_daily_details_cashier_account_does_not_affect_any_account_balance(): void
    {
        $user = User::first() ?? User::factory()->create();
        $branch = Branch::firstOrFail();
        $item = items::firstOrFail();
        $boxAccount = accounts::firstOrFail();

        $initialCredit = round((float) $boxAccount->credit, 2);
        $initialBalance = round((float) $boxAccount->balance, 2);

        // 1) إضافة تسجيل يومي نقدي على "حساب كاشير" (account = 0) بدون التأثير على أي حساب
        $this->actingAs($user)->post(route('details.store'), [
            'invoice_number' => 'INV-CASHIER-01',
            'date' => '2026-11-28',
            'branch' => $branch->id,
            'payment_method' => 'cash',
            'account' => details::CASHIER_ACCOUNT_ID,
            'tax' => 'False',
            'items' => [
                [
                    'item' => $item->id,
                    'detail' => 'مصروف يومي من الكاشير',
                    'quantity' => 2,
                    'totalPrice' => 150.00,
                ],
            ],
        ])->assertSessionHas('success');

        $detail = details::where('invoice_number', 'INV-CASHIER-01')->firstOrFail();
        $this->assertSame(0, (int) $detail->account_id);
        $this->assertSame('cash', $detail->payment_method);

        $boxAccount->refresh();
        $this->assertEquals($initialCredit, round((float) $boxAccount->credit, 2));
        $this->assertEquals($initialBalance, round((float) $boxAccount->balance, 2));

        // 2) التحقق من ظهور "حساب كاشير" في صفحة التسجيل اليومي وتقرير التسجيل اليومي
        $indexResponse = $this->actingAs($user)->get(route('details.index', [
            'date_from' => '2026-11-28',
            'date_to' => '2026-11-28',
        ]));
        $indexResponse->assertOk()->assertSee('حساب كاشير');

        // 3) تعديل السجل من "حساب كاشير" إلى حساب الصندوق الفعلي -> يخصم من الصندوق
        $this->actingAs($user)->post(route('details.update'), [
            'id' => $detail->id,
            'detail' => 'مصروف يومي محول للصندوق',
            'invoice_number' => 'INV-CASHIER-01',
            'totalPrice' => 150.00,
            'tax' => 'False',
            'payment_method' => 'cash',
            'branch' => $branch->id,
            'account' => $boxAccount->id,
            'date' => '2026-11-28',
            'item' => $item->id,
            'quantity' => 2,
        ])->assertSessionHas('success');

        $boxAccount->refresh();
        $this->assertEquals(round($initialCredit + 150.00, 2), round((float) $boxAccount->credit, 2));
        $this->assertEquals(round($initialBalance - 150.00, 2), round((float) $boxAccount->balance, 2));

        // 4) إعادة تعديل السجل إلى "حساب كاشير" (0) -> يرجع المبلغ لحساب الصندوق
        $this->actingAs($user)->post(route('details.update'), [
            'id' => $detail->id,
            'detail' => 'مصروف يومي من الكاشير',
            'invoice_number' => 'INV-CASHIER-01',
            'totalPrice' => 150.00,
            'tax' => 'False',
            'payment_method' => 'cash',
            'branch' => $branch->id,
            'account' => details::CASHIER_ACCOUNT_ID,
            'date' => '2026-11-28',
            'item' => $item->id,
            'quantity' => 2,
        ])->assertSessionHas('success');

        $boxAccount->refresh();
        $this->assertEquals($initialCredit, round((float) $boxAccount->credit, 2));
        $this->assertEquals($initialBalance, round((float) $boxAccount->balance, 2));

        // 5) حذف السجل وهو على "حساب كاشير" لا يؤثر على أي حساب
        $this->actingAs($user)->get(route('details.destroy', $detail->id))
            ->assertSessionHas('success');

        $boxAccount->refresh();
        $this->assertEquals($initialCredit, round((float) $boxAccount->credit, 2));
        $this->assertEquals($initialBalance, round((float) $boxAccount->balance, 2));
    }

    public function test_negative_stock_sale_entry_deposits_into_box_and_reduces_quantity(): void
    {
        $user = User::first() ?? User::factory()->create();
        $branch = Branch::firstOrFail();
        $boxAccount = accounts::where('type', 'box')->first() ?? accounts::firstOrFail();
        $dept = Department::where('id', '!=', 10)->firstOrFail();

        $item = items::create([
            'item' => 'صنف اختبار بيع من المخزون',
            'department_id' => $dept->id,
        ]);

        // فاتورة شراء أصلية: 10 كيلو بسعر 300 ريال للكيلو قبل الضريبة
        details::create([
            'item_id' => $item->id,
            'branch_id' => $branch->id,
            'account_id' => $boxAccount->id,
            'detail' => 'شراء أصلي',
            'invoice_number' => 'INV-BUY-100',
            'quantity' => 10,
            'price' => 3000.00,
            'tax' => 'False',
            'total' => 3000.00,
            'payment_method' => 'cash',
            'date' => '2026-11-20',
        ]);

        $initialDebt = round((float) $boxAccount->debt, 2);
        $initialCredit = round((float) $boxAccount->credit, 2);
        $initialBalance = round((float) $boxAccount->balance, 2);

        // بيع 4 كيلو بقيمة -1200 ريال وإيداع المبلغ في الصندوق عبر التسجيل اليومي
        $this->actingAs($user)->post(route('details.store'), [
            'invoice_number' => 'SALE-TEST-01',
            'date' => '2026-11-27',
            'branch' => $branch->id,
            'payment_method' => 'cash',
            'account' => $boxAccount->id,
            'tax' => 'False',
            'items' => [
                [
                    'item' => $item->id,
                    'detail' => 'بيع من المخزون',
                    'quantity' => -4,
                    'totalPrice' => -1200.00,
                ],
            ],
        ])->assertSessionHas('success');

        $saleDetail = details::where('invoice_number', 'SALE-TEST-01')->firstOrFail();
        $this->assertEquals(-4.0, (float) $saleDetail->quantity);
        $this->assertEquals(-1200.00, (float) $saleDetail->total);

        // الصندوق زاد مدينه ورصيده بمقدار 1200 ريال ولم يتأثر دائنه
        $boxAccount->refresh();
        $this->assertEquals(round($initialDebt + 1200.00, 2), round((float) $boxAccount->debt, 2));
        $this->assertEquals($initialCredit, round((float) $boxAccount->credit, 2));
        $this->assertEquals(round($initialBalance + 1200.00, 2), round((float) $boxAccount->balance, 2));

        // سعر آخر فاتورة لتقييم المخزون بقي 300 ريال ولم يتأثر بالقيد السالب
        $latestPrices = inventories::getLatestInvoiceUnitPrices([$item->id], '2026-11-30');
        $this->assertEquals(300.00, (float) ($latestPrices[$item->id]['unit_price'] ?? 0));

        // عند حذف القيد السالب يعود رصيد ومدين الصندوق كما كان
        $this->actingAs($user)->get(route('details.destroy', $saleDetail->id))
            ->assertSessionHas('success');

        $boxAccount->refresh();
        $this->assertEquals($initialDebt, round((float) $boxAccount->debt, 2));
        $this->assertEquals($initialBalance, round((float) $boxAccount->balance, 2));
    }

    public function test_registered_item_unit_price_serves_as_automatic_fallback_when_no_invoice_exists(): void
    {
        $user = User::first() ?? User::factory()->create();
        $branch = Branch::firstOrFail();
        $dept = Department::where('id', '!=', 10)->firstOrFail();
        $unit = Unit::firstOrFail();

        $item = items::create([
            'item' => 'صنف بسعر مسجل في التهيئة',
            'department_id' => $dept->id,
            'unit_id' => $unit->id,
            'unit_price' => 42.50,
        ]);

        $this->actingAs($user)
            ->post(route('inventory.store'), [
                'item_id' => $item->id,
                'branch_id' => $branch->id,
                'month' => 11,
                'year' => 2026,
                'entry_type' => 'quantity',
                'quantity' => 3,
            ])
            ->assertSessionHas('success');

        $novSums = inventories::sumMonetaryValuesByItem(2026, 11, $branch->id);
        $this->assertEquals(127.50, (float) ($novSums[$item->id] ?? 0));

        // عند تعديل سعر الصنف المسجل في التهيئة تتحدث قيمة المخزون تلقائياً عند عدم وجود فاتورة
        $this->actingAs($user)
            ->post(route('items.update'), [
                'id' => $item->id,
                'newName' => $item->item,
                'department_id' => $dept->id,
                'unit_id' => $unit->id,
                'unit_price' => 50.00,
            ])
            ->assertSessionHas('success');

        $updatedSums = inventories::sumMonetaryValuesByItem(2026, 11, $branch->id);
        $this->assertEquals(150.00, (float) ($updatedSums[$item->id] ?? 0));
    }

    public function test_inventory_report_calculates_purchased_during_period_before_tax(): void
    {
        $user = User::first() ?? User::factory()->create();
        $branch = Branch::firstOrFail();
        $supplier = Suppliers::firstOrFail();
        $account = accounts::firstOrFail();
        $dept = Department::where('id', '!=', 10)->firstOrFail();
        $unit = Unit::firstOrFail();

        $item = items::create([
            'item' => 'صنف اختبار نزل بدون ضريبة',
            'department_id' => $dept->id,
            'unit_id' => $unit->id,
        ]);

        // شراء 10 وحدات × 73.21 ريال قبل الضريبة = 732.10 قبل الضريبة (841.92 شامل ضريبة 15%)
        details::create([
            'item_id' => $item->id,
            'branch_id' => $branch->id,
            'account_id' => $account->id,
            'supplier_id' => $supplier->id,
            'detail' => 'شراء خاضع للضريبة',
            'invoice_number' => 'INV-NET-732',
            'quantity' => 10,
            'price' => 732.10,
            'tax' => 'True',
            'total' => 841.92,
            'payment_method' => 'credit',
            'date' => '2026-11-18',
        ]);

        // مخزون آخر المدة = 4 وحدات × 73.21 = 292.84 -> المنصرف بدون ضريبة = 732.10 - 292.84 = 439.26
        $this->actingAs($user)
            ->post(route('inventory.store'), [
                'item_id' => $item->id,
                'branch_id' => $branch->id,
                'month' => 11,
                'year' => 2026,
                'entry_type' => 'quantity',
                'quantity' => 4,
            ])
            ->assertSessionHas('success');

        $reportResponse = $this->actingAs($user)->post(route('reports.inventory'), [
            'month' => 11,
            'year' => 2026,
            'branch_ids' => [$branch->id],
        ]);

        $reportResponse->assertOk();
        $reportResponse->assertSee('732.10');
        $reportResponse->assertSee('292.84');
        $reportResponse->assertSee('439.26');
        $reportResponse->assertDontSee('841.92');
    }

    public function test_reports_calculate_sales_revenue_before_tax(): void
    {
        $user = User::first() ?? User::factory()->create();
        $branch = Branch::firstOrFail();
        $casher = cashers::first() ?? cashers::create([
            'casher' => 'كاشير اختباري',
            'branch_id' => $branch->id,
        ]);

        // مبيعات شاملة الضريبة 15% = 11,500.00 ريال -> قبل الضريبة = 10,000.00 ريال
        casher_procs::create([
            'casher_id' => $casher->id,
            'date' => '2028-05-15',
            'total' => 11500.00,
            'bank' => 8000.00,
            'cash' => 3500.00,
            'out' => 0.00,
            'plus' => 0.00,
        ]);

        $detailed = $this->actingAs($user)->post(route('reports.income_statement'), [
            'date_from' => '2028-05-01',
            'date_to' => '2028-05-31',
        ]);
        $detailed->assertOk()
            ->assertSee('10,000.00')
            ->assertDontSee('11,500.00');

        $summary = $this->actingAs($user)->post(route('reports.income_statement_summary'), [
            'date_from' => '2028-05-01',
            'date_to' => '2028-05-31',
        ]);
        $summary->assertOk()
            ->assertSee('10,000.00')
            ->assertDontSee('11,500.00');

        $brief = $this->actingAs($user)->post(route('reports.income_statement_brief'), [
            'date_from' => '2028-05-01',
            'date_to' => '2028-05-31',
        ]);
        $brief->assertOk()
            ->assertSee('10,000.00')
            ->assertDontSee('11,500.00');

        $comparison = $this->actingAs($user)->post(route('reports.monthly_comparison'), [
            'month1' => 4,
            'year1' => 2028,
            'month2' => 5,
            'year2' => 2028,
        ]);
        $comparison->assertOk()
            ->assertSee('إجمالي المبيعات (ق.ض)')
            ->assertSee('10,000.00');

        $casherReport = $this->actingAs($user)->post(route('reports.casher'), [
            'casher' => $casher->id,
            'month' => 5,
            'year' => 2028,
        ]);
        $casherReport->assertOk()
            ->assertSee('المبيعات (ق.ض)')
            ->assertSee('10,000.00');
    }
}
