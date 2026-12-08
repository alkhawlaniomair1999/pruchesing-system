<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class inventories extends Model
{
    use HasFactory;

    protected $fillable = [
        'item_id',
        'branch_id',
        'month',
        'year',
        'entry_type',
        'quantity',
        'unit_price',
        'last_inventory',
        'updated_at',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'month' => 'integer',
            'year' => 'integer',
            'quantity' => 'decimal:3',
            'unit_price' => 'decimal:4',
            'last_inventory' => 'decimal:2',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(items::class, 'item_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    /**
     * جلب سعر الوحدة (قبل الضريبة، بعد خصم السداد) من آخر فاتورة نزلت لكل صنف حتى تاريخ محدد (أو آخر فاتورة على الإطلاق).
     *
     * @param  iterable<int, int>  $itemIds
     * @return array<int, array{unit_price: float, invoice_date: string|null, invoice_number: string|null}>
     */
    public static function getLatestInvoiceUnitPrices(iterable $itemIds, ?string $asOfDate = null): array
    {
        $ids = collect($itemIds)
            ->filter(fn ($id) => (int) $id > 0)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return [];
        }

        $query = details::query()
            ->whereIn('item_id', $ids)
            ->whereNotNull('quantity')
            ->where('quantity', '>', 0)
            ->where('price', '>', 0);

        if ($asOfDate !== null && $asOfDate !== '') {
            $query->whereDate('date', '<=', $asOfDate);
        }

        $candidates = $query
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get(['id', 'item_id', 'invoice_number', 'date', 'quantity', 'price', 'tax', 'total']);

        if ($candidates->isEmpty()) {
            return [];
        }

        $latestPerItem = $candidates->unique('item_id')->values();
        $discountedLatest = SettlementDiscount::applyDiscountsToDetailRecords($latestPerItem);

        $result = [];
        foreach ($discountedLatest as $detail) {
            $qty = (float) $detail->quantity;
            if ($qty <= 0) {
                continue;
            }

            $priceBeforeTax = abs((float) $detail->price);
            $unitPrice = round($priceBeforeTax / $qty, 4);

            $result[(int) $detail->item_id] = [
                'unit_price' => $unitPrice,
                'invoice_date' => $detail->date ? Carbon::parse($detail->date)->toDateString() : null,
                'invoice_number' => $detail->invoice_number ?: null,
            ];
        }

        return $result;
    }

    /**
     * حساب القيمة المالية الفعلية لكل سجل مخزون في المجموعة:
     * - سجلات المبلغ المباشر (entry_type = 'amount' مثل أكتوبر 2026) تُحتسب بقيمتها المباشرة.
     * - سجلات الكمية (entry_type = 'quantity') تُضرب كميتها في سعر الوحدة قبل الضريبة من آخر فاتورة للصنف حتى نهاية ذلك الشهر (أو السعر اليدوي إن لم تنزل له فاتورة بعد).
     *
     * @param  Collection<int, self>  $records
     * @return Collection<int, self>
     */
    public static function resolveCollectionMonetaryValues(Collection $records): Collection
    {
        if ($records->isEmpty()) {
            return $records;
        }

        $quantityRecords = $records->filter(fn (self $inv) => ($inv->entry_type ?? 'amount') === 'quantity');

        $itemDefaultPrices = $quantityRecords->isNotEmpty()
            ? items::whereIn('id', $quantityRecords->pluck('item_id')->unique())
                ->whereNotNull('unit_price')
                ->pluck('unit_price', 'id')
            : collect();

        $pricesByPeriod = [];
        foreach ($quantityRecords->groupBy(fn (self $inv) => $inv->year.'-'.str_pad((string) $inv->month, 2, '0', STR_PAD_LEFT)) as $periodKey => $group) {
            $first = $group->first();
            $cutoffDate = Carbon::create((int) $first->year, (int) $first->month, 1)
                ->endOfMonth()
                ->toDateString();

            $pricesByPeriod[$periodKey] = self::getLatestInvoiceUnitPrices(
                $group->pluck('item_id'),
                $cutoffDate
            );
        }

        foreach ($records as $record) {
            $entryType = $record->entry_type ?: 'amount';

            if ($entryType === 'amount') {
                $amount = round((float) ($record->last_inventory ?? 0), 2);
                $record->setAttribute('last_inventory', $amount);
                $record->setAttribute('resolved_unit_price', null);
                $record->setAttribute('price_source', 'direct_amount');
                $record->setAttribute('price_invoice_date', null);

                continue;
            }

            $periodKey = $record->year.'-'.str_pad((string) $record->month, 2, '0', STR_PAD_LEFT);
            $latestInfo = $pricesByPeriod[$periodKey][(int) $record->item_id] ?? null;
            $defaultItemPrice = isset($itemDefaultPrices[(int) $record->item_id])
                ? (float) $itemDefaultPrices[(int) $record->item_id]
                : 0.0;

            $resolvedUnitPrice = 0.0;
            $priceSource = 'missing';
            $priceInvoiceDate = null;

            if ($latestInfo !== null && $latestInfo['unit_price'] > 0) {
                $resolvedUnitPrice = (float) $latestInfo['unit_price'];
                $priceSource = 'last_invoice';
                $priceInvoiceDate = $latestInfo['invoice_date'];
            } elseif ($record->unit_price !== null && (float) $record->unit_price > 0) {
                $resolvedUnitPrice = (float) $record->unit_price;
                $priceSource = 'manual';
            } elseif ($defaultItemPrice > 0) {
                $resolvedUnitPrice = $defaultItemPrice;
                $priceSource = 'item_price';
            }

            $qty = (float) ($record->quantity ?? 0);
            $resolvedAmount = round($qty * $resolvedUnitPrice, 2);

            $record->setAttribute('last_inventory', $resolvedAmount);
            $record->setAttribute('resolved_unit_price', round($resolvedUnitPrice, 4));
            $record->setAttribute('price_source', $priceSource);
            $record->setAttribute('price_invoice_date', $priceInvoiceDate);
        }

        return $records;
    }

    /**
     * حساب مجموع القيم المالية للمخزون لكل صنف لشهر وسنة محددين (مع إمكانية التصفية بالفرع).
     *
     * @return Collection<int, float>
     */
    public static function sumMonetaryValuesByItem(int $year, int $month, ?int $branchId = null): Collection
    {
        $query = self::query()
            ->where('year', $year)
            ->where('month', $month);

        if ($branchId !== null && $branchId > 0) {
            $query->where('branch_id', $branchId);
        }

        $resolved = self::resolveCollectionMonetaryValues($query->get());

        return $resolved
            ->groupBy('item_id')
            ->map(fn (Collection $group) => round((float) $group->sum('last_inventory'), 2));
    }
}
