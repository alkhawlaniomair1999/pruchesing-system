<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\InvoiceOcrAlias;
use App\Models\items;
use App\Models\Suppliers;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class InvoiceOcrTest extends TestCase
{
    use DatabaseTransactions;

    public function test_ocr_extracts_invoice_header_and_learned_item_aliases(): void
    {
        $user = User::first() ?? User::factory()->create();
        $item1 = items::firstOrFail();
        $supplier = Suppliers::whereNotNull('tax_number')->where('tax_number', '!=', '')->first()
            ?? Suppliers::firstOrFail();

        // تدريب النظام على مسمى مختلف في الفاتورة لنفس الصنف
        $this->actingAs($user)->postJson(route('details.ocr.learn'), [
            'mappings' => [
                [
                    'alias_type' => 'item',
                    'invoice_text' => 'بطاطس كريسبي مستورد كرتون خاص',
                    'target_id' => $item1->id,
                    'supplier_id' => $supplier->id,
                ],
            ],
        ])->assertOk()->assertJsonPath('success', true);

        $sampleInvoiceText = implode("\n", [
            'فاتورة ضريبية رقم: INV-88412',
            'التاريخ: 2026-11-22',
            'الرقم الضريبي: '.($supplier->tax_number ?: '300049391700003'),
            'طريقة الدفع: آجل',
            'بطاطس كريسبي مستورد كرتون خاص   5   65.55   327.75',
        ]);

        $response = $this->actingAs($user)->postJson(route('details.ocr.extract'), [
            'raw_text' => $sampleInvoiceText,
        ]);

        $this->assertTrue($response->json('success'), (string) $response->json('message'));
        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.invoice_number', 'INV-88412')
            ->assertJsonPath('data.date', '2026-11-22')
            ->assertJsonPath('data.payment_method', 'credit')
            ->assertJsonPath('data.has_tax', true);

        $extractedItems = $response->json('data.items');
        $this->assertNotEmpty($extractedItems);
        $this->assertEquals($item1->id, $extractedItems[0]['matched_item_id']);
        $this->assertEquals('learned_exact', $extractedItems[0]['match_source']);
        $this->assertEquals(100.0, (float) $extractedItems[0]['confidence']);
        $this->assertEquals(5.0, (float) $extractedItems[0]['quantity']);
        $this->assertEquals(327.75, (float) $extractedItems[0]['total_price']);
    }

    public function test_saving_daily_details_automatically_learns_ocr_raw_item_name(): void
    {
        $user = User::first() ?? User::factory()->create();
        $item = items::firstOrFail();
        $branch = Branch::firstOrFail();
        $supplier = Suppliers::firstOrFail();

        $customInvoiceItemName = 'مسمى فاتورة جديد للتعلم التلقائي 991';

        $this->actingAs($user)->post(route('details.store'), [
            'invoice_number' => 'INV-LEARN-101',
            'date' => '2026-11-22',
            'branch' => $branch->id,
            'payment_method' => 'credit',
            'supplier' => $supplier->id,
            'tax' => 'True',
            'tax_supplier_id' => $supplier->id,
            'items' => [
                [
                    'item' => $item->id,
                    'ocr_raw_name' => $customInvoiceItemName,
                    'detail' => $customInvoiceItemName,
                    'quantity' => 4,
                    'totalPrice' => 120.00,
                ],
            ],
        ])->assertSessionHas('success');

        $learned = InvoiceOcrAlias::where('alias_type', 'item')
            ->where('normalized_text', InvoiceOcrAlias::normalizeText($customInvoiceItemName))
            ->first();

        $this->assertNotNull($learned);
        $this->assertEquals($item->id, $learned->target_id);
    }

    public function test_can_list_and_delete_learned_aliases(): void
    {
        $user = User::first() ?? User::factory()->create();
        $item = items::firstOrFail();

        $alias = InvoiceOcrAlias::learnMapping('item', 'صنف تجريبي للحذف من القاموس', $item->id);
        $this->assertNotNull($alias);

        $this->actingAs($user)
            ->getJson(route('details.ocr.aliases'))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->actingAs($user)
            ->deleteJson(route('details.ocr.aliases.destroy', $alias->id))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertNull(InvoiceOcrAlias::find($alias->id));
    }

    public function test_ocr_handles_blurry_dotless_arabic_and_split_skewed_lines(): void
    {
        $user = User::first() ?? User::factory()->create();
        $item = items::firstOrFail();

        // تدريب النظام على اسم صنف مثل "دجاج مبرد 1100 جرام"
        InvoiceOcrAlias::learnMapping('item', 'دجاج مبرد 1100 جرام', $item->id);

        // محاكاة قراءة صورة رديئة ومائلة ضاعت فيها النقاط وانفصل فيها السطر عن الأرقام
        $noisySkewedText = implode("\n", [
            'فاتورة ضريبية رقم: 5510',
            'دحاح مبرد 1100 حرام',
            '10   15.00   150.00',
        ]);

        $response = $this->actingAs($user)->postJson(route('details.ocr.extract'), [
            'raw_text' => $noisySkewedText,
        ]);

        $response->assertOk()->assertJsonPath('success', true);
        $extracted = $response->json('data.items');

        $this->assertNotEmpty($extracted);
        $this->assertEquals($item->id, $extracted[0]['matched_item_id']);
        $this->assertEquals(10.0, (float) $extracted[0]['quantity']);
        $this->assertEquals(150.00, (float) $extracted[0]['total_price']);
        $this->assertNotEmpty($extracted[0]['suggestions']);
    }

    public function test_ocr_filters_out_gibberish_and_address_lines_with_numbers(): void
    {
        $user = User::first() ?? User::factory()->create();
        $item = items::firstOrFail();

        InvoiceOcrAlias::learnMapping('item', 'دبس رمان ممتاز', $item->id);

        $invoiceWithNoiseAndGibberish = implode("\n", [
            'فاتورة ضريبية رقم: 9912',
            'الفرع الرئيسي خميس مشيط ص ب 4412',
            'رقم الهاتف: 0501234567',
            'متقي ة ص - يدج، د.. 45',
            'لا.:ع ٠د » بيب . : 12',
            'دبس رمان ممتاز   10   80.50   805.00',
        ]);

        $response = $this->actingAs($user)->postJson(route('details.ocr.extract'), [
            'raw_text' => $invoiceWithNoiseAndGibberish,
        ]);

        $response->assertOk()->assertJsonPath('success', true);
        $extracted = $response->json('data.items');

        // يجب أن يتم استبعاد جميع أسطر التشويش والعنوان والهاتف والإبقاء فقط على الصنف الحقيقي
        $this->assertCount(1, $extracted);
        $this->assertEquals($item->id, $extracted[0]['matched_item_id']);
        $this->assertEquals(10.0, (float) $extracted[0]['quantity']);
        $this->assertEquals(805.00, (float) $extracted[0]['total_price']);
    }

    public function test_ocr_extracts_arabic_from_real_uploaded_image_file(): void
    {
        $user = User::first() ?? User::factory()->create();
        $tempCopyPath = storage_path('app/test_upload_invoice_'.uniqid().'.png');
        $pythonExe = storage_path('app/python311/tools/python.exe');

        $pyCode = sprintf(
            "import cv2, numpy as np; img = np.full((280, 850, 3), 255, dtype=np.uint8); cv2.rectangle(img, (20, 90), (820, 210), (0, 0, 0), 2); cv2.putText(img, '2026-11-22', (60, 55), cv2.FONT_HERSHEY_SIMPLEX, 1.1, (0, 0, 0), 2); cv2.putText(img, '467.62   69.00   37105.65', (60, 160), cv2.FONT_HERSHEY_SIMPLEX, 1.1, (0, 0, 0), 2); cv2.imwrite(r'%s', img)",
            $tempCopyPath
        );
        shell_exec(escapeshellarg($pythonExe).' -c '.escapeshellarg($pyCode));

        $this->assertFileExists($tempCopyPath);

        $uploadedFile = new UploadedFile(
            $tempCopyPath,
            'invoice_test.png',
            'image/png',
            null,
            true
        );

        $response = $this->actingAs($user)->post(route('details.ocr.extract'), [
            'invoice_image' => $uploadedFile,
        ], [
            'Accept' => 'application/json',
        ]);

        if (file_exists($tempCopyPath)) {
            @unlink($tempCopyPath);
        }

        $response->assertOk()->assertJsonPath('success', true);
        $rawText = (string) $response->json('data.raw_text');
        $this->assertNotEmpty($rawText);
        $this->assertEquals('2026-11-22', $response->json('data.date'));
    }

    public function test_ocr_parses_real_madar_meera_noisy_invoice_accurately(): void
    {
        $user = User::first() ?? User::factory()->create();

        // النص الفعلي الكامل مع أسطر تشويش الطاولة والترويسة والتذييل من ملف out_401ee591fa6444be8b1a199ac3323f5b_1.txt
        $noisyMadarInvoiceText = implode("\n", [
            'ا بال 7 زر ب . 1 : : 1 اال *ا اهيا 1 11 : 70',
            'الور ا ا كن ا 10 0 كر كم ويب اران رونا قا ور ار ا ار ا ا ال ل347ل',
            'لا 2 5 ا ان شاد اي لال ار ا 07 30 اليا + و 7 لضي ال',
            'الل 8 ما5 7 ال الأو رار ررد تا ا اجا ا توي 2 ل 0 ب1 ب1 1الاأن',
            'شركة مدار ميرة للنقل والتخزين - الادارة العامة',
            'الرقم الضريبي / 310017709700003',
            'تسلميل الفقورة / لاس +016 0ر1 ص0 وه ينه النتخ 0100 اس',
            'طريقة الدفع : اجل',
            'راصيد العمبل 8304.1 لمتذوابا حمدحمدي',
            'قود ١ ليم المذى حذدة | حمية حر الوهدة اقم المبلغ الخاضع مسبة . [مبلغ الضشريبة بادريال | المجموع شامل ضريبةللفيمه',
            '1 للضر بيه الشريبة |المضافة',
            '11 1 4 اأريش لامب راك - استرفي ببلر | :476 | 67.00 0ه | 00م و15 إ 105 أ 1”7"7")8651',
            'ن 4 صبعة و ثلانون ألف و منة و خمسة _ريثل سمودن و خمسة و ستّون 65',
            '2 لإجعالي خيز ذال دريية تتيية المماطة / 1ك سنتقستل 17 42د 1 :ا',
            'ب ر ا 1 اجماني الخاضع للضرببة. نهر شامل ضريبة انقيئة لمضالة / حلا يرشلبحط سمخ ماطدع] أ« )1 6قا',
            'هب جاه ) ير ا 114002 وي مسي و1 ما »ص11',
            'ق : 22873 49 مهاد | لاجمالي اللهاشي شال صسرببة القية النضاطة يوا تيتفت 174 تنا له و1 67',
            '0 خميس نشيطا - طريق الملك فهد - بعد نكتية جزير - عراب 37197 تنيقون 71710141',
        ]);

        $response = $this->actingAs($user)->postJson(route('details.ocr.extract'), [
            'raw_text' => $noisyMadarInvoiceText,
        ]);

        $response->assertOk()->assertJsonPath('success', true);
        $items = $response->json('data.items');

        // يجب أن يستخرج صنفاً واحداً فقط (ريش لامب راك) ويستبعد جميع أسطر التشويش الـ 19 الأخرى
        $this->assertCount(1, $items);
        $this->assertEquals(5, $items[0]['matched_item_id']); // ID 5 = ريش لامب راك
        $this->assertEquals('ريش لامب راك', $items[0]['matched_item_name']);
        $this->assertEquals('اأريش لامب راك - استرفي ببلر', $items[0]['raw_name']);
        $this->assertGreaterThanOrEqual(70.0, (float) $items[0]['confidence']);
        $this->assertEquals(37105.65, (float) $items[0]['total_price']);
    }

    public function test_ocr_extracts_exact_fields_from_rapidocr_ppocrv5_madar_invoice(): void
    {
        $user = User::first() ?? User::factory()->create();

        // المخرجات الفعلية الحرفية من محرك RapidOCR PP-OCRv5 على صورة فاتورة شركة مدار ميرة
        $rapidOcrText = implode("\n", [
            '١٤٤٦ شركة مديرة MADAR MERA co.',
            'للنقل والتخزين For Transportation & Storage',
            'س٠ت ٥٨٥٠٢٣٤٦٦٤ MERA C.R.:8580234664',
            'فاتورة ضريبية I',
            'ري ال 0011/2026 Tax Invoice',
            'تسلمس للقتورة 269110099N7 طريقة الع',
            '1! تريخ لفورة 03/1172026 992436 Credlik J',
            'المورد شركة مذدار هيرة للل والتخزين الادارة العامة Cالميل 100962 موسسه يز فريف',
            'الرقم االضريبعله لمحرةاممك العرية لسودية ررقم ا الضريالدوئةبالمعلكة العريية السعونية',
            'رصيد العميل 83694.16 المندوب أحمد حمدي',
            'الكود أم العسلف الوحدة الخمية سعر الوحدة الخمم المبلع الخاضبع لمبة مبلغ الضرية بارياللمجموع شامل ضرية الفيمة',
            'للضرية الضرية المضافة',
            'ريش لامب رك أسترافي كيلو 467.62 69.00 0.00 69.00 15% 10.35 37,105.65',
            'سيمةو ان فو و سودي وة وستون ٨ 37,106',
            'الج ان ^32,266',
            ':Dsc out/تخمم ^ 0.00',
            'لس ا Otker: Chrges/الاعهاء ^0',
            'Tax Cove Beiore Tax Tat Amoumi Ine Tax مجموع ضرية القية المضافة Total Vat/ A 4.840',
            '32,266.78 4.539.57 37.165.6 الإجصالالهي شلل شرية القية المطضاطة شس لع ^ 37,106',
            '٧٠٦٦ العميل المحسب مندوب المبيعات المخازن مدبر الحسبت مدير المبيعات',
        ]);

        $response = $this->actingAs($user)->postJson(route('details.ocr.extract'), [
            'raw_text' => $rapidOcrText,
        ]);

        $response->assertOk()->assertJsonPath('success', true);
        $data = $response->json('data');

        $this->assertEquals('269110099N7', $data['invoice_number']);
        $this->assertEquals('2026-11-03', $data['date']);
        $this->assertEquals('credit', $data['payment_method']);
        $this->assertTrue((bool) $data['has_tax']);

        $items = $data['items'];
        $this->assertCount(1, $items);
        $this->assertEquals(5, $items[0]['matched_item_id']); // ريش لامب راك
        $this->assertEquals('ريش لامب راك', $items[0]['matched_item_name']);
        $this->assertEquals(467.62, (float) $items[0]['quantity']);
        $this->assertEquals(69.00, (float) $items[0]['unit_price']);
        $this->assertEquals(37105.65, (float) $items[0]['total_price']);
    }

    public function test_ocr_extracts_exact_fields_from_almarai_thermal_invoice(): void
    {
        $user = User::first() ?? User::factory()->create();

        // المخرجات الفعلية الحرفية من محرك RapidOCR PP-OCRv5 على صورة فاتورة المراعي الحرارية
        $almaraiOcrText = implode("\n", [
            '0100000 2026-11-03 07:17:33 TAX INVDICEN 910979602913',
            'فاتورة الفريبة CUSTOMER NAME:YAZ TUTKI RESTAURANT',
            'ام العميل ياذ تركي اميل CASH / نقد 1169547 CUSTOMER',
            'CUSTOMER VAT NUMBER 310591943400003',
            'العودة الى رقم الباشع PRICE INV AMT ITEM SALES SL NO GOODS DESCRIPTION',
            'VAT TOTAL (INCL INCL INCL QTY PRICE',
            'VAT & ET) AMT EXCISE EXCISE',
            'TAX TAX معر كمية وضف البضائع رقم',
            'لاجمالي قيمة اجمالي سعر التعلعلي',
            'شاق له الضريبة مفياف له النطعة القطعة المبيعات',
            'المضافة الخريبية مضاة له',
            'الاتقائية الانتقائية في الالتقائية',
            '٥بيعات SAR SALES:',
            'دجاجة كاملة طازجة ١ 0 1 67950 FR WC BP - 110OG FS',
            '774.53 13.47 673.50 101.03 5/0 13.47 QTY/CASE:10',
            '-FOLD HERE FOLD HERE',
            'الفريبة الفريبة الاتقائية للقطعة Excine Tax per Piece:0.00',
            'جدمات تموين دجاج ك 0 2 67970 FR WC BP - 1300G FS',
            '206.31 14.95 179.40 26.91 2/0 14.95 QTY/CASE:6',
            'القريبة ٪٨٣٥ الفررية الانتقائية للقطعة Excise Tax per Piece:0.00',
            '980.84 SAR 852.90 127.94 62 NET SALES',
            'عافي المبيعات',
            'TOTAL VAT SALES المبلغ المستحق AMOUNT RECEIVABLE',
            '980.84 ماليالمبات GROSS SALES:',
            '-0.00 (SAR) -0.00 -0.00 TOTAL AMUUNT AS PER CREDIT NOTE',
            '980.84 (SAR) 852.90 127.94 LNVOICE GRdSS TUTAL (AMGUNT INcLUdES VAT)',
            '980.84 (Rالإجمالي TOTAL AMOURIT DUE',
            '1 SEPERATE CREDIT NOTE WILL BE ISSUED FOR SALES RETURN',
        ]);

        $response = $this->actingAs($user)->postJson(route('details.ocr.extract'), [
            'raw_text' => $almaraiOcrText,
        ]);

        $response->assertOk()->assertJsonPath('success', true);
        $data = $response->json('data');

        $this->assertEquals('910979602913', $data['invoice_number']);
        $this->assertEquals('2026-11-03', $data['date']);
        $this->assertEquals('cash', $data['payment_method']);
        $this->assertEquals(4, $data['supplier_id']); // المراعي دجاج
        $this->assertTrue((bool) $data['has_tax']);

        $items = $data['items'];
        $this->assertCount(2, $items);

        // الصنف الأول: دجاج 1100ج (5 كراتين × 10 = 50 حبة × 13.47 + 15% = 774.53)
        $this->assertEquals(10, $items[0]['matched_item_id']);
        $this->assertEquals('دجاج 1100ج', $items[0]['matched_item_name']);
        $this->assertEquals(50.0, (float) $items[0]['quantity']);
        $this->assertEquals(13.47, (float) $items[0]['unit_price']);
        $this->assertEquals(774.53, (float) $items[0]['total_price']);

        // الصنف الثاني: دجاج 1300-1400ج (2 كرتون × 6 = 12 حبة × 14.95 + 15% = 206.31)
        $this->assertEquals(9, $items[1]['matched_item_id']);
        $this->assertEquals('دجاج 1300-1400ج', $items[1]['matched_item_name']);
        $this->assertEquals(12.0, (float) $items[1]['quantity']);
        $this->assertEquals(14.95, (float) $items[1]['unit_price']);
        $this->assertEquals(206.31, (float) $items[1]['total_price']);
    }

    public function test_ocr_parses_madar_mera_multi_item_invoice_and_converts_units_to_system_units(): void
    {
        $user = User::first() ?? User::factory()->create();

        $madarDecOcrText = implode("\n", [
            'شركة MADAR MERA Co.',
            'للنقل والتخزين M For Transportation & Storage',
            'س٥٠ ٥٨٥٠٢٢٤٦٦٤ MERA C.R.:8580234664',
            'فاتورة ضريبية',
            '01/12/2026 Tax Invoice',
            'كقل الحوة اا مك 26013010054 مرية ا',
            'Sle D كرخ فرة Credi Sol',
            'لمورة سابك شركة مار مة ون اا ة 0Ca مونسة بز اريف',
            'رصيد العميل 88999.69 المندوب احمد حمدي',
            'العرد اسم الصدفي الوظة لقمية بر الودة الاسم الميلع الدانع ة ا اية',
            'ن ل يجر للذرية الضري الحالة',
            'ر 8.09 110.00 6.00 110.00 15% 16.30 1,012.00',
            'ططن٠ اريست فارج ١٥ كير كوتون 15.00 43.00 0.00 43.00 15 % 645 741.75',
            'يت شس كوتون 10.00 82.00 0.00 82.00 15% 12.30 943.00',
            'ت ة و كرتون 10.00 10.00 0.00 103.00 15% 1620 1,242.00',
            'حمر موروض لو حيه رولمى موتون 5.40 250.00 0.00 256.06 15% 37.56 1,437.50',
            '11700027 كرتورن 5.M9 40.00 0.60 46.00 15% 6.06 230.00',
            '11700030 جبن من صار سر كرتون 6.00 140.00 0.00 140.00 15% 21.06 966.00',
            '11700029 كرتون 5.00 60.00 0.00 60.00 15% 9.00 345.00',
            '11200017 كرنون 3.00 40.00 0.00 40.00 15% 6.00 138.06 a',
            'ترة طرة ليان كرتون 2.09 90.00 0.00 90.00 15% 13.50 207.00',
            'مكل مشل مطل مواتي مخلال 6.00 36.00 0.00 36.00 15% 5.40 248.40',
            '12300375 . 20 290.06 0.00 220.00 15% 43.50 667.09',
            'عفب ارا مما 200 43.00 6.00 43.00 13% 6.45 98.99',
            'u12200016 كون 2.00 130.00 0.00 130.00 15% 19.50 299.00',
            'سيوبة عسار كزوه 5.00 26.06 0.00 26.00 15% 3.96 149.50',
            'ق مرق جاج كر كرون 2.09 200.00 0.00 200.00 15% 30.00 460.00',
            'حمصن مكان رقم روانسى شول 5.06 100.00 0.00 100.00 15% 15.00 575.00',
            'بيضن عن لارج مرزتون 1.99 130.90 2.00 130.00 15% 19.50 149.50',
            'شة كاف وسةرة سوي وخسةوسن ^9,919',
            'ااصممد اا ^8,6)7',
        ]);

        $response = $this->actingAs($user)->postJson(route('details.ocr.extract'), [
            'raw_text' => $madarDecOcrText,
        ]);

        $response->assertOk()->assertJsonPath('success', true);
        $data = $response->json('data');

        $this->assertEquals('10054', $data['invoice_number']);
        $this->assertEquals('2026-12-01', $data['date']);
        $this->assertEquals('credit', $data['payment_method']);
        $this->assertEquals(75, $data['supplier_id']);
        $this->assertTrue((bool) $data['has_tax']);

        $items = $data['items'];
        $this->assertCount(18, $items);

        $grandTotal = round(array_sum(array_map(fn ($r) => (float) $r['total_price'], $items)), 2);
        $this->assertEquals(9909.55, $grandTotal);

        // التحقق من مطابقة الأصناف وتحويل الكميات لوحدات النظام
        $expectedRows = [
            [29, 8.0, 1012.00],    // زيت زيتون 10 لتر (تنك)
            [64, 15.0, 741.75],    // بطاطس 10*10 (كيس = كرتون 1:1)
            [27, 10.0, 943.00],    // زيت دوار الشمس (كرتون)
            [30, 10.0, 1242.00],   // زيت ذرة عافية (كرتون)
            [87, 50.0, 1437.50],   // فلفل احمر مجروش: 5 كرتون × 10 ك = 50 كيلو
            [45, 5.0, 230.00],     // خل ابيض (كرتون)
            [40, 6.0, 966.00],     // دبس رمان (كرتون)
            [44, 5.0, 345.00],     // عصير ليمون (كرتون)
            [35, 3.0, 138.00],     // شعرية بدور (شدة)
            [56, 12.0, 207.00],    // ذرة حلو معلب: 2 كرتون × 6 = 12 علبة
            [61, 6.0, 248.40],     // مخلل مشكل (جالون)
            [96, 20.0, 667.00],    // عين جمل: 2 كيس × 10 = 20 كيلو
            [47, 2.0, 98.90],      // كاتشب شفرات (كرتون)
            [51, 100.0, 299.00],   // سكر 50 ك: 2 كيس × 50 = 100 كيلو
            [60, 5.0, 149.50],     // سمبوسة عسكر (كرتون)
            [95, 12.0, 460.00],    // مرقة دجاج كنور: 2 كرتون × 6 = 12 كيلو
            [31, 75.0, 575.00],    // حمص رقم 12: 5 شوال × 15 = 75 كيلو
            [26, 12.0, 149.50],    // بيض: 1 كرتون × 12 = 12 طبق
        ];

        foreach ($expectedRows as $idx => [$expItemId, $expQty, $expTotal]) {
            $this->assertEquals($expItemId, $items[$idx]['matched_item_id'], "Row {$idx} item mismatch");
            $this->assertEquals($expQty, (float) $items[$idx]['quantity'], "Row {$idx} converted qty mismatch");
            $this->assertEquals($expTotal, (float) $items[$idx]['total_price'], "Row {$idx} total mismatch");
        }
    }
}
