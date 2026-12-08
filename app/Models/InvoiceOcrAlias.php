<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class InvoiceOcrAlias extends Model
{
    /** @use HasFactory<\Database\Factories\InvoiceOcrAliasFactory> */
    use HasFactory;

    protected $fillable = [
        'alias_type',
        'invoice_text',
        'normalized_text',
        'target_id',
        'supplier_id',
        'usage_count',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'target_id' => 'integer',
            'supplier_id' => 'integer',
            'usage_count' => 'integer',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(items::class, 'target_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Suppliers::class, 'target_id');
    }

    public function linkedSupplier(): BelongsTo
    {
        return $this->belongsTo(Suppliers::class, 'supplier_id');
    }

    /**
     * توحيد النصوص العربية والإنجليزية والأرقام للمقارنة والبحث الذكي.
     */
    public static function normalizeText(?string $text): string
    {
        $text = (string) $text;

        // تحويل الأرقام العربية/الفارسية إلى أرقام قياسية
        $arabicDigits = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $latinDigits = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $text = str_replace($arabicDigits, $latinDigits, $text);

        $text = mb_strtolower($text, 'UTF-8');

        // إزالة التشكيل والتطويل
        $text = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $text);

        // توحيد الهمزات والتاء المربوطة والألف المقصورة
        $text = preg_replace('/[أإآ]/u', 'ا', $text);
        $text = preg_replace('/ة/u', 'ه', $text);
        $text = preg_replace('/ى/u', 'ي', $text);
        $text = preg_replace('/ؤ/u', 'و', $text);
        $text = preg_replace('/ئ/u', 'ي', $text);

        // دمج الحروف العربية المكررة متتالياً نتيجة أخطاء الـ OCR (مثل "أريشش" -> "اريش")
        $text = preg_replace('/([\x{0621}-\x{064A}])\1+/u', '$1', $text);

        // استبدال الرموز بمسافات
        $text = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $text);
        $text = trim(preg_replace('/\s+/u', ' ', $text));

        return $text;
    }

    /**
     * تحويل النص العربي إلى "الرسم الهيكلي بدون نقاط" لمقاومة أخطاء الـ OCR في الصور الضبابية أو السيئة
     * (حيث تختلط الحروف المتشابهة في الرسم مثل: ج/ح/خ، د/ذ، ر/ز، س/ش، ص/ض، ط/ظ، ع/غ، ف/ق، ب/ت/ث/ن).
     */
    public static function toArabicSkeleton(?string $normText): string
    {
        $normText = (string) $normText;
        $from = ['ج', 'خ', 'ذ', 'ز', 'ش', 'ض', 'ظ', 'غ', 'ق', 'ت', 'ث', 'ن'];
        $to = ['ح', 'ح', 'د', 'ر', 'س', 'ص', 'ط', 'ع', 'ف', 'ب', 'ب', 'ب'];

        return str_replace($from, $to, $normText);
    }

    /**
     * تسجيل أو تحديث مسمى متعلم جديد (صنف أو مورد) لزيادة دقة التعرف في الفواتير القادمة.
     */
    public static function learnMapping(string $aliasType, string $invoiceText, int $targetId, ?int $supplierId = null): ?self
    {
        $rawText = trim($invoiceText);
        $normalized = self::normalizeText($rawText);

        if ($normalized === '' || mb_strlen($normalized, 'UTF-8') < 2 || $targetId <= 0) {
            return null;
        }

        $existing = self::query()
            ->where('alias_type', $aliasType)
            ->where('normalized_text', $normalized)
            ->when($supplierId, fn ($q) => $q->orderByRaw('CASE WHEN supplier_id = ? THEN 0 ELSE 1 END', [$supplierId]))
            ->first();

        if ($existing) {
            $existing->update([
                'target_id' => $targetId,
                'invoice_text' => mb_substr($rawText, 0, 250, 'UTF-8'),
                'supplier_id' => $supplierId ?: $existing->supplier_id,
                'usage_count' => $existing->usage_count + 1,
            ]);

            return $existing;
        }

        return self::create([
            'alias_type' => $aliasType,
            'invoice_text' => mb_substr($rawText, 0, 250, 'UTF-8'),
            'normalized_text' => mb_substr($normalized, 0, 250, 'UTF-8'),
            'target_id' => $targetId,
            'supplier_id' => $supplierId,
            'usage_count' => 1,
        ]);
    }

    /**
     * توحيد المصطلحات ثنائية اللغة (العربية والإنجليزية) وأوزان الأصناف (مثل 1100G <-> 1100ج و WC <-> دجاج).
     */
    public static function normalizeBilingualProductText(string $normText): string
    {
        // إصلاح خطأ OCR شائع بقراءة الصفر كحرف O داخل أوزان الأصناف (مثل 110OG -> 1100g و 130OG -> 1300g)
        $text = preg_replace_callback('/(?<=\d)[oO]+(?=\d|(?:g|gm|gr|kg|ml|l|ج|جم)\b)/iu', fn ($m) => str_repeat('0', strlen($m[0])), $normText);

        // فصل الأرقام الملتصقة بوحدات الوزن مثل 1100g أو 1100ج أو 1300-1400ج -> 1100 / 1300 1400
        $text = preg_replace('/(\d+)(?:g|gm|gr|kg|ml|ltr|l|ج|جم|جرام|ك|كجم|لتر)\b/iu', '$1', (string) $text);
        $text = preg_replace('/(\d)([\p{L}])/u', '$1 $2', (string) $text);
        $text = preg_replace('/([\p{L}])(\d)/u', '$1 $2', (string) $text);

        $replacements = [
            '/\b(?:دجاجه|لجاجه|حجاجه|دحاحه|دحاح)\b/u' => 'دجاج',
            '/\b(?:whole\s*chicken|chicken|wc)\b/i' => 'دجاج',
            '/\b(?:breast|fillet|فليه)\b/iu' => 'فيليه صدور',
            '/\b(?:fresh\s*milk|milk)\b/i' => 'حليب',
            '/\b(?:laban)\b/i' => 'لبن',
            '/\b(?:labneh|labnah)\b/i' => 'لبنه',
            '/\b(?:yogurt|yoghurt)\b/i' => 'زبادي',
            '/\b(?:butter)\b/i' => 'زبده',
            '/\b(?:cooking\s*cream|cream)\b/i' => 'كريمه طبخ',
            '/\b(?:mozzarella)\b/i' => 'جبن موزريلا',
            '/\b(?:cheddar)\b/i' => 'جبن شيدر',
            '/\b(?:cheese)\b/i' => 'جبن',
            '/\b(?:fr|bp|fs|g|gm|gr|ج|جم|جرام)\b/iu' => '',
        ];

        $text = preg_replace(array_keys($replacements), array_values($replacements), (string) $text);

        return trim((string) preg_replace('/\s+/u', ' ', (string) $text));
    }

    /**
     * حساب درجة التشابه بين نصين مهيئين (0 إلى 100) بالجمع بين:
     * 1) التطابق المباشر وتطابق الكلمات والمصطلحات ثنائية اللغة
     * 2) تطابق الرسم الهيكلي العربي بدون نقاط (لمعالجة الصور الضبابية والرديئة)
     * 3) مطابقة أوزان/مقاسات الأصناف الرقمية بدقة (مثل 1100 مقابل 1300-1400)
     */
    public static function calculateSimilarityScore(string $normQuery, string $normCandidate): float
    {
        if ($normQuery === '' || $normCandidate === '') {
            return 0.0;
        }

        if ($normQuery === $normCandidate) {
            return 100.0;
        }

        $directScore = self::computeCoreSimilarity($normQuery, $normCandidate);

        $biQuery = self::normalizeBilingualProductText($normQuery);
        $biCandidate = self::normalizeBilingualProductText($normCandidate);
        $bilingualScore = ($biQuery !== '' && $biCandidate !== '')
            ? self::computeCoreSimilarity($biQuery, $biCandidate)
            : 0.0;

        // حساب التشابه باستخدام الرسم الهيكلي بدون نقاط لمعالجة الصور السيئة التي تضيع فيها النقاط
        $skelQuery = self::toArabicSkeleton($biQuery !== '' ? $biQuery : $normQuery);
        $skelCandidate = self::toArabicSkeleton($biCandidate !== '' ? $biCandidate : $normCandidate);
        $skeletonScore = self::computeCoreSimilarity($skelQuery, $skelCandidate) * 0.92;

        $score = max($directScore, $bilingualScore, $skeletonScore);

        // مطابقة/تعارض الأرقام المميزة للأوزان والمقاسات (100 إلى 5000 مثل 1100 و 1300 و 1400)
        preg_match_all('/(?<!\d)(\d{3,4})(?!\d)/', $biQuery, $qNumsM);
        preg_match_all('/(?<!\d)(\d{3,4})(?!\d)/', $biCandidate, $cNumsM);
        $qWeights = array_values(array_unique(array_filter(array_map('intval', $qNumsM[1] ?? []), fn ($n) => $n >= 100 && $n <= 5000)));
        $cWeights = array_values(array_unique(array_filter(array_map('intval', $cNumsM[1] ?? []), fn ($n) => $n >= 100 && $n <= 5000)));

        if (! empty($qWeights) && ! empty($cWeights)) {
            $sharedWeights = array_intersect($qWeights, $cWeights);
            if (! empty($sharedWeights)) {
                if ($score >= 40.0) {
                    // تعزيز نسبي يحافظ دائماً على ترتيب الأفضلية بين التطابق الكامل والتطابق الجزئي
                    $score = $score + ((100.0 - $score) * 0.35);
                }
            } else {
                $score = max(0.0, $score - 35.0);
            }
        }

        return round($score, 2);
    }

    protected static function computeCoreSimilarity(string $normQuery, string $normCandidate): float
    {
        if ($normQuery === $normCandidate) {
            return 100.0;
        }

        $stripAl = fn (string $w) => preg_replace('/^ال/u', '', $w);

        $qTokens = array_values(array_filter(explode(' ', $normQuery), fn ($w) => mb_strlen($w, 'UTF-8') >= 2 || is_numeric($w)));
        $cTokens = array_values(array_filter(explode(' ', $normCandidate), fn ($w) => mb_strlen($w, 'UTF-8') >= 2 || is_numeric($w)));

        $qRootTokens = array_map($stripAl, $qTokens);
        $cRootTokens = array_map($stripAl, $cTokens);

        if (! empty($qRootTokens) && implode(' ', $qRootTokens) === implode(' ', $cRootTokens)) {
            return 97.0;
        }

        // احتواء مباشر
        $containmentBonus = 0.0;
        if (str_contains($normQuery, $normCandidate) || str_contains($normCandidate, $normQuery)) {
            $minLen = min(mb_strlen($normQuery, 'UTF-8'), mb_strlen($normCandidate, 'UTF-8'));
            $maxLen = max(mb_strlen($normQuery, 'UTF-8'), mb_strlen($normCandidate, 'UTF-8'));
            if ($minLen >= 3) {
                $containmentBonus = 70.0 + (24.0 * ($minLen / max($maxLen, 1)));
            }
        }

        // نسبة تطابق الكلمات (Token Overlap)
        $matchedTokensScore = 0.0;
        if (! empty($qRootTokens) && ! empty($cRootTokens)) {
            $matchedCount = 0.0;
            foreach ($cRootTokens as $cWord) {
                $bestWordMatch = 0.0;
                foreach ($qRootTokens as $qWord) {
                    if ($cWord === $qWord) {
                        $bestWordMatch = 1.0;
                        break;
                    }
                    $cLen = mb_strlen($cWord, 'UTF-8');
                    $qLen = mb_strlen($qWord, 'UTF-8');
                    if ($cLen >= 3 && $qLen >= 3) {
                        if (str_contains($qWord, $cWord) || str_contains($cWord, $qWord)) {
                            $ratio = min($cLen, $qLen) / max($cLen, $qLen);
                            if (min($cLen, $qLen) >= 3 && $ratio >= 0.65) {
                                $bestWordMatch = max($bestWordMatch, 0.85 * $ratio + 0.14);
                            }
                        } else {
                            similar_text($cWord, $qWord, $pct);
                            if ($pct >= 66) {
                                $bestWordMatch = max($bestWordMatch, $pct / 100.0);
                            }
                        }
                    }
                }
                $matchedCount += $bestWordMatch;
            }

            $coverageCandidate = $matchedCount / count($cRootTokens);
            $coverageQuery = $matchedCount / count($qRootTokens);
            // إعطاء وزن أعلى لتغطية كلمات صنف النظام لأن الفاتورة غالباً تحتوي على كلمات إضافية مثل بلد المنشأ أو الوحدة
            $weightCandidate = ($coverageCandidate >= 0.65 && count($cRootTokens) >= 2) ? 0.86 : 0.72;
            $matchedTokensScore = (($coverageCandidate * $weightCandidate) + ($coverageQuery * (1.0 - $weightCandidate))) * 96.0;
        }

        similar_text(implode(' ', $qRootTokens), implode(' ', $cRootTokens), $charPct);

        return max($containmentBonus, $matchedTokensScore, $charPct * 0.88);
    }

    /**
     * مطابقة نص صنف مقروء من الفاتورة مع أفضل صنف في النظام + إرجاع أعلى 3 اقتراحات بديلة للاختيار السريع بنقرة واحدة.
     *
     * @param  Collection<int, items>  $allItems
     * @param  Collection<int, self>  $learnedItemAliases
     * @return array{item_id: int|null, item_name: string|null, unit_name: string|null, confidence: float, match_source: string, suggestions: array<int, array<string, mixed>>}
     */
    public static function matchBestItem(string $rawInvoiceItemText, Collection $allItems, Collection $learnedItemAliases, ?int $supplierId = null): array
    {
        $normQuery = self::normalizeText($rawInvoiceItemText);
        if ($normQuery === '') {
            return [
                'item_id' => null,
                'item_name' => null,
                'unit_name' => null,
                'confidence' => 0.0,
                'match_source' => 'none',
                'suggestions' => [],
            ];
        }

        $itemsById = $allItems->keyBy('id');

        // المرحلة 1: البحث عن تطابق تام في قاموس التعلم الذكي
        $exactAlias = $learnedItemAliases
            ->where('normalized_text', $normQuery)
            ->sortByDesc(fn ($a) => (($supplierId && $a->supplier_id === $supplierId) ? 1000 : 0) + $a->usage_count)
            ->first();

        if ($exactAlias && isset($itemsById[$exactAlias->target_id])) {
            $matchedItem = $itemsById[$exactAlias->target_id];

            return [
                'item_id' => $matchedItem->id,
                'item_name' => $matchedItem->item,
                'unit_name' => $matchedItem->unit->name ?? '',
                'confidence' => 100.0,
                'match_source' => 'learned_exact',
                'suggestions' => [
                    [
                        'item_id' => $matchedItem->id,
                        'item_name' => $matchedItem->item,
                        'score' => 100.0,
                    ],
                ],
            ];
        }

        // المرحلة 2: البحث عن تطابق تام مع اسم الصنف الرسمي في النظام
        foreach ($allItems as $sysItem) {
            if (self::normalizeText($sysItem->item) === $normQuery) {
                return [
                    'item_id' => $sysItem->id,
                    'item_name' => $sysItem->item,
                    'unit_name' => $sysItem->unit->name ?? '',
                    'confidence' => 100.0,
                    'match_source' => 'system_exact',
                    'suggestions' => [
                        [
                            'item_id' => $sysItem->id,
                            'item_name' => $sysItem->item,
                            'score' => 100.0,
                        ],
                    ],
                ];
            }
        }

        // المرحلة 3: تقييم جميع الأصناف في قاموس التعلم وأسماء النظام وترتيب أعلى المرشحين
        $scoresByItemId = [];
        $sourceByItemId = [];

        foreach ($learnedItemAliases as $alias) {
            if (! isset($itemsById[$alias->target_id])) {
                continue;
            }
            $score = self::calculateSimilarityScore($normQuery, $alias->normalized_text);
            if ($score >= 70.0) {
                // إعطاء أفضلية لقاموس التعلم الذكي الذي درّبه المستخدم عند التطابق القوي
                $score = min($score + 3.0, 99.5);
            }
            if ($supplierId && $alias->supplier_id === $supplierId && $score >= 45) {
                $score = min($score + 8.0, 99.8);
            }
            $tid = $alias->target_id;
            if (! isset($scoresByItemId[$tid]) || $score > $scoresByItemId[$tid]) {
                $scoresByItemId[$tid] = $score;
                $sourceByItemId[$tid] = 'learned_fuzzy';
            }
        }

        foreach ($allItems as $sysItem) {
            $sysNorm = self::normalizeText($sysItem->item);
            $score = self::calculateSimilarityScore($normQuery, $sysNorm);
            $tid = $sysItem->id;
            if (! isset($scoresByItemId[$tid]) || $score > $scoresByItemId[$tid]) {
                $scoresByItemId[$tid] = $score;
                $sourceByItemId[$tid] = 'system_fuzzy';
            }
        }

        arsort($scoresByItemId);

        $suggestions = [];
        foreach (array_slice($scoresByItemId, 0, 3, true) as $candId => $candScore) {
            if ($candScore >= 28.0 && isset($itemsById[$candId])) {
                $suggestions[] = [
                    'item_id' => $candId,
                    'item_name' => $itemsById[$candId]->item,
                    'score' => round($candScore, 1),
                ];
            }
        }

        $topItemId = array_key_first($scoresByItemId);
        $topScore = $topItemId ? ($scoresByItemId[$topItemId] ?? 0.0) : 0.0;

        if ($topItemId && $topScore >= 34.0 && isset($itemsById[$topItemId])) {
            $bestItem = $itemsById[$topItemId];

            return [
                'item_id' => $bestItem->id,
                'item_name' => $bestItem->item,
                'unit_name' => $bestItem->unit->name ?? '',
                'confidence' => round($topScore, 1),
                'match_source' => $sourceByItemId[$topItemId] ?? 'system_fuzzy',
                'suggestions' => $suggestions,
            ];
        }

        return [
            'item_id' => null,
            'item_name' => null,
            'unit_name' => null,
            'confidence' => 0.0,
            'match_source' => 'none',
            'suggestions' => $suggestions,
        ];
    }
}
