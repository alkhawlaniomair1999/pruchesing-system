<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class SettlementDiscount extends Model
{
    /** @use HasFactory<\Database\Factories\SettlementDiscountFactory> */
    use HasFactory;

    protected $fillable = [
        'invoice_number',
        'supplier_id',
        'original_invoice_total',
        'discount_amount',
        'discount_date',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'original_invoice_total' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'discount_date' => 'date:Y-m-d',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Suppliers::class, 'supplier_id');
    }

    /**
     * تطبيق خصومات السداد تناسبياً على سجلات الفواتير في الذاكرة فقط (للتقارير وحساب نزل خلال المدة وأسعار الأصناف)
     * مع الحفاظ على القيمة الأصلية للفاتورة في جدول التسجيل اليومي (details).
     *
     * @param  Collection<int, details>  $records
     * @return Collection<int, details>
     */
    public static function applyDiscountsToDetailRecords(Collection $records): Collection
    {
        if ($records->isEmpty()) {
            return $records;
        }

        $invoiceNumbers = $records
            ->filter(fn ($d) => (float) $d->total > 0 && trim((string) $d->invoice_number) !== '')
            ->map(fn ($d) => trim((string) $d->invoice_number))
            ->unique()
            ->values();

        if ($invoiceNumbers->isEmpty()) {
            return $records;
        }

        $discountsByInvoice = self::query()
            ->whereIn('invoice_number', $invoiceNumbers)
            ->selectRaw('TRIM(invoice_number) as inv_no, SUM(discount_amount) as total_discount')
            ->groupBy('inv_no')
            ->pluck('total_discount', 'inv_no');

        if ($discountsByInvoice->isEmpty()) {
            return $records;
        }

        $discountedInvoiceNos = $discountsByInvoice->keys()->all();

        // جلب إجمالي الفاتورة الأصلي الكامل لكل رقم فاتورة مطبق عليها خصم لضمان التوزيع التناسبي الدقيق بين أصناف الفاتورة
        $allInvoiceDetails = details::query()
            ->whereIn('invoice_number', $discountedInvoiceNos)
            ->where('total', '>', 0)
            ->orderBy('id')
            ->get(['id', 'invoice_number', 'total']);

        $shareByDetailId = [];

        foreach ($allInvoiceDetails->groupBy(fn ($d) => trim((string) $d->invoice_number)) as $invNo => $invItems) {
            $discountAmount = round((float) ($discountsByInvoice[$invNo] ?? 0), 2);
            if ($discountAmount <= 0) {
                continue;
            }

            $invoiceOriginalSum = round((float) $invItems->sum('total'), 2);
            if ($invoiceOriginalSum <= 0) {
                continue;
            }

            $effectiveDiscount = min($discountAmount, $invoiceOriginalSum);
            $allocated = 0.0;
            $count = $invItems->count();

            foreach ($invItems->values() as $idx => $invDetail) {
                if ($idx === $count - 1) {
                    $share = round($effectiveDiscount - $allocated, 2);
                } else {
                    $share = round($effectiveDiscount * ((float) $invDetail->total / $invoiceOriginalSum), 2);
                    $allocated = round($allocated + $share, 2);
                }
                $shareByDetailId[$invDetail->id] = $share;
            }
        }

        foreach ($records as $record) {
            if (! isset($shareByDetailId[$record->id])) {
                continue;
            }

            $discountShare = $shareByDetailId[$record->id];
            if ($discountShare <= 0) {
                continue;
            }

            $record->original_total = round((float) $record->total, 2);
            $record->original_price = round((float) $record->price, 2);
            $record->discount_share = $discountShare;

            $newTotal = max(round((float) $record->total - $discountShare, 2), 0.0);
            $newPrice = $record->tax === 'True'
                ? round($newTotal / 1.15, 2)
                : $newTotal;

            $record->total = $newTotal;
            $record->price = $newPrice;
        }

        return $records;
    }

    /**
     * حساب مجموع مبالغ الأصناف قبل الضريبة (نزل خلال المدة بدون الضريبة) بعد تطبيق خصومات السداد على الفواتير.
     *
     * @param  Collection<int, details>  $records
     * @return Collection<int, float>
     */
    public static function sumDiscountedPricesByItem(Collection $records): Collection
    {
        $adjusted = self::applyDiscountsToDetailRecords($records);

        return $adjusted
            ->groupBy('item_id')
            ->map(fn ($group) => round((float) $group->sum('price'), 2));
    }

    /**
     * حساب مجموع مبالغ الأصناف شاملة الضريبة بعد تطبيق خصومات السداد على الفواتير.
     *
     * @param  Collection<int, details>  $records
     * @return Collection<int, float>
     */
    public static function sumDiscountedTotalsByItem(Collection $records): Collection
    {
        $adjusted = self::applyDiscountsToDetailRecords($records);

        return $adjusted
            ->groupBy('item_id')
            ->map(fn ($group) => round((float) $group->sum('total'), 2));
    }
}
