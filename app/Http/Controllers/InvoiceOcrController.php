<?php

namespace App\Http\Controllers;

use App\Models\details;
use App\Models\InvoiceOcrAlias;
use App\Models\items;
use App\Models\Suppliers;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Throwable;

class InvoiceOcrController extends Controller
{
    /**
     * استخراج بيانات الفاتورة وأصنافها تلقائياً من صورة (أو نص مقروء) بدون إنترنت أو API خارجي.
     */
    public function extract(Request $request): JsonResponse
    {
        @set_time_limit(180);

        $request->validate([
            'invoice_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,bmp,webp', 'max:12288'],
            'raw_text' => ['nullable', 'string'],
        ], [
            'invoice_image.mimes' => 'يرجى رفع صورة بصيغة PNG أو JPG أو WEBP أو BMP.',
            'invoice_image.max' => 'حجم الصورة يجب ألا يتجاوز 12 ميجابايت.',
        ]);

        if (! $request->hasFile('invoice_image') && ! $request->filled('raw_text')) {
            return response()->json([
                'success' => false,
                'message' => 'يرجى اختيار صورة الفاتورة أو إدخال نص الفاتورة للتحليل.',
            ], 422);
        }

        try {
            $ocrPayload = null;

            if ($request->hasFile('invoice_image')) {
                $file = $request->file('invoice_image');
                $tempDir = storage_path('app/temp_ocr');
                if (! File::exists($tempDir)) {
                    File::makeDirectory($tempDir, 0755, true);
                }

                $tempFilename = 'ocr_'.uniqid().'.'.($file->getClientOriginalExtension() ?: 'png');
                $tempFullPath = $tempDir.DIRECTORY_SEPARATOR.$tempFilename;
                $file->move($tempDir, $tempFilename);

                try {
                    $ocrPayload = $this->runLocalWindowsOcr($tempFullPath);
                } finally {
                    if (File::exists($tempFullPath)) {
                        @File::delete($tempFullPath);
                    }
                }
            } else {
                $rawText = (string) $request->input('raw_text');
                $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $rawText))));
                $visualRows = [];
                foreach ($lines as $idx => $line) {
                    $visualRows[] = [
                        'y' => $idx * 25,
                        'text_rtl' => $line,
                        'text_ltr' => $line,
                        'words' => [],
                    ];
                }
                $singlePass = [
                    'full_text' => $rawText,
                    'lines' => $lines,
                    'visual_rows' => $visualRows,
                ];
                $ocrPayload = [
                    'success' => true,
                    'ar' => $singlePass,
                    'en' => $singlePass,
                    'ar_passes' => [$singlePass],
                    'en_passes' => [$singlePass],
                ];
            }

            if (! $ocrPayload || empty($ocrPayload['success'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'تعذر قراءة النص من الصورة: '.($ocrPayload['error'] ?? 'خطأ غير معروف'),
                ], 422);
            }

            $parsed = $this->parseInvoiceFromOcrData($ocrPayload);

            return response()->json([
                'success' => true,
                'data' => $parsed,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء تحليل صورة الفاتورة: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * حفظ التعلم الجديد لمسميات الأصناف والموردين التي اعتمدها أو صححها المستخدم.
     */
    public function learn(Request $request): JsonResponse
    {
        $request->validate([
            'mappings' => ['required', 'array', 'min:1'],
            'mappings.*.alias_type' => ['nullable', 'in:item,supplier'],
            'mappings.*.invoice_text' => ['required', 'string', 'max:250'],
            'mappings.*.target_id' => ['required', 'integer', 'min:1'],
            'mappings.*.supplier_id' => ['nullable', 'integer'],
        ]);

        $savedCount = 0;
        foreach ($request->input('mappings', []) as $map) {
            $type = $map['alias_type'] ?? 'item';
            $text = trim((string) ($map['invoice_text'] ?? ''));
            $targetId = (int) ($map['target_id'] ?? 0);
            $supplierId = ! empty($map['supplier_id']) ? (int) $map['supplier_id'] : null;

            if ($text !== '' && $targetId > 0) {
                $record = InvoiceOcrAlias::learnMapping($type, $text, $targetId, $supplierId);
                if ($record) {
                    $savedCount++;
                }
            }
        }

        return response()->json([
            'success' => true,
            'saved_count' => $savedCount,
            'message' => 'تم حفظ وتحديث قاموس التعلم الذكي بنجاح ('.$savedCount.' مسمى).',
        ]);
    }

    /**
     * جلب قائمة المسميات المتعلمة في قاموس التعلم الذكي.
     */
    public function aliasesIndex(): JsonResponse
    {
        $aliases = InvoiceOcrAlias::with(['item.unit', 'supplier', 'linkedSupplier'])
            ->orderByDesc('usage_count')
            ->orderByDesc('updated_at')
            ->limit(300)
            ->get()
            ->map(function (InvoiceOcrAlias $alias) {
                return [
                    'id' => $alias->id,
                    'alias_type' => $alias->alias_type,
                    'invoice_text' => $alias->invoice_text,
                    'target_id' => $alias->target_id,
                    'target_name' => $alias->alias_type === 'supplier'
                        ? ($alias->supplier->supplier ?? '-')
                        : ($alias->item->item ?? '-'),
                    'unit_name' => $alias->alias_type === 'item' ? ($alias->item->unit->name ?? '') : '',
                    'supplier_name' => $alias->linkedSupplier->supplier ?? '-',
                    'usage_count' => $alias->usage_count,
                ];
            });

        return response()->json([
            'success' => true,
            'aliases' => $aliases,
        ]);
    }

    /**
     * حذف مسمى من قاموس التعلم الذكي.
     */
    public function destroyAlias(int $id): JsonResponse
    {
        $alias = InvoiceOcrAlias::findOrFail($id);
        $alias->delete();

        return response()->json([
            'success' => true,
            'message' => 'تم حذف المسمى من قاموس التعلم بنجاح.',
        ]);
    }

    /**
     * تشغيل محرك التعلم العميق السريع المحلي (RapidOCR PP-OCRv5 Arabic ONNX Offline) كمحرك أساسي (~4-6 ثوانٍ)، مع الاحتفاظ بـ (Tesseract / Windows.Media.Ocr) كبديل احتياطي.
     *
     * @return array<string, mixed>
     */
    protected function runLocalWindowsOcr(string $imagePath): array
    {
        $tempDir = storage_path('app/temp_ocr');
        if (! File::exists($tempDir)) {
            File::makeDirectory($tempDir, 0755, true);
        }

        $pythonExe = storage_path('app/python311/tools/python.exe');
        $rapidOcrScript = storage_path('app/rapidocr_invoice.py');

        if (File::exists($pythonExe) && File::exists($rapidOcrScript)) {
            $rapidOutJson = $tempDir.DIRECTORY_SEPARATOR.'rapidocr_out_'.uniqid().'.json';
            $pyCmd = sprintf(
                '%s %s --image %s --output %s 2>&1',
                escapeshellarg($pythonExe),
                escapeshellarg($rapidOcrScript),
                escapeshellarg($imagePath),
                escapeshellarg($rapidOutJson)
            );

            shell_exec($pyCmd);

            if (File::exists($rapidOutJson)) {
                $rapidJsonContent = File::get($rapidOutJson);
                @File::delete($rapidOutJson);
                $rapidDecoded = json_decode(trim((string) $rapidJsonContent), true);
                if (is_array($rapidDecoded) && ! empty($rapidDecoded['success'])) {
                    return $rapidDecoded;
                }
            }
        }

        $scriptPath = storage_path('app/ocr_invoice.ps1');
        if (! File::exists($scriptPath)) {
            return [
                'success' => false,
                'error' => 'ملف محرك القراءة المحلي غير موجود.',
            ];
        }

        $outputJsonPath = $tempDir.DIRECTORY_SEPARATOR.'ocr_out_'.uniqid().'.json';

        $cmd = sprintf(
            'powershell -NoProfile -ExecutionPolicy Bypass -File %s -ImagePath %s -OutputJsonPath %s 2>&1',
            escapeshellarg($scriptPath),
            escapeshellarg($imagePath),
            escapeshellarg($outputJsonPath)
        );

        $rawStdout = shell_exec($cmd);
        $jsonContent = null;

        if (File::exists($outputJsonPath)) {
            $jsonContent = File::get($outputJsonPath);
            @File::delete($outputJsonPath);
        } elseif ($rawStdout) {
            $jsonStart = strpos($rawStdout, '{');
            if ($jsonStart !== false) {
                $jsonContent = substr($rawStdout, $jsonStart);
            }
        }

        if (! $jsonContent) {
            return [
                'success' => false,
                'error' => 'لم يتم إرجاع أي استجابة من محرك القراءة المحلي.',
            ];
        }

        $decoded = json_decode(trim($jsonContent), true);
        if (! is_array($decoded)) {
            return [
                'success' => false,
                'error' => 'تعذر تحليل مخرجات محرك القراءة المحلي.',
            ];
        }

        return $decoded;
    }

    /**
     * تحليل مخرجات جميع تمريرات تحسين الصورة واختيار أفضل استخراج للأصناف والبيانات.
     *
     * @param  array<string, mixed>  $ocrPayload
     * @return array<string, mixed>
     */
    protected function parseInvoiceFromOcrData(array $ocrPayload): array
    {
        $arPasses = ! empty($ocrPayload['ar_passes']) && is_array($ocrPayload['ar_passes'])
            ? $ocrPayload['ar_passes']
            : [$ocrPayload['ar'] ?? []];

        $enPasses = ! empty($ocrPayload['en_passes']) && is_array($ocrPayload['en_passes'])
            ? $ocrPayload['en_passes']
            : [$ocrPayload['en'] ?? []];

        $allItems = items::with('unit')->orderBy('id')->get();
        $allSuppliers = Suppliers::orderBy('id')->get();
        $learnedAliases = InvoiceOcrAlias::orderByDesc('usage_count')->get();
        $learnedItemAliases = $learnedAliases->where('alias_type', 'item')->values();
        $learnedSupplierAliases = $learnedAliases->where('alias_type', 'supplier')->values();

        $allArTexts = [];
        $allEnTexts = [];
        foreach ($arPasses as $ap) {
            $t = $this->normalizeDigits((string) ($ap['full_text'] ?? ''));
            if ($t !== '') {
                $allArTexts[] = $t;
            }
        }
        foreach ($enPasses as $ep) {
            $t = $this->normalizeDigits((string) ($ep['full_text'] ?? ''));
            if ($t !== '') {
                $allEnTexts[] = $t;
            }
        }

        $primaryArText = $allArTexts[0] ?? '';
        $combinedAllPassesText = implode("\n", array_merge($allArTexts, $allEnTexts));
        $zatcaQr = is_array($ocrPayload['zatca_qr'] ?? null) ? $ocrPayload['zatca_qr'] : null;

        $invoiceNumber = $this->extractInvoiceNumber($primaryArText, $combinedAllPassesText);
        $invoiceDate = $this->extractInvoiceDate($primaryArText, $combinedAllPassesText, $zatcaQr);
        $supplierMatch = $this->extractSupplierAndTax($primaryArText, $combinedAllPassesText, $allSuppliers, $learnedSupplierAliases, $zatcaQr);
        $paymentMethod = $this->extractPaymentMethod($combinedAllPassesText);
        $isMadarMera = $this->isMadarMeraInvoice($combinedAllPassesText, $supplierMatch['tax_number']);
        if ($isMadarMera && preg_match('/(?:cred|آجل|اجل)/iu', $combinedAllPassesText)) {
            $paymentMethod = 'credit';
        }

        // تقييم كل تمريرة بناءً على مدى تطابق الأصناف المستخرجة فعلياً مع أصناف النظام وقاموس التعلم (وليس بناءً على الأسطر العشوائية!)
        $bestItems = [];
        $bestPassScore = -1.0;
        $bestPassRawText = $primaryArText;

        foreach ($arPasses as $passIdx => $arPass) {
            $enPass = $enPasses[$passIdx] ?? ($enPasses[0] ?? []);
            $mergedRows = $this->buildMergedRowsForPass($arPass, $enPass);
            $passItems = $this->extractLineItems(
                $mergedRows,
                $allItems,
                $learnedItemAliases,
                $supplierMatch['supplier_id'],
                $supplierMatch['has_tax'],
                $isMadarMera
            );

            $passScore = 0.0;
            foreach ($passItems as $pi) {
                $conf = (float) ($pi['confidence'] ?? 0);
                if ($conf >= 52.0) {
                    $passScore += $conf + (((float) $pi['total_price'] > 0) ? 25.0 : 0.0);
                } elseif ((float) $pi['total_price'] > 0) {
                    $passScore += 8.0;
                }
            }

            if ($passScore > $bestPassScore) {
                $bestPassScore = $passScore;
                $bestItems = $passItems;
                $passText = implode("\n", array_column($mergedRows, 'ar_text'));
                if (trim($passText) !== '') {
                    $bestPassRawText = $passText;
                }
            }
        }

        if (empty($bestItems)) {
            $bestItems = $this->fallbackScanTextForKnownItems(
                $combinedAllPassesText,
                $allItems,
                $learnedItemAliases,
                $supplierMatch['supplier_id']
            );
        }

        // تدقيق إجمالي الفاتورة عبر التفقيط العربي المكتوب بالحروف (مثل: "سبعة وثلاثون ألف ومئة وخمسة ريال سعودي وخمسة وستون هللة" = 37105.65)
        $wordsTotal = $this->extractArabicWordsTotal($combinedAllPassesText);
        if ($wordsTotal !== null && $wordsTotal > 0 && count($bestItems) === 1) {
            $item0 = &$bestItems[0];
            $currTotal = (float) ($item0['total_price'] ?? 0);
            $currUnit = (float) ($item0['unit_price'] ?? 0);
            $currQty = (float) ($item0['quantity'] ?? 0);

            if ($currTotal <= 0 || abs($currTotal - $wordsTotal) > ($wordsTotal * 0.15)) {
                $item0['total_price'] = round($wordsTotal, 2);
                if ($currUnit > 0 && $currUnit < $wordsTotal) {
                    $effectiveUnit = $supplierMatch['has_tax'] ? ($currUnit * 1.15) : $currUnit;
                    $calcQty = round($wordsTotal / $effectiveUnit, 2);
                    if ($calcQty > 0) {
                        $item0['quantity'] = $calcQty;
                    }
                } elseif ($currQty > 0 && $currQty < $wordsTotal) {
                    $item0['unit_price'] = round($wordsTotal / $currQty, 2);
                }
            }
            unset($item0);
        }

        return [
            'raw_text' => $bestPassRawText ?: $combinedAllPassesText,
            'invoice_number' => $invoiceNumber,
            'date' => $invoiceDate,
            'payment_method' => $paymentMethod,
            'has_tax' => $supplierMatch['has_tax'],
            'tax_number' => $supplierMatch['tax_number'],
            'supplier_id' => $supplierMatch['supplier_id'],
            'supplier_name' => $supplierMatch['supplier_name'],
            'raw_supplier_text' => $supplierMatch['raw_supplier_text'],
            'items' => $bestItems,
        ];
    }

    /**
     * استخراج إجمالي الفاتورة من سطر التفقيط المكتوب بالحروف العربية (ريال سعودي + هللة) لتعويض أي تشوه في خانة الأرقام.
     */
    protected function extractArabicWordsTotal(string $text): ?float
    {
        $lines = preg_split('/\r\n|\r|\n/', $text);
        foreach ($lines as $line) {
            $norm = InvoiceOcrAlias::normalizeText($line);
            if (! str_contains($norm, 'ريال') && ! str_contains($norm, 'ريثل') && ! str_contains($norm, 'هلله') && ! str_contains($norm, 'فقط')) {
                continue;
            }

            $parts = preg_split('/(?:ريال|ريثل)(?:\s*سعودي|\s*سمودن)?/u', $norm);
            $riyalText = $parts[0] ?? '';
            $halalaText = $parts[1] ?? '';

            $riyals = $this->parseArabicNumberPhrase($riyalText);
            $halalas = $halalaText !== '' ? $this->parseArabicNumberPhrase($halalaText) : 0;

            if ($riyals > 0) {
                return round($riyals + (($halalas % 100) / 100.0), 2);
            }
        }

        return null;
    }

    /**
     * تحويل عبارة العدد العربية (مثل "سبعه و ثلاثون الف و مئه و خمسه") إلى رقم صحيح.
     */
    protected function parseArabicNumberPhrase(string $phrase): int
    {
        $clean = str_replace([' و', 'و '], ' ', ' '.$phrase.' ');
        $tokens = array_values(array_filter(preg_split('/\s+/u', trim($clean))));
        if (empty($tokens)) {
            return 0;
        }

        $wordValues = [
            'واحد' => 1, 'واحده' => 1,
            'اثنان' => 2, 'اثنين' => 2, 'اثنتان' => 2, 'اثنتين' => 2,
            'ثلاث' => 3, 'ثلاثه' => 3,
            'اربع' => 4, 'اربعه' => 4,
            'خمس' => 5, 'خمسه' => 5, 'خمسن' => 5,
            'ست' => 6, 'سته' => 6, 'ستت' => 6,
            'سبع' => 7, 'سبعه' => 7, 'صبعه' => 7,
            'ثمان' => 8, 'ثماني' => 8, 'ثمانيه' => 8,
            'تسع' => 9, 'تسعه' => 9,
            'عشر' => 10, 'عشره' => 10,
            'احدعشر' => 11, 'احدىعشر' => 11,
            'اثناعشر' => 12, 'اثنيعشر' => 12,
            'عشرون' => 20, 'عشرين' => 20,
            'ثلاثون' => 30, 'ثلاثين' => 30, 'ثلانون' => 30, 'ثلانين' => 30,
            'اربعون' => 40, 'اربعين' => 40,
            'خمسون' => 50, 'خمسين' => 50,
            'ستون' => 60, 'ستين' => 60, 'ستونن' => 60,
            'سبعون' => 70, 'سبعين' => 70,
            'ثمانون' => 80, 'ثمانين' => 80,
            'تسعون' => 90, 'تسعين' => 90,
            'مائه' => 100, 'مئه' => 100, 'ميه' => 100, 'مايه' => 100, 'منه' => 100, 'مته' => 100, 'مثه' => 100, 'مبه' => 100, 'مابه' => 100,
            'مائتان' => 200, 'مائتين' => 200, 'مئتان' => 200, 'مئتين' => 200,
            'ثلاثمائه' => 300, 'ثلاثمئه' => 300,
            'اربعمائه' => 400, 'اربعمئه' => 400,
            'خمسمائه' => 500, 'خمسمئه' => 500,
            'ستمائه' => 600, 'ستمئه' => 600,
            'سبعمائه' => 700, 'سبعمئه' => 700,
            'ثمانمائه' => 800, 'ثمانمئه' => 800,
            'تسعمائه' => 900, 'تسعمئه' => 900,
        ];

        $total = 0;
        $currentGroup = 0;

        foreach ($tokens as $tok) {
            if ($tok !== 'واحد' && $tok !== 'واحده') {
                $tok = (string) preg_replace('/^و(?=.{2,})/u', '', $tok);
            }
            if ($tok === '') {
                continue;
            }

            if (in_array($tok, ['الف', 'الاف', 'ألف', 'الفا'], true)) {
                $total += ($currentGroup > 0 ? $currentGroup : 1) * 1000;
                $currentGroup = 0;

                continue;
            }

            if (in_array($tok, ['الفان', 'الفين', 'ألفين'], true)) {
                $total += 2000;
                $currentGroup = 0;

                continue;
            }

            if (isset($wordValues[$tok])) {
                $val = $wordValues[$tok];
                if ($val === 100 && $currentGroup >= 3 && $currentGroup <= 9) {
                    $currentGroup *= 100;
                } else {
                    $currentGroup += $val;
                }
            }
        }

        return $total + $currentGroup;
    }

    /**
     * @param  array<string, mixed>  $arPass
     * @param  array<string, mixed>  $enPass
     * @return array<int, array<string, mixed>>
     */
    protected function buildMergedRowsForPass(array $arPass, array $enPass): array
    {
        $arVisualRows = $arPass['visual_rows'] ?? [];
        $enVisualRows = $enPass['visual_rows'] ?? [];

        $rows = [];
        foreach ($arVisualRows as $arRow) {
            $arY = (float) ($arRow['y'] ?? 0);
            $arText = $this->normalizeDigits(trim((string) ($arRow['text_rtl'] ?? '')));
            if ($arText === '') {
                continue;
            }

            $matchingEnNumbers = [];
            foreach ($enVisualRows as $enRow) {
                $enY = (float) ($enRow['y'] ?? 0);
                if (abs($arY - $enY) <= 22.0) {
                    $enText = $this->normalizeDigits((string) ($enRow['text_ltr'] ?? ''));
                    if (preg_match_all('/(?<!\d)\d+(?:[\.,]\d{1,4})?(?!\d)/', $enText, $m)) {
                        foreach ($m[0] as $numStr) {
                            $matchingEnNumbers[] = str_replace(',', '.', $numStr);
                        }
                    }
                }
            }

            $rows[] = [
                'y' => $arY,
                'ar_text' => $arText,
                'en_numbers' => $matchingEnNumbers,
            ];
        }

        $pairedRows = [];
        $count = count($rows);
        $i = 0;

        while ($i < $count) {
            $curr = $rows[$i];
            $currText = $curr['ar_text'];
            $currHasProductText = preg_match('/[\x{0621}-\x{064A}]{3,}|[A-Za-z]{2,}\s+[A-Za-z]{2,}/u', $currText) === 1;
            $currHasDecimalPrice = preg_match('/(?<!\d)\d+\.\d{2}(?!\d)/', $currText) === 1;
            $currHasMultiNumbers = preg_match('/\d+\s+\d+/', $currText) === 1 || count($curr['en_numbers']) >= 2;
            $currNorm = InvoiceOcrAlias::normalizeText($currText);
            $currIsHeaderLine = preg_match(
                '/(?:المضافه|المضاوه|لضريبه|لذريه|لكريه|الضري الحاله|الانتقائيه|الالتقائيه|الصنف|الصدفي|سعر الوحده|المبلغ الخاضع|مبيعات|goods description|sales)/iu',
                $currNorm
            ) === 1;

            if ($currHasProductText && ! $currIsHeaderLine && ! $currHasDecimalPrice && ($i + 1) < $count) {
                $next = $rows[$i + 1];
                $nextText = $next['ar_text'];
                $nextArabicLettersCount = preg_match_all('/[\x{0621}-\x{064A}]/u', $nextText);
                $nextDecimalCount = preg_match_all('/(?<!\d)\d+\.\d{2}(?!\d)/', $nextText);
                $nextNumbersCount = preg_match_all('/\d+(?:\.\d+)?/', $nextText);
                $nextIsQtyCaseRow = preg_match('/(?:QTY|QIY|OTY)\s*\/\s*CASE/i', $nextText) === 1;

                // دمج سطر اسم الصنف مع سطر الكمية/السعر التالي في الفواتير متعددة الأسطر (مثل فواتير المراعي الحرارية أو الأسطر المائلة)
                $shouldMergeWithNext = $nextIsQtyCaseRow
                    || ($nextArabicLettersCount <= 2 && $nextDecimalCount >= 1)
                    || (! $currHasMultiNumbers && $nextArabicLettersCount <= 2 && ($nextNumbersCount >= 1 || ! empty($next['en_numbers'])));

                if ($shouldMergeWithNext) {
                    $curr['ar_text'] = $currText.' '.$nextText;
                    $curr['en_numbers'] = array_merge($curr['en_numbers'], $next['en_numbers']);
                    $pairedRows[] = $curr;
                    $i += 2;

                    continue;
                }
            }

            $pairedRows[] = $curr;
            $i++;
        }

        return $pairedRows;
    }

    protected function normalizeDigits(string $text): string
    {
        $arabicDigits = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٫'];
        $latinDigits = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '.'];

        return str_replace($arabicDigits, $latinDigits, $text);
    }

    protected function isMadarMeraInvoice(string $text, ?string $taxNumber = null): bool
    {
        if ($taxNumber === '313003279700003') {
            return true;
        }

        return preg_match('/(?:madar\s*mera|miraksa|مدار\s*مير|مداير[ةه]|مدلير[ةه]|8580234664|7002805567|7002803567|akge3979|313003279700003)/iu', $text) === 1;
    }

    protected function extractInvoiceNumber(string $rowsText, string $combinedText): ?string
    {
        $searchPool = $rowsText."\n".$combinedText;

        // التعرف المباشر على تسلسل فواتير مدار ميرة (مثل 2601100010054 أو 2601100009266 أو 26013010054 -> 10054 / 9266)
        if (preg_match('/(?<!\d)2601[0-9\s]{2,5}?0*([1-9]\d{3,5})(?!\d)/u', $searchPool, $mm)) {
            return ltrim($mm[1], '0');
        }

        $patterns = [
            '/(?:رقم\s*الفاتور[ةه]|فاتور[ةه]\s*رقم|فاتور[ةه]\s*ضريبي[ةه]\s*رقم|تسلسل\s*(?:الفاتور[ةه]|القتور[ةه]|للقتور[ةه])|تسلمس[ل]?\s*(?:الفاتور[ةه]|القتور[ةه]|للقتور[ةه])|رقم\s*السند|رقم\s*المرجع|tax\s*inv[o0d]ice[a-z#]*|inv[o0d]ice\s*(?:no|number|serial|#)|inv\s*(?:no|#))\s*[:\-]?\s*([A-Za-z0-9\-\/]{2,25})/iu',
            '/(?:فاتور[ةه]|inv[o0d]ice)\s*#\s*([A-Za-z0-9\-\/]{2,25})/iu',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $rowsText, $m) || preg_match($pattern, $combinedText, $m)) {
                $candidate = trim($m[1], " .:-/#\t\n\r");
                if ($candidate !== '' && ! preg_match('/^\d{15}$/', $candidate)) {
                    if (preg_match('/^2601\d*?0*([1-9]\d{3,5})$/', $candidate, $cm)) {
                        return $cm[1];
                    }

                    return $candidate;
                }
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>|null  $zatcaQr
     */
    protected function extractInvoiceDate(string $rowsText, string $combinedText, ?array $zatcaQr = null): ?string
    {
        if (! empty($zatcaQr['timestamp']) && preg_match('/^(20\d{2})[\-\/](\d{2})[\-\/](\d{2})/', (string) $zatcaQr['timestamp'], $qm)) {
            if (checkdate((int) $qm[2], (int) $qm[3], (int) $qm[1])) {
                return sprintf('%04d-%02d-%02d', (int) $qm[1], (int) $qm[2], (int) $qm[3]);
            }
        }

        $searchPool = $rowsText."\n".$combinedText;

        if (preg_match('/(?<!\d)(20\d{2})[\-\/\.](\d{1,2})[\-\/\.](\d{1,2})(?!\d)/', $searchPool, $m)) {
            $y = (int) $m[1];
            $mo = (int) $m[2];
            $d = (int) $m[3];
            if (checkdate($mo, $d, $y)) {
                return sprintf('%04d-%02d-%02d', $y, $mo, $d);
            }
        }

        if (preg_match('/(?<!\d)(\d{1,2})[\-\/\.](\d{1,2})[\-\/\.](20\d{2})(?!\d)/', $searchPool, $m)) {
            $d = (int) $m[1];
            $mo = (int) $m[2];
            $y = (int) $m[3];
            if (checkdate($mo, $d, $y)) {
                return sprintf('%04d-%02d-%02d', $y, $mo, $d);
            }
        }

        // معالجة خطأ OCR شائع عندما تسقط الشرطة المائلة الثانية أو تقرأ كرقم 7 أو 1 مثل 03/1172026 أو 03/112026 -> 03/11/2026
        if (preg_match('/(?<!\d)(\d{2})[\-\/](\d{2})[17]?(20\d{2})(?!\d)/', $searchPool, $m)) {
            $d = (int) $m[1];
            $mo = (int) $m[2];
            $y = (int) $m[3];
            if (checkdate($mo, $d, $y)) {
                return sprintf('%04d-%02d-%02d', $y, $mo, $d);
            }
        }

        return null;
    }

    /**
     * @param  Collection<int, Suppliers>  $allSuppliers
     * @param  Collection<int, InvoiceOcrAlias>  $learnedSupplierAliases
     * @param  array<string, mixed>|null  $zatcaQr
     * @return array{supplier_id: int|null, supplier_name: string|null, tax_number: string|null, has_tax: bool, raw_supplier_text: string|null}
     */
    protected function extractSupplierAndTax(string $rowsText, string $combinedText, Collection $allSuppliers, Collection $learnedSupplierAliases, ?array $zatcaQr = null): array
    {
        $searchPool = $rowsText."\n".$combinedText;
        $taxNumber = null;
        $matchedSupplier = null;
        $rawSupplierText = null;

        if (! empty($zatcaQr['vat_number']) && preg_match('/^3\d{13}3$/', (string) $zatcaQr['vat_number'])) {
            $taxNumber = (string) $zatcaQr['vat_number'];
            $matchedSupplier = $allSuppliers->first(fn ($s) => trim((string) $s->tax_number) === $taxNumber);
        }

        // التعرف الفوري على فواتير شركة مدار ميرة للنقل والتخزين من الشعار أو السجل التجاري أو العنوان الوطني
        if (! $matchedSupplier && $this->isMadarMeraInvoice($searchPool, $taxNumber)) {
            $matchedSupplier = $allSuppliers->first(fn ($s) => trim((string) $s->tax_number) === '313003279700003')
                ?? $allSuppliers->first(fn ($s) => str_contains($s->supplier, 'مدار مير') || str_contains($s->supplier, 'مدار ميره'));
            if ($matchedSupplier) {
                $taxNumber = $matchedSupplier->tax_number ?: '313003279700003';
                $rawSupplierText = $matchedSupplier->supplier;
            }
        }

        // استبعاد الرقم الضريبي الخاص بالعميل (المطعم) حتى لا يُعامل كرقم ضريبي للمورد
        if (! $matchedSupplier) {
            foreach (preg_split('/\r\n|\r|\n/', $searchPool) as $poolLine) {
                if (preg_match('/(?:customer\s*vat|ضريب[ةه]\s*العميل|ريبالعميل|رباعميل|310591943400003)/iu', $poolLine)) {
                    continue;
                }
                if (preg_match('/(?<!\d)(3\d{13}3)(?!\d)/', $poolLine, $m)) {
                    $taxNumber = $m[1];
                    $matchedSupplier = $allSuppliers->first(fn ($s) => trim((string) $s->tax_number) === $taxNumber);
                    if ($matchedSupplier) {
                        break;
                    }
                }
            }
        }

        $suppliersById = $allSuppliers->keyBy('id');
        $rawHeaderLines = array_slice(array_values(array_filter(array_map('trim', explode("\n", $rowsText)))), 0, 18);

        // فصل عمود المورد عن عمود العميل في الفواتير ذات العمودين المتجاورين (المورد ... | العميل ...)
        $candidateSupplierSegments = [];
        foreach ($rawHeaderLines as $hl) {
            if (preg_match('/(?:customer\s*name|customer\s*vat|اسم\s*العميل|امم\s*العميل|ام\s*العميل)/iu', $hl)) {
                continue;
            }
            $candidateSupplierSegments[] = $hl;
            if (preg_match('/(?:المورد|seller)\s*[:\/]?\s*(.+?)(?:(?:العميل|الميل|العيل|customer)\b|$)/iu', $hl, $sm)) {
                $seg = trim($sm[1]);
                if (mb_strlen($seg, 'UTF-8') >= 4) {
                    $candidateSupplierSegments[] = $seg;
                }
            }
        }

        // التعرف التلقائي على فواتير شركة المراعي الحرارية المميزة (عند اقتصاص الشعار العلوي) وتمييز المراعي دجاج عن المراعي لبن قبل البحث الضبابي العام
        if (! $matchedSupplier && preg_match('/(?:almarai|المراعي|(?:qty|qiy)\s*\/\s*case|excis[e]?[\s]*tax\s*per\s*p|roa\s*collected|freegoods|seperate\s*credit\s*note)/iu', $searchPool)) {
            $isPoultry = preg_match('/(?:دجاج|لجاج|wc\s*bp|whole\s*chicken|chicken|صدور|فيليه|فليه)/iu', $searchPool) === 1;
            $isDairy = preg_match('/(?:لبن|حليب|زبادي|لبن[ةه]|قشط[ةه]|زبد[ةه]|كريم[ةه]|جبن|milk|laban|yogurt|cheese|butter)/iu', $searchPool) === 1;

            if ($isPoultry) {
                $matchedSupplier = $allSuppliers->first(fn ($s) => str_contains($s->supplier, 'المراعي') && str_contains($s->supplier, 'دجاج'));
            } elseif ($isDairy) {
                $matchedSupplier = $allSuppliers->first(fn ($s) => str_contains($s->supplier, 'المراعي') && (str_contains($s->supplier, 'لبن') || str_contains($s->supplier, 'البان')));
            }

            if (! $matchedSupplier) {
                $matchedSupplier = $allSuppliers->first(fn ($s) => str_contains($s->supplier, 'المراعي'));
            }
            if ($matchedSupplier) {
                $rawSupplierText = $matchedSupplier->supplier;
            }
        }

        if (! $matchedSupplier) {
            foreach ($candidateSupplierSegments as $headerLine) {
                $normLine = InvoiceOcrAlias::normalizeText($headerLine);
                if (mb_strlen($normLine, 'UTF-8') < 3) {
                    continue;
                }
                foreach ($learnedSupplierAliases as $alias) {
                    if (! isset($suppliersById[$alias->target_id])) {
                        continue;
                    }
                    $score = InvoiceOcrAlias::calculateSimilarityScore($normLine, $alias->normalized_text);
                    if ($score >= 68.0) {
                        $matchedSupplier = $suppliersById[$alias->target_id];
                        $rawSupplierText = $headerLine;
                        break 2;
                    }
                }
            }
        }

        if (! $matchedSupplier) {
            $bestSup = null;
            $bestScore = 0.0;
            $bestLine = null;

            foreach ($candidateSupplierSegments as $headerLine) {
                if (preg_match('/(?:فاتور[ةه]|ضريب|فريب|خريب|sl\s*no|goods\s*description|excise|vat\s*&|العود[ةه]\s*الى)/iu', $headerLine)) {
                    continue;
                }
                $normLine = InvoiceOcrAlias::normalizeText($headerLine);
                if (mb_strlen($normLine, 'UTF-8') < 4) {
                    continue;
                }
                foreach ($allSuppliers as $sup) {
                    $normSup = InvoiceOcrAlias::normalizeText($sup->supplier);
                    if ($normSup === '') {
                        continue;
                    }
                    $score = InvoiceOcrAlias::calculateSimilarityScore($normLine, $normSup);
                    if ($score > $bestScore) {
                        $bestScore = $score;
                        $bestSup = $sup;
                        $bestLine = $headerLine;
                    }
                }
            }

            if ($bestSup && $bestScore >= 60.0) {
                $matchedSupplier = $bestSup;
                $rawSupplierText = $bestLine;
            }
        }

        $hasTax = $taxNumber !== null
            || preg_match('/(?:ضريب[ةه]|ضريبي[ةه]|القيم[ةه]\s*المضاف[ةه]|15\s*%|vat|tax)/iu', $searchPool) === 1;

        return [
            'supplier_id' => $matchedSupplier?->id,
            'supplier_name' => $matchedSupplier?->supplier,
            'tax_number' => $taxNumber ?: ($matchedSupplier?->tax_number ?: null),
            'has_tax' => $hasTax,
            'raw_supplier_text' => $rawSupplierText,
        ];
    }

    protected function extractPaymentMethod(string $rowsText): string
    {
        // التحقق أولاً من صراحة الدفع النقدي (مثل "CASH / نقد") لمنع الخلط مع عبارات "CREDIT NOTE" (مذكرة ائتمان)
        if (preg_match('/(?:\bcash\b|نقدي|نقداً|نقدا|طريق[ةه]\s*الدفع\s*[:\-]?\s*نقد)/iu', $rowsText)) {
            return 'cash';
        }

        // تجاهل عبارة "CREDIT NOTE" (مذكرة ائتمان للمرتجعات) عند فحص الفواتير الآجلة
        $withoutCreditNotes = (string) preg_replace('/(?:credit|gredit)\s*n[o0u]j?te/iu', ' ', $rowsText);

        if (preg_match('/(?:آجل|اجل|ذمم|على\s*الحساب|\bcredit\b|\bcred[a-z]{1,4}\b|\bcrnd[a-z]{1,4}\b)/iu', $withoutCreditNotes)) {
            return 'credit';
        }

        return 'cash';
    }

    /**
     * التحقق مما إذا كان السطر مجرد تشويش بصري (كلام غير مفهوم/حروف مقطعة) أو بيانات ترويسة/تذييل وليس صنفاً.
     */
    protected function isGibberishOrMetadataLine(
        string $rawLine,
        string $itemTextPart,
        string $normLine,
        bool $allowStructuredTableRow = false
    ): bool {
        $ignoreRowKeywords = [
            'فاتوره ضريبيه',
            'فاتوره مبيعات',
            'فاتوره مشتريات',
            'فاتوره نقديه',
            'رقم الفاتوره',
            'تاريخ الفاتوره',
            'التاريخ',
            'الرقم الضريبي',
            'السجل التجاري',
            'سجل تجاري',
            'الاجمالي قبل الضريبه',
            'اجمالي الضريبه',
            'ضريبه القيمه المضافه',
            'الاجمالي شامل الضريبه',
            'صافي الفاتوره',
            'المبلغ المستحق',
            'الاجمالي الكلي',
            'المجموع الكلي',
            'المجموع الفرعي',
            'طريقه الدفع',
            'اسم العميل',
            'اسم المورد',
            'عنوان العميل',
            'رقم الهاتف',
            'رقم الجوال',
            'شكرا لتعاملكم',
            'الصنف الكميه السعر',
            'البيان الكميه',
            'خصم سداد',
            'فقط وقدره',
            'ريال سعودي فقط',
            'توقيع المستلم',
            'توقيع البائع',
            'الفرع الرئيسي',
            'خميس مشيط',
            'ابها',
            'ص ب',
            'الرمز البريدي',
            'الحساب البنكي',
            'ايبان',
            'المندوب',
            'الكاشير',
            'fold here',
            'excise tax',
            'excine tax',
            'الضريبه الانتقائيه',
            'الفريبه الانتقانيه',
            'الانتقائيه للقطعه',
            'الانتقائيه للفطعه',
            'الانتقانيه للقطعه',
            'الغرريه الانتقائيه',
            'الضربه اانتقائيه',
            'net sales',
            'gross sales',
            'grdss sales',
            'promotional discount',
            'amount receivable',
            'balance due',
            'freegoods',
            'roa collected',
            'rounding amount',
            'credit note',
        ];

        foreach ($ignoreRowKeywords as $kw) {
            if (str_contains($normLine, $kw)) {
                return true;
            }
        }

        if ($allowStructuredTableRow) {
            return false;
        }

        // يجب أن يحتوي اسم الصنف على كلمة عربية حقيقية من 3 حروف متصلة على الأقل أو كلمة إنجليزية من 3 حروف على الأقل
        $hasRealArabicWord = preg_match('/[\x{0621}-\x{064A}]{3,}/u', $itemTextPart) === 1;
        $hasRealEnglishWord = preg_match('/[a-zA-Z]{3,}/', $itemTextPart) === 1;

        if (! $hasRealArabicWord && ! $hasRealEnglishWord) {
            return true;
        }

        // فحص نسبة الحروف المقطعة/العشوائية (مثل "متقي ة ص - يدج، د.." أو "لا.:ع ٠د » بيب")
        if (preg_match('/[\.\:،,]{2,}|[»«]/u', $rawLine)) {
            return true;
        }

        $words = array_values(array_filter(preg_split('/[^\p{L}\p{N}]+/u', trim($itemTextPart))));
        if (empty($words)) {
            return true;
        }

        $meaningfulWords = 0;
        $shortOrNoiseTokens = 0;

        foreach ($words as $w) {
            $len = mb_strlen($w, 'UTF-8');
            // عدم احتساب اختصارات الأصناف الإنجليزية المكونة من حرفين (مثل FR و WC و BP و FS و KG و ML) كتشويش
            $isTwoLetterLatinCode = $len === 2 && preg_match('/^[A-Za-z]{2}$/', $w) === 1;
            if ($len >= 3 || $isTwoLetterLatinCode || ($len >= 1 && is_numeric($w))) {
                $meaningfulWords++;
            } else {
                $shortOrNoiseTokens++;
            }
        }

        if ($meaningfulWords === 0 || ($shortOrNoiseTokens >= $meaningfulWords && $shortOrNoiseTokens >= 2)) {
            return true;
        }

        return false;
    }

    /**
     * تحديد بداية ونهاية جدول الأصناف داخل الفاتورة لاستبعاد الخلفية المحيطة بالورقة والترويسة والتذييل بالكامل.
     *
     * @param  array<int, array<string, mixed>>  $mergedRows
     * @return array{rows: array<int, array<string, mixed>>, table_detected: bool}
     */
    protected function sliceToInvoiceTableRegion(array $mergedRows): array
    {
        if (count($mergedRows) <= 3) {
            return [
                'rows' => $mergedRows,
                'table_detected' => false,
            ];
        }

        $headerIndex = null;
        $footerIndex = null;

        $tableHeaderTokens = [
            'كود',
            'قود',
            'العرد',
            'الكوه',
            'الصنف',
            'الصدفي',
            'قلصاف',
            'الماده',
            'المادي',
            'المذى',
            'البيان',
            'الوحده',
            'الوهده',
            'الوظه',
            'قوحده',
            'الكميه',
            'كميه',
            'كخميه',
            'حميه',
            'لقميه',
            'القكميه',
            'سعر الوحده',
            'بر الوده',
            'المبلغ الخاضع',
            'الميلع الدانع',
            'مبلغ الضريبه',
            'الضشريبه',
            'المجموع شامل',
            'sl no',
            'goods description',
            'sales qty',
            'item price',
            'وصف البضائع',
            'وحف البضائع',
            'مبيعات',
            'sales',
        ];

        $tableFooterPhrases = [
            'الاجمالي الخاضع',
            'اجماني الخاضع',
            'اجمالي الخاضع',
            'الاجمالي غير شامل',
            'لاجعالي خيز',
            'مجموع ضريبه',
            'مجموع ضريه',
            'الاجمالي النهائي',
            'لاجمالي النهاشي',
            'لاجمالي اللهاشي',
            'net sales',
            'صافي المبيعات',
            'عافي المبيعات',
            'amount receivable',
            'المبلغ المستحق',
            'gross sales',
            'grdss sales',
            'اجمالي المبيعات',
            'promotional discount',
            'invoice gross',
            'net amount due',
            'total amount due',
            'freegoods',
            'roa collected',
            'balance due',
            'total vat',
            'total excluding',
            'discount',
            'dsc out',
            'other charges',
            'الاعباء',
            'الاعهاء',
            'before tax',
            'tax code',
            'المحاسب',
            'المخازن',
            'مندوب المبيعات',
            'متدوب المبيعات',
            'مدير المبيعات',
            'مديرالمبيعات',
            'فقط وقدره',
            'ثلانون الف',
            'ثلاثون الف',
            'صبعه و ثلانون',
            'ريال سعودي',
            'ريثل سمودن',
            'وستون',
            'سودي',
            'هلله',
            'طريق الملك فهد',
            'مكتبه جرير',
            'نكتيه جزير',
        ];

        foreach ($mergedRows as $idx => $rowObj) {
            $norm = InvoiceOcrAlias::normalizeText((string) ($rowObj['ar_text'] ?? ''));
            if ($norm === '') {
                continue;
            }

            $headerMatches = 0;
            foreach ($tableHeaderTokens as $ht) {
                if (str_contains($norm, InvoiceOcrAlias::normalizeText($ht))) {
                    $headerMatches++;
                }
            }
            if ($headerMatches >= 2) {
                $headerIndex = $idx;
                break;
            }
        }

        if ($headerIndex !== null) {
            $start = $headerIndex + 1;
            $maxHeaderSkip = min(count($mergedRows), $start + 12);

            // في فواتير المراعي والفواتير ثنائية اللغة يظهر شريط "SALES: SAR مبيعات" كآخر سطر قبل الأصناف مباشرة
            for ($scanIdx = $start; $scanIdx < $maxHeaderSkip; $scanIdx++) {
                $scanRaw = (string) ($mergedRows[$scanIdx]['ar_text'] ?? '');
                $scanNorm = InvoiceOcrAlias::normalizeText($scanRaw);
                if (preg_match('/(?<!\d)\d+\.\d{2}(?!\d)/', $scanRaw)) {
                    break;
                }
                if ((str_contains($scanNorm, 'بيعات') && (str_contains($scanNorm, 'sales') || str_contains($scanNorm, 'sar')))
                    || (str_contains($scanNorm, 'sales') && str_contains($scanNorm, 'sar'))) {
                    $start = $scanIdx + 1;
                    break;
                }
            }

            // تخطي أي أسطر ترويسة إضافية متتالية لا تحتوي على سعر عشري
            while ($start < $maxHeaderSkip) {
                $nextRaw = (string) ($mergedRows[$start]['ar_text'] ?? '');
                $nextNorm = InvoiceOcrAlias::normalizeText($nextRaw);
                $hasDecimalPrice = preg_match('/(?<!\d)\d+\.\d{2}(?!\d)/', $nextRaw) === 1;

                if ($hasDecimalPrice) {
                    break;
                }

                $isHeaderContinuation = str_contains($nextNorm, 'المضافه')
                    || str_contains($nextNorm, 'المضاوه')
                    || str_contains($nextNorm, 'لضريبه')
                    || str_contains($nextNorm, 'لذريه')
                    || str_contains($nextNorm, 'لكريه')
                    || str_contains($nextNorm, 'الضري الحاله')
                    || str_contains($nextNorm, 'الانتقائيه')
                    || str_contains($nextNorm, 'الالتقائيه')
                    || str_contains($nextNorm, 'وصف البضائع')
                    || str_contains($nextNorm, 'وضف البضائع')
                    || str_contains($nextNorm, 'وحف البضائع')
                    || str_contains($nextNorm, 'التسلسلي')
                    || str_contains($nextNorm, 'التعلعلي')
                    || str_contains($nextNorm, 'التععلي')
                    || str_contains($nextNorm, 'الغطعه')
                    || str_contains($nextNorm, 'القطعه')
                    || str_contains($nextNorm, 'سعر القطعه')
                    || str_contains($nextNorm, 'مبيعات')
                    || preg_match('/^(?:vat|amt|excise|tax|qty|price|incl|total|et|sales|sar|\s|&|\(|\)|:)+$/i', trim($nextRaw)) === 1;

                if (! $isHeaderContinuation) {
                    break;
                }

                $start++;
            }

            // البحث عن سطر نهاية جدول الأصناف بدءاً من أول سطر بعد الترويسة فقط
            for ($fIdx = $start; $fIdx < count($mergedRows); $fIdx++) {
                $fRaw = (string) ($mergedRows[$fIdx]['ar_text'] ?? '');
                $fNorm = InvoiceOcrAlias::normalizeText($fRaw);
                if ($fNorm === '' || str_contains($fNorm, 'excise tax per') || str_contains($fNorm, 'excine tax per')) {
                    continue;
                }
                if (preg_match('/\^\s*\d/', $fRaw) === 1 || preg_match('/(?:tetal\s*val|tetsl\s*vas|ober\s*carge|otber\s*chspes)/i', $fRaw) === 1) {
                    $footerIndex = $fIdx;
                    break;
                }
                foreach ($tableFooterPhrases as $fp) {
                    if (str_contains($fNorm, InvoiceOcrAlias::normalizeText($fp))) {
                        $footerIndex = $fIdx;
                        break 2;
                    }
                }
            }

            $length = $footerIndex !== null ? max($footerIndex - $start, 1) : 25;
            $sliced = array_slice($mergedRows, $start, $length);
            if (! empty($sliced)) {
                return [
                    'rows' => $sliced,
                    'table_detected' => true,
                ];
            }
        }

        return [
            'rows' => $mergedRows,
            'table_detected' => false,
        ];
    }

    /**
     * حذف أرقام التسلسل وكود الصنف (SKU) التي تظهر في بداية السطر قبل أول كلمة عربية من اسم الصنف.
     */
    protected function stripLeadingSkuAndSerialNumbers(string $line): string
    {
        if (preg_match('/^[^a-zA-Z\x{0621}-\x{064A}]*(?:[\d\-\/\.\:]+\s+)+(?:[\x{0621}-\x{064A}]\s+)*([\x{0621}-\x{064A}]{2,}.*)$/u', trim($line), $m)) {
            return trim($m[1]);
        }

        return trim($line);
    }

    /**
     * استخراج الأرقام الواقعة بعد اسم الصنف العربي مع معالجة فاصلة الآلاف (مثل 37,105.65 أو 37,1065).
     *
     * @return array<int, float>
     */
    protected function extractNumbersAfterItemName(string $lineWithoutLeadingSku): array
    {
        // معالجة فاصلة الآلاف مثل 37,105.65 -> 37105.65
        $normalized = preg_replace('/(\d),(\d{3}\.\d{1,2})/', '$1$2', $lineWithoutLeadingSku);
        // معالجة خطأ OCR شائع عندما تسقط النقطة العشرية بعد فاصلة الآلاف مثل 37,1065 -> 37105.65
        $normalized = preg_replace_callback('/(\d{1,3}),(\d{4})(?!\d)/', function ($m) {
            $thousands = $m[1];
            $rest = $m[2];

            return $thousands.substr($rest, 0, 2).'.'.substr($rest, 2, 2);
        }, $normalized);

        $normalized = preg_replace('/(\d),(\d{3})(?!\d)/', '$1$2', $normalized);

        preg_match_all('/(?<!\d)\d+(?:[\.,]\d{1,4})?(?!\d)/u', $normalized, $matches);
        $nums = [];
        foreach ($matches[0] ?? [] as $raw) {
            $val = (float) str_replace(',', '.', $raw);
            if ($val > 0 && $val < 100000) {
                $nums[] = $val;
            }
        }

        return $nums;
    }

    /**
     * استخراج أسطر الأصناف والكميات والأسعار من الأسطر الأفقية للفاتورة ومطابقتها مع قاموس التعلم وأصناف النظام.
     *
     * @param  array<int, array<string, mixed>>  $mergedRows
     * @param  Collection<int, items>  $allItems
     * @param  Collection<int, InvoiceOcrAlias>  $learnedItemAliases
     * @return array<int, array<string, mixed>>
     */
    protected function extractLineItems(
        array $mergedRows,
        Collection $allItems,
        Collection $learnedItemAliases,
        ?int $supplierId,
        bool $hasTax,
        bool $isMadarMera = false
    ): array {
        $sliceResult = $this->sliceToInvoiceTableRegion($mergedRows);
        $tableRows = array_values($sliceResult['rows']);
        $tableDetected = $sliceResult['table_detected'];
        $extractedItems = [];
        $usedMatchedIds = [];
        $itemsById = $allItems->keyBy('id');

        // دمج أي سطر التفاف قصير تالٍ لاسم الصنف لا يحتوي على أسعار عشرية (مثل "ك١٢كلير" أسفل سطر الصنف في فواتير مدار ميرة)
        $consolidatedRows = [];
        $rowCount = count($tableRows);
        for ($rIdx = 0; $rIdx < $rowCount; $rIdx++) {
            $currRow = $tableRows[$rIdx];
            $currRaw = trim((string) ($currRow['ar_text'] ?? ''));
            if (
                ($rIdx + 1) < $rowCount
                && preg_match('/(?<!\d)\d+\.\d{2}(?!\d)/', $currRaw) === 1
            ) {
                $nextRaw = trim((string) ($tableRows[$rIdx + 1]['ar_text'] ?? ''));
                $nextHasDecimal = preg_match('/(?<!\d)\d+\.\d{2}(?!\d)/', $nextRaw) === 1;
                if (! $nextHasDecimal && $nextRaw !== '' && mb_strlen($nextRaw, 'UTF-8') <= 18 && ! preg_match('/\^\s*\d/', $nextRaw)) {
                    $currRow['ar_text'] = $nextRaw.' '.$currRaw;
                    $rIdx++;
                }
            }
            $consolidatedRows[] = $currRow;
        }

        foreach ($consolidatedRows as $rowObj) {
            $rawLine = trim((string) ($rowObj['ar_text'] ?? ''));
            if ($rawLine === '' || mb_strlen($rawLine, 'UTF-8') < 3) {
                continue;
            }

            if (
                preg_match('/(?<!\d)3\d{13}3(?!\d)/', $rawLine)
                || preg_match('/(?<!\d)05\d{8}(?!\d)/', $rawLine)
                || preg_match('/(?<!\d)20\d{2}[\-\/\.]\d{1,2}[\-\/\.]\d{1,2}(?!\d)/', $rawLine)
                || preg_match('/(?<!\d)\d{1,2}[\-\/\.]\d{1,2}[\-\/\.]20\d{2}(?!\d)/', $rawLine)
            ) {
                continue;
            }

            $skuCode = $this->extractLeadingSkuCode($rawLine, $rowObj['en_numbers'] ?? []);
            $madarNumbers = $this->resolveMadarMeraRowNumbers($rawLine);
            $allowStructuredRow = $tableDetected && ($skuCode !== null || ($isMadarMera && $madarNumbers !== null));

            // إزالة أرقام الكود والتسلسل التي تسبق اسم الصنف العربي (مثل: "1711 3 103604 أريش لامب راك")
            $lineAfterSku = $this->stripLeadingSkuAndSerialNumbers($rawLine);
            $itemTextPart = $this->extractItemNameFromRow($lineAfterSku);
            $normItemText = InvoiceOcrAlias::normalizeText($itemTextPart);

            if ($this->isGibberishOrMetadataLine($rawLine, $itemTextPart, $normItemText, $allowStructuredRow)) {
                continue;
            }

            // إذا كان السطر يحتوي على صيغة كرتون/قطعة (مثل فواتير المراعي QTY/CASE:10 5/0 13.47 673.50 101.03 774.53)، نستخرج الأرقام المالية فقط بعيداً عن كود الصنف (67950) والوزن (1100G)
            $isCasePackRow = preg_match('/(?:QTY|QIY|OTY)\s*\/\s*CASE/i', $rawLine) === 1;
            $rawNums = $this->extractNumbersAfterItemName($lineAfterSku);

            if (! $isCasePackRow && ! empty($rowObj['en_numbers'])) {
                foreach ($rowObj['en_numbers'] as $enNumStr) {
                    $enVal = (float) $enNumStr;
                    if ($enVal > 0 && $enVal < 100000 && ! in_array($enVal, $rawNums, false)) {
                        $rawNums[] = $enVal;
                    }
                }
            }

            $match = null;
            if ($skuCode !== null) {
                $skuAlias = $learnedItemAliases
                    ->where('normalized_text', $skuCode)
                    ->sortBy(fn ($a) => ($supplierId && (int) $a->supplier_id === $supplierId) ? 0 : 1)
                    ->first();
                if ($skuAlias && isset($itemsById[$skuAlias->target_id])) {
                    $skuItem = $itemsById[$skuAlias->target_id];
                    $match = [
                        'item_id' => $skuItem->id,
                        'item_name' => $skuItem->item,
                        'unit_name' => optional($skuItem->unit)->name ?? '',
                        'confidence' => 100.0,
                        'match_source' => 'learned_sku',
                        'suggestions' => [[
                            'id' => $skuItem->id,
                            'name' => $skuItem->item,
                            'unit' => optional($skuItem->unit)->name ?? '',
                            'confidence' => 100.0,
                        ]],
                    ];
                }
            }

            if ($match === null) {
                $strippedContainerText = trim((string) preg_replace(
                    '/\b(?:كرتون|كرتورن|كوتون|موتون|كرنون|كزوه|كرون|عرتون|مرزتون|شوال|شول|كيس|كون|تنك|سطل|مخلال)\b/u',
                    ' ',
                    $itemTextPart
                ));
                $pureAlphaCount = mb_strlen((string) preg_replace('/[^\x{0621}-\x{064A}a-zA-Z]/u', '', $strippedContainerText), 'UTF-8');
                if ($pureAlphaCount >= 2) {
                    $match = InvoiceOcrAlias::matchBestItem($itemTextPart, $allItems, $learnedItemAliases, $supplierId);
                } else {
                    $match = [
                        'item_id' => null,
                        'item_name' => null,
                        'unit_name' => '',
                        'confidence' => 0.0,
                        'match_source' => 'none',
                        'suggestions' => [],
                    ];
                }
            }

            $parsedNumbers = $madarNumbers ?? $this->resolveRowQuantitiesAndPrices($rawNums, $itemTextPart, $hasTax, $rawLine);

            // في فواتير الموردين المعروفين (مثل مدار ميرة) عند ضبابية حروف الصنف، نستعين بسعر العبوة التاريخي لنفس المورد
            if (
                ($match['item_id'] === null || (float) $match['confidence'] < 54.0)
                && $supplierId !== null
                && $tableDetected
                && ($parsedNumbers['unit_price'] ?? null) !== null
            ) {
                $priceHistoryMatch = $this->matchItemBySupplierUnitPrice(
                    $supplierId,
                    (float) $parsedNumbers['unit_price'],
                    (float) ($parsedNumbers['quantity'] ?? 1.0),
                    $allItems,
                    $usedMatchedIds
                );
                if ($priceHistoryMatch !== null) {
                    $match = $priceHistoryMatch;
                }
            }

            $hasStrongItemMatch = $match['item_id'] !== null && $match['confidence'] >= 54.0;
            $hasValidPrice = $parsedNumbers['total_price'] !== null && $parsedNumbers['total_price'] > 0;
            $hasExplicitDecimalPrice = preg_match('/(?<!\d)\d+\.\d{2}(?!\d)/', $lineAfterSku) === 1;

            // منع قبول أي سطر عشوائي:
            // 1) إذا تطابق السطر مع صنف معروف في النظام (>= 54%) وكان معه سعر أو داخل الجدول -> مقبول
            // 2) إذا كان السطر داخل جدول الأصناف ويحتوي على سعر عشري صريح (مثل 67.00 أو 69.00) -> مقبول كصنف جديد للتعلم
            // خلاف ذلك يتم استبعاد السطر تماماً لمنع ظهور أي أسطر تشويش غير مفهومة!
            $accepted = ($hasStrongItemMatch && ($hasValidPrice || $tableDetected))
                || ($tableDetected && $hasExplicitDecimalPrice && $hasValidPrice);

            if (! $accepted) {
                continue;
            }

            $matchedItemModel = $match['item_id'] !== null ? ($itemsById[$match['item_id']] ?? null) : null;
            if ($matchedItemModel !== null) {
                $usedMatchedIds[$matchedItemModel->id] = true;
            }

            $rawQty = (float) ($parsedNumbers['quantity'] ?? 1);
            $rawUnitPrice = $parsedNumbers['unit_price'] !== null ? (float) $parsedNumbers['unit_price'] : null;
            $rowTotalInclTax = (float) ($parsedNumbers['total_price'] ?? 0);

            if ($matchedItemModel !== null && $rawQty > 0 && $rowTotalInclTax > 0) {
                $converted = $this->convertQuantityToSystemUnit(
                    $matchedItemModel,
                    $rawQty,
                    $rawUnitPrice,
                    $rowTotalInclTax,
                    $rawLine,
                    $itemTextPart,
                    $hasTax,
                    $learnedItemAliases,
                    $supplierId
                );
                $rawQty = $converted['quantity'];
                $rawUnitPrice = $converted['unit_price'];
            }

            $displayRawName = $itemTextPart;
            if (mb_strlen(preg_replace('/[^\x{0621}-\x{064A}a-zA-Z]/u', '', $displayRawName), 'UTF-8') < 3) {
                $displayRawName = trim(($skuCode ? $skuCode.' ' : '').($match['item_name'] ?? $displayRawName));
            }

            $extractedItems[] = [
                'raw_name' => $displayRawName,
                'matched_item_id' => $match['item_id'],
                'matched_item_name' => $match['item_name'],
                'unit_name' => $match['unit_name'],
                'confidence' => $match['confidence'],
                'match_source' => $match['match_source'],
                'suggestions' => $match['suggestions'] ?? [],
                'quantity' => $rawQty,
                'unit_price' => $rawUnitPrice,
                'total_price' => $rowTotalInclTax,
            ];
        }

        return $extractedItems;
    }

    /**
     * استخراج كود الصنف المكون من 8 أرقام (مثل أكواد مدار ميرة 10500080 و 12200016) حتى لو التصق بحرف تشويش.
     *
     * @param  array<int, string>  $enNumbers
     */
    protected function extractLeadingSkuCode(string $rawLine, array $enNumbers = []): ?string
    {
        if (preg_match('/(?:^|[^\d])(1[0123]\d{6})(?!\d)/u', $rawLine, $m)) {
            return $m[1];
        }

        foreach ($enNumbers as $numStr) {
            if (preg_match('/^(1[0123]\d{6})$/', trim((string) $numStr), $em)) {
                return $em[1];
            }
        }

        return null;
    }

    /**
     * التحليل الرياضي الدقيق لصفوف الفواتير القياسية الضريبية (مثل فواتير مدار ميرة: الكمية | سعر الوحدة | الخصم | الخاضع | 15% | الضريبة | المجموع).
     *
     * @return array{quantity: float, unit_price: float, total_price: float}|null
     */
    protected function resolveMadarMeraRowNumbers(string $rawLine): ?array
    {
        $normalized = preg_replace('/(\d),(\d{3}\.\d{1,2})/', '$1$2', $rawLine);
        if (! preg_match('/^(.*?)\b1[35]\s*%\d?\s*(.+)$/u', (string) $normalized, $parts)) {
            return null;
        }

        $beforePct = $parts[1];
        $afterPct = $parts[2];

        preg_match_all('/(?<!\d)\d+\.\d{2}(?!\d)/', $afterPct, $afterDecMatches);
        $afterDecimals = array_values(array_filter(array_map('floatval', $afterDecMatches[0] ?? []), fn ($v) => $v > 0));
        if (empty($afterDecimals)) {
            return null;
        }

        $rawRowTotal = (float) end($afterDecimals);
        if ($rawRowTotal <= 0) {
            return null;
        }

        $unitTax = null;
        if (count($afterDecimals) >= 2) {
            $unitTax = (float) $afterDecimals[0];
        } elseif (preg_match('/^\s*(\d{3,4})\b/', trim($afterPct), $intTaxMatch)) {
            $unitTax = ((float) $intTaxMatch[1]) / 100.0;
        }

        preg_match_all('/(?<!\d)\d+\.\d{2}(?!\d)/', $beforePct, $beforeDecMatches);
        $beforeDecimals = array_values(array_filter(array_map('floatval', $beforeDecMatches[0] ?? []), fn ($v) => $v > 0));

        $candidatePrices = [];
        foreach ($beforeDecimals as $bd) {
            if ($bd >= 2.0) {
                $candidatePrices[] = round($bd, 2);
                $frac = round($bd - floor($bd), 2);
                if (in_array($frac, [0.06, 0.09, 0.90, 0.99], true) && floor($bd) >= 2.0) {
                    $candidatePrices[] = round(floor($bd), 2);
                }
            }
        }

        if ($unitTax !== null && $unitTax > 0) {
            $fromTax = round($unitTax / 0.15, 2);
            if ($fromTax >= 2.0) {
                $candidatePrices[] = $fromTax;
                if (abs($fromTax - round($fromTax)) <= 0.45) {
                    $candidatePrices[] = (float) round($fromTax);
                }
            }
        }

        $candidatePrices = array_values(array_unique($candidatePrices));
        if (empty($candidatePrices)) {
            return null;
        }

        $bestScore = -1000.0;
        $bestQty = null;
        $bestPrice = null;

        foreach ($candidatePrices as $candPrice) {
            if ($candPrice <= 0 || $candPrice > ($rawRowTotal / 1.10)) {
                continue;
            }

            $impliedQty = ($rawRowTotal / 1.15) / $candPrice;
            if ($impliedQty < 0.5 || $impliedQty > 2000) {
                continue;
            }

            $intQty = max(1, (int) round($impliedQty));
            $intErr = abs($impliedQty - $intQty);
            $matchedDecimalQty = null;
            foreach ($beforeDecimals as $bd) {
                if (abs($bd - $candPrice) > 0.01 && abs($bd - $impliedQty) <= 0.03) {
                    $matchedDecimalQty = round($bd, 3);
                    break;
                }
            }

            if ($intErr > 0.045 && $matchedDecimalQty === null) {
                continue;
            }

            $chosenQty = $matchedDecimalQty ?? (float) $intQty;
            $score = 100.0 - (($matchedDecimalQty !== null ? abs($matchedDecimalQty - $impliedQty) : $intErr) * 600.0);

            $appearances = 0;
            foreach ($beforeDecimals as $bd) {
                if (abs($bd - $candPrice) <= 0.09) {
                    $appearances++;
                }
            }
            $score += $appearances * 18.0;

            if ($unitTax !== null && abs(($candPrice * 0.15) - $unitTax) <= 0.25) {
                $score += 25.0;
                if (abs(round($candPrice * 0.15, 2) - $unitTax) <= 0.01) {
                    $score += 35.0;
                }
            }

            if (abs($candPrice - round($candPrice)) < 0.001) {
                $score += 8.0;
            }

            $expectedTotal = round($chosenQty * $candPrice * 1.15, 2);
            if (abs($expectedTotal - $rawRowTotal) <= 0.15) {
                $score += 30.0;
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestQty = $chosenQty;
                $bestPrice = $candPrice;
            }
        }

        if ($bestQty === null || $bestPrice === null) {
            return null;
        }

        $healedTotal = round($bestQty * $bestPrice * 1.15, 2);
        $finalTotal = abs($healedTotal - $rawRowTotal) <= 0.15 ? $healedTotal : round($rawRowTotal, 2);

        return [
            'quantity' => round($bestQty, 3),
            'unit_price' => round($bestPrice, 2),
            'total_price' => $finalTotal,
        ];
    }

    /**
     * مطابقة مساندة بسعر العبوة التاريخي لنفس المورد عندما تكون حروف الصنف مطموسة في الصورة.
     *
     * @param  Collection<int, items>  $allItems
     * @param  array<int, bool>  $usedMatchedIds
     * @return array<string, mixed>|null
     */
    protected function matchItemBySupplierUnitPrice(
        int $supplierId,
        float $invoiceUnitPrice,
        float $invoiceQty,
        Collection $allItems,
        array $usedMatchedIds
    ): ?array {
        if ($invoiceUnitPrice <= 0) {
            return null;
        }

        $recentDetails = details::query()
            ->where(function ($q) use ($supplierId) {
                $q->where('supplier_id', $supplierId)
                    ->orWhere(function ($q2) use ($supplierId) {
                        $q2->where('payment_method', 'credit')->where('account_id', $supplierId);
                    });
            })
            ->where('quantity', '>', 0)
            ->where('price', '>', 0)
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit(250)
            ->get(['item_id', 'quantity', 'price', 'date']);

        if ($recentDetails->isEmpty()) {
            return null;
        }

        $latestSupplierDate = (string) ($recentDetails->first()->date ?? '');
        $itemsById = $allItems->keyBy('id');
        $bestRowScores = [];
        $hitCounts = [];
        foreach ($recentDetails as $det) {
            $histUnitPrice = round(((float) $det->price) / ((float) $det->quantity), 2);
            $priceDiff = abs($histUnitPrice - $invoiceUnitPrice);
            if ($priceDiff <= 0.50 && isset($itemsById[$det->item_id])) {
                $itemId = (int) $det->item_id;
                $rowScore = 10.0;
                if ($priceDiff <= 0.03) {
                    $rowScore += 35.0;
                }
                if ($latestSupplierDate !== '' && (string) $det->date === $latestSupplierDate) {
                    $rowScore += 50.0;
                }
                if ($invoiceQty > 0 && abs(((float) $det->quantity) - $invoiceQty) <= max(1.0, $invoiceQty * 0.25)) {
                    $rowScore += 30.0;
                }
                $bestRowScores[$itemId] = max($bestRowScores[$itemId] ?? 0.0, $rowScore);
                $hitCounts[$itemId] = ($hitCounts[$itemId] ?? 0) + 1;
            }
        }

        if (empty($bestRowScores)) {
            return null;
        }

        $candidateScores = [];
        foreach ($bestRowScores as $itemId => $baseScore) {
            $candidateScores[$itemId] = $baseScore + (min(3, $hitCounts[$itemId]) * 3.0);
        }

        uksort($candidateScores, function (int $a, int $b) use ($candidateScores, $usedMatchedIds): int {
            $aUsed = isset($usedMatchedIds[$a]) ? 1 : 0;
            $bUsed = isset($usedMatchedIds[$b]) ? 1 : 0;
            if ($aUsed !== $bUsed) {
                return $aUsed <=> $bUsed;
            }

            return $candidateScores[$b] <=> $candidateScores[$a];
        });

        $bestItemId = (int) array_key_first($candidateScores);
        $matched = $itemsById[$bestItemId];

        return [
            'item_id' => $matched->id,
            'item_name' => $matched->item,
            'unit_name' => optional($matched->unit)->name ?? '',
            'confidence' => 76.0,
            'match_source' => 'supplier_price_history',
            'suggestions' => [[
                'id' => $matched->id,
                'name' => $matched->item,
                'unit' => optional($matched->unit)->name ?? '',
                'confidence' => 76.0,
            ]],
        ];
    }

    /**
     * تحويل الكمية وسعر الوحدة تلقائياً لتتناسب مع وحدة قياس الصنف المسجلة بالنظام إذا اختلفت وحدة الفاتورة.
     *
     * @param  Collection<int, InvoiceOcrAlias>|null  $learnedItemAliases
     * @return array{quantity: float, unit_price: float|null}
     */
    protected function convertQuantityToSystemUnit(
        items $matchedItem,
        float $qty,
        ?float $invoiceUnitPrice,
        float $totalInclTax,
        string $rawLine,
        string $itemTextPart,
        bool $hasTax,
        ?Collection $learnedItemAliases = null,
        ?int $supplierId = null
    ): array {
        $sysUnit = trim((string) optional($matchedItem->unit)->name);
        $sysName = (string) $matchedItem->item;
        $normSysName = InvoiceOcrAlias::normalizeText($sysName);
        $effectivePackPrice = $invoiceUnitPrice ?? ($qty > 0 ? round(($hasTax ? ($totalInclTax / 1.15) : $totalInclTax) / $qty, 2) : 0.0);

        // استثناء بطاطس 10*10: الكيس بالنظام يُعامل بنفس كمية الكرتون في الفاتورة (1:1)
        if (str_contains($normSysName, 'بطاطس')) {
            return [
                'quantity' => round($qty, 3),
                'unit_price' => $invoiceUnitPrice,
            ];
        }

        $aliasDescriptions = '';
        if ($learnedItemAliases !== null) {
            $itemAliases = $learnedItemAliases
                ->where('target_id', $matchedItem->id)
                ->filter(fn ($a) => $supplierId === null || $a->supplier_id === null || (int) $a->supplier_id === $supplierId)
                ->pluck('invoice_text')
                ->all();
            if (! empty($itemAliases)) {
                $aliasDescriptions = implode(' ', $itemAliases);
            }
        }

        $multiplier = 1.0;

        // 1) وحدة النظام "طبق" (مثل البيض) والفاتورة بالكرتون (12 طبق بالكرتون)
        if ($sysUnit === 'طبق' && $effectivePackPrice >= 75.0) {
            $multiplier = 12.0;
        } elseif (in_array($sysUnit, ['علبة', 'علبه'], true) && $effectivePackPrice >= 45.0) {
            // 2) وحدة النظام "علبة" والفاتورة بالكرتون (مثل ذرة حلوة 6*2850 -> 6 علب بالكرتون)
            $combinedDesc = $this->normalizeDigits($rawLine.' '.$itemTextPart.' '.$sysName.' '.$aliasDescriptions);
            if (preg_match('/(?<!\d)(\d{1,2})\s*[\*xX×]\s*\d{3,4}(?!\d)/u', $combinedDesc, $pm) && (int) $pm[1] >= 2 && (int) $pm[1] <= 48) {
                $multiplier = (float) ((int) $pm[1]);
            } elseif (str_contains($normSysName, 'ذره') && $effectivePackPrice >= 65.0) {
                $multiplier = 6.0;
            }
        } elseif (in_array($sysUnit, ['كيلو', 'كجم', 'كغ', 'كيلوغرام', 'كيلوجرام', 'ك'], true) && $effectivePackPrice >= 80.0) {
            // 3) وحدة النظام "كيلو/كجم" والفاتورة بالكرتون أو الكيس أو الشوال (مثل 5كيلو*2 حبة، سكر 50 ك، عين جمل 10 ك، مرقة 6*1ك، شوال حمص 15 ك)
            $combinedDesc = $this->normalizeDigits($rawLine.' '.$itemTextPart.' '.$sysName.' '.$aliasDescriptions);
            $hasBulkContainerWord = preg_match('/(?:كرتون|كوتون|موتون|كرنون|كزوه|كرون|عرتون|مرزتون|شوال|شول|كيس|كون)/u', $rawLine) === 1;
            $refKgPrice = (float) ($matchedItem->unit_price ?? 0);
            $latestDet = details::query()
                ->where('item_id', $matchedItem->id)
                ->where('quantity', '>', 0)
                ->where('price', '>', 0)
                ->orderByDesc('id')
                ->first(['price', 'quantity']);
            if ($latestDet && (float) $latestDet->quantity > 0) {
                $detUnitPrice = ((float) $latestDet->price) / ((float) $latestDet->quantity);
                if ($detUnitPrice > 0 && $detUnitPrice < 75.0) {
                    $refKgPrice = $detUnitPrice;
                }
            }

            if (preg_match('/(?<!\d)(\d{1,2})\s*(?:كيلو|كجم|ك)\s*[\*xX×]\s*(\d{1,2})\s*(?:حبه|حبة|ح|كيس|علبه|علبة)?/u', $combinedDesc, $km)) {
                $prodKg = ((int) $km[1]) * ((int) $km[2]);
                if ($prodKg >= 4 && $prodKg <= 60) {
                    $multiplier = (float) $prodKg;
                }
            } elseif (preg_match('/(?<!\d)(\d{1,2})\s*[\*xX×]\s*(\d{1,2})\s*(?:كيلو|كجم|ك)\b/u', $combinedDesc, $km2)) {
                $prodKg = ((int) $km2[1]) * ((int) $km2[2]);
                if ($prodKg >= 4 && $prodKg <= 60) {
                    $multiplier = (float) $prodKg;
                }
            } else {
                $descWithoutSizeNum = (string) preg_replace('/(?:مقاس|مكان|رقم)\s*(?:رقم\s*)?\d+/u', ' ', $combinedDesc);
                if (preg_match('/(?<!\d)(50|45|40|25|20|18|16|15|10)\s*(?:كيلو|كجم|ك)\b/u', $descWithoutSizeNum, $wm)) {
                    $bagWeight = (float) ((int) $wm[1]);
                    if ($refKgPrice <= 0 || $effectivePackPrice >= ($refKgPrice * $bagWeight * 0.55)) {
                        $multiplier = $bagWeight;
                    }
                } elseif ($hasBulkContainerWord && $refKgPrice > 0 && $effectivePackPrice >= ($refKgPrice * 4.5)) {
                    $ratio = $effectivePackPrice / $refKgPrice;
                    foreach ([6.0, 10.0, 12.0, 15.0, 20.0, 25.0, 50.0] as $stdWeight) {
                        if (abs($ratio - $stdWeight) / $stdWeight <= 0.16) {
                            $multiplier = $stdWeight;
                            break;
                        }
                    }
                }
            }
        }

        if ($multiplier > 1.0) {
            $convertedQty = round($qty * $multiplier, 3);
            $netSubtotal = $hasTax ? ($totalInclTax / 1.15) : $totalInclTax;
            $convertedUnitPrice = $convertedQty > 0 ? round($netSubtotal / $convertedQty, 2) : $invoiceUnitPrice;

            return [
                'quantity' => $convertedQty,
                'unit_price' => $convertedUnitPrice,
            ];
        }

        return [
            'quantity' => round($qty, 3),
            'unit_price' => $invoiceUnitPrice,
        ];
    }

    /**
     * @param  Collection<int, items>  $allItems
     * @param  Collection<int, InvoiceOcrAlias>  $learnedItemAliases
     * @return array<int, array<string, mixed>>
     */
    protected function fallbackScanTextForKnownItems(
        string $fullText,
        Collection $allItems,
        Collection $learnedItemAliases,
        ?int $supplierId
    ): array {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $fullText))));
        $found = [];
        $usedItemIds = [];

        foreach ($lines as $line) {
            if (mb_strlen($line, 'UTF-8') < 3) {
                continue;
            }
            $itemTextPart = $this->extractItemNameFromRow($line);
            $normLine = InvoiceOcrAlias::normalizeText($line);
            if ($this->isGibberishOrMetadataLine($line, $itemTextPart, $normLine)) {
                continue;
            }

            $match = InvoiceOcrAlias::matchBestItem($itemTextPart, $allItems, $learnedItemAliases, $supplierId);
            if ($match['item_id'] && $match['confidence'] >= 55.0 && ! isset($usedItemIds[$match['item_id']])) {
                $usedItemIds[$match['item_id']] = true;
                preg_match_all('/(?<!\d)\d+(?:[\.,]\d{1,4})?(?!\d)/u', $line, $m);
                $nums = array_values(array_filter(
                    array_map(fn ($v) => (float) str_replace(',', '.', $v), $m[0] ?? []),
                    fn ($n) => $n > 0 && $n < 100000
                ));
                $parsedNumbers = $this->resolveRowQuantitiesAndPrices($nums, $match['item_name'] ?? '', true, $line);
                if (($parsedNumbers['total_price'] ?? 0) <= 0) {
                    continue;
                }

                $found[] = [
                    'raw_name' => $itemTextPart,
                    'matched_item_id' => $match['item_id'],
                    'matched_item_name' => $match['item_name'],
                    'unit_name' => $match['unit_name'],
                    'confidence' => $match['confidence'],
                    'match_source' => $match['match_source'],
                    'suggestions' => $match['suggestions'] ?? [],
                    'quantity' => $parsedNumbers['quantity'] ?? 1,
                    'unit_price' => $parsedNumbers['unit_price'],
                    'total_price' => $parsedNumbers['total_price'] ?? 0,
                ];
            }
        }

        return $found;
    }

    protected function extractItemNameFromRow(string $line): string
    {
        // قطع السطر عند أول فاصل أعمدة جدول "|" أو قبل QTY/CASE أو قبل أول سعر عشري (مثل 67.00 أو 774.53) حتى لا تدخل رموز أعمدة الأرقام في اسم الصنف
        $nameSegment = preg_replace('/(?:QTY|QIY|OTY)\s*\/\s*CASE.*$/iu', '', $line);
        $nameSegment = trim((string) $nameSegment);

        if (preg_match('/^([^\|]+)\|/u', $nameSegment, $m)) {
            $candidateSeg = trim($m[1]);
            if (preg_match('/[\x{0621}-\x{064A}]{3,}|[a-zA-Z]{3,}/u', $candidateSeg)) {
                $nameSegment = $candidateSeg;
            }
        }
        if (preg_match('/^(.*?)(?<!\d)\d+\.\d{2}(?!\d)/u', $nameSegment, $m)) {
            $candidateSeg = trim($m[1]);
            if (preg_match('/[\x{0621}-\x{064A}]{3,}|[a-zA-Z]{3,}/u', $candidateSeg)) {
                $nameSegment = $candidateSeg;
            }
        }

        $cleaned = preg_replace('/^\s*\d{1,2}\s*[\-\.\)]\s*/u', '', $nameSegment);
        $cleaned = preg_replace('/(?<!\d)\d+[\.,]\d{1,4}(?!\d)/u', ' ', $cleaned);
        $cleaned = preg_replace('/(?:15\s*%|ر\.س|ريال|sar|sr)/iu', ' ', $cleaned);
        $cleaned = preg_replace('/\b\d{1,3}\/\d{1,2}\b/', ' ', $cleaned);

        $cleaned = preg_replace('/([\x{0621}-\x{064A}])(\d)/u', '$1 $2', $cleaned);
        $cleaned = preg_replace('/(\d)([\x{0621}-\x{064A}])/u', '$1 $2', $cleaned);

        $tokens = preg_split('/\s+/u', trim($cleaned));
        $keptTokens = [];
        $totalTokens = count($tokens);

        for ($i = 0; $i < $totalTokens; $i++) {
            $tok = $tokens[$i];
            $prevTok = $i > 0 ? $tokens[$i - 1] : '';
            $nextTok = ($i + 1 < $totalTokens) ? $tokens[$i + 1] : '';

            if (preg_match('/^\d+$/', $tok)) {
                $isPartOfDimension = in_array($prevTok, ['*', 'x', 'X', '×']) || in_array($nextTok, ['*', 'x', 'X', '×']);
                $isFollowedByUnit = preg_match('/^(?:لتر|كجم|كيلو|جرام|جم|ج|مل|ملم|g|gm|kg|ml|l)$/iu', $nextTok) === 1;
                $isTypicalChickenWeight = in_array((int) $tok, [800, 900, 1000, 1100, 1200, 1300, 1400, 1500]);

                if ($isPartOfDimension || $isFollowedByUnit || $isTypicalChickenWeight) {
                    $keptTokens[] = $tok;
                }

                continue;
            }

            // استبعاد الحروف المفردة العشوائية الناتجة عن فواصل أعمدة الجدول (مع عدم حذف رموز الأوزان مثل 1100G و 1300G و 500ML)
            $pureLetters = preg_replace('/[^\p{L}]/u', '', $tok);
            if (! preg_match('/\d/', $tok) && mb_strlen($pureLetters, 'UTF-8') === 1 && ! in_array($tok, ['*', 'x', 'X', '×'])) {
                continue;
            }

            $keptTokens[] = $tok;
        }

        $result = preg_replace('/^[\s\-:\|\/،,\.]+|[\s\-:\|\/،,\.]+$/u', '', implode(' ', $keptTokens));

        return $result !== '' ? $result : trim($nameSegment);
    }

    /**
     * @param  array<int, float>  $numbers
     * @return array{quantity: float|null, unit_price: float|null, total_price: float|null}
     */
    protected function resolveRowQuantitiesAndPrices(array $numbers, string $itemName, bool $hasTax, string $rawLine = ''): array
    {
        // معالجة خاصة ودقيقة لفواتير المراعي وفواتير الكرتون/القطعة (مثل: QTY/CASE:10  5/0  13.47  13.47  673.50  101.03  774.53)
        if ($rawLine !== '' && preg_match('/(?:QTY|QIY|OTY)\s*\/\s*CASE\s*[:\.\-]?\s*(\d{1,3})/i', $rawLine, $caseMatch)) {
            $qtyPerCase = (int) $caseMatch[1];
            $caseTotalQty = null;

            if (preg_match('/(?<!\d)(\d{1,3})\s*\/\s*(\d{1,2})(?!\d)/', $rawLine, $qtyPairMatch)) {
                $cases = (int) $qtyPairMatch[1];
                $loosePieces = (int) $qtyPairMatch[2];
                $caseTotalQty = ($cases * $qtyPerCase) + $loosePieces;
            }

            // استخراج الأرقام العشرية فقط من السطر (لاستبعاد أكواد الأصناف مثل 67950 وأوزان 1100G وعدد الكرتون 10)
            $normPriceLine = preg_replace('/(\d),(\d{3}\.\d{1,2})/', '$1$2', $rawLine);
            preg_match_all('/(?<!\d)\d+\.\d{2}(?!\d)/', (string) $normPriceLine, $decMatches);
            $decimalPrices = array_values(array_filter(
                array_map('floatval', $decMatches[0] ?? []),
                fn ($v) => $v > 0
            ));

            if (! empty($decimalPrices)) {
                $totalPrice = round(max($decimalPrices), 2);
                $bestUnit = null;

                // التحقق الرياضي من سعر القطعة مقابل الإجمالي والكمية (qty * unit * 1.15 ≈ total)
                if ($caseTotalQty !== null && $caseTotalQty > 0) {
                    foreach ($decimalPrices as $candPrice) {
                        if ($candPrice >= $totalPrice) {
                            continue;
                        }
                        $expectedWithTax = $caseTotalQty * $candPrice * 1.15;
                        $expectedNoTax = $caseTotalQty * $candPrice;
                        if (abs($expectedWithTax - $totalPrice) <= max(1.0, $totalPrice * 0.02)
                            || abs($expectedNoTax - $totalPrice) <= max(1.0, $totalPrice * 0.02)) {
                            $bestUnit = round($candPrice, 2);
                            break;
                        }
                    }

                    return [
                        'quantity' => round((float) $caseTotalQty, 3),
                        'unit_price' => $bestUnit ?? round($totalPrice / $caseTotalQty, 2),
                        'total_price' => $totalPrice,
                    ];
                }

                // إذا لم يُقرأ كسر (5/0) نحسب الكمية رياضياً من (الإجمالي قبل الضريبة ÷ سعر القطعة)
                $sortedDec = array_values(array_unique($decimalPrices));
                sort($sortedDec);
                foreach ($sortedDec as $candUnit) {
                    foreach ($sortedDec as $candSub) {
                        if ($candSub > $candUnit && abs(($candSub * 1.15) - $totalPrice) <= max(1.0, $totalPrice * 0.02)) {
                            $derivedQty = $candSub / $candUnit;
                            if ($derivedQty >= 1.0 && abs($derivedQty - round($derivedQty)) <= 0.05) {
                                return [
                                    'quantity' => round($derivedQty, 3),
                                    'unit_price' => round($candUnit, 2),
                                    'total_price' => $totalPrice,
                                ];
                            }
                        }
                    }
                }
            }
        }

        preg_match_all('/(?<!\d)\d+(?:\.\d+)?(?!\d)/', $itemName, $nameNumsMatch);
        $nameNumbers = array_map('floatval', $nameNumsMatch[0] ?? []);

        $remainingNumbers = $numbers;
        foreach ($nameNumbers as $nNum) {
            $pos = array_search($nNum, $remainingNumbers, false);
            if ($pos !== false && count($remainingNumbers) > 1) {
                array_splice($remainingNumbers, $pos, 1);
            }
        }

        if (count($remainingNumbers) >= 4) {
            $filtered = [];
            $removed15 = false;
            foreach ($remainingNumbers as $idx => $num) {
                if (! $removed15 && $idx > 0 && $idx < count($remainingNumbers) - 1 && (float) $num === 15.0) {
                    $removed15 = true;

                    continue;
                }
                $filtered[] = $num;
            }
            $remainingNumbers = $filtered;
        }

        if (count($remainingNumbers) >= 4 && $remainingNumbers[0] == (int) $remainingNumbers[0] && $remainingNumbers[0] <= 30) {
            $qCandidate = $remainingNumbers[1];
            $pCandidate = $remainingNumbers[2];
            $tCandidate = end($remainingNumbers);
            if ($qCandidate > 0 && $pCandidate > 0 && (abs(($qCandidate * $pCandidate) - $tCandidate) <= 2.5 || abs(($qCandidate * $pCandidate * 1.15) - $tCandidate) <= 3.5)) {
                array_shift($remainingNumbers);
            }
        }

        $remainingNumbers = array_values(array_filter($remainingNumbers, fn ($n) => $n > 0));
        $count = count($remainingNumbers);

        if ($count === 0) {
            return [
                'quantity' => null,
                'unit_price' => null,
                'total_price' => null,
            ];
        }

        if ($count === 1) {
            return [
                'quantity' => 1.0,
                'unit_price' => round($remainingNumbers[0], 2),
                'total_price' => round($remainingNumbers[0], 2),
            ];
        }

        if ($count === 2) {
            $first = $remainingNumbers[0];
            $second = $remainingNumbers[1];
            $total = max($first, $second);
            $qty = min($first, $second);

            return [
                'quantity' => round($qty, 3),
                'unit_price' => $qty > 0 ? round($total / $qty, 2) : round($total, 2),
                'total_price' => round($total, 2),
            ];
        }

        $maxNum = max($remainingNumbers);
        $bestQty = null;
        $bestUnitPrice = null;
        $bestTotal = round($maxNum, 2);

        $n = count($remainingNumbers);
        for ($i = 0; $i < $n; $i++) {
            for ($j = $i + 1; $j < $n; $j++) {
                $a = $remainingNumbers[$i];
                $b = $remainingNumbers[$j];
                $prod = $a * $b;
                $prodWithTax = $prod * 1.15;

                if (abs($prod - $maxNum) <= max(2.0, $maxNum * 0.04) || abs($prodWithTax - $maxNum) <= max(2.5, $maxNum * 0.04)) {
                    // التحقق مما إذا كانت ضريبة 15% لأحد الرقمين موجودة في نفس الصف (مثل 69.00 * 0.15 = 10.35 -> 69.00 هو سعر الوحدة)
                    $bHasUnitTaxMatch = false;
                    $aHasUnitTaxMatch = false;
                    foreach ($remainingNumbers as $otherNum) {
                        if (abs(($b * 0.15) - $otherNum) <= 0.15) {
                            $bHasUnitTaxMatch = true;
                        }
                        if (abs(($a * 0.15) - $otherNum) <= 0.15) {
                            $aHasUnitTaxMatch = true;
                        }
                    }

                    if ($bHasUnitTaxMatch && ! $aHasUnitTaxMatch) {
                        $bestQty = $a;
                        $bestUnitPrice = $b;
                    } elseif ($aHasUnitTaxMatch && ! $bHasUnitTaxMatch) {
                        $bestQty = $b;
                        $bestUnitPrice = $a;
                    } else {
                        // في جداول الفواتير العربية (من اليمين لليسار) يأتي عمود الكمية أولاً ثم سعر الوحدة ثانياً
                        $bestQty = $a;
                        $bestUnitPrice = $b;
                    }
                    break 2;
                }
            }
        }

        if ($bestQty === null) {
            $bestQty = $remainingNumbers[0];
            $bestUnitPrice = $bestQty > 0 ? round($bestTotal / $bestQty, 2) : $bestTotal;
        }

        return [
            'quantity' => round((float) $bestQty, 3),
            'unit_price' => round((float) $bestUnitPrice, 2),
            'total_price' => round((float) $bestTotal, 2),
        ];
    }
}
