<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInventoryRequest;
use App\Http\Requests\UpdateInventoryRequest;
use App\Models\Branch;
use App\Models\inventories;
use App\Models\items;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InventoryController extends Controller
{
    /**
     * عرض شاشة إدخال وإدارة مخزون آخر المدة مع جلب أسعار آخر فاتورة قبل الضريبة لكل صنف.
     */
    public function index(Request $request): View
    {
        $items = items::with('unit')
            ->whereDoesntHave('department', function ($query) {
                $query->whereIn('id', [10, 29])
                    ->orWhere('name', 'like', '%مصروفات%')
                    ->orWhere('name', 'like', '%مسحوبات%')
                    ->orWhere('name', 'like', '%مستحقة%');
            })
            ->orderBy('id')
            ->get();

        $branches = Branch::orderBy('id')->get();
        $latestUnitPrices = inventories::getLatestInvoiceUnitPrices($items->pluck('id'));
        foreach ($items as $itemModel) {
            if (! isset($latestUnitPrices[$itemModel->id]) && $itemModel->unit_price !== null && (float) $itemModel->unit_price > 0) {
                $latestUnitPrices[$itemModel->id] = [
                    'unit_price' => round((float) $itemModel->unit_price, 4),
                    'invoice_date' => null,
                    'invoice_number' => null,
                    'source' => 'item_price',
                ];
            }
        }

        $inventory = collect();
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $searched = $request->hasAny(['date_from', 'date_to']);

        if ($searched && ($dateFrom || $dateTo)) {
            $query = inventories::with(['item.unit', 'branch']);

            if ($dateFrom) {
                $fromYear = (int) date('Y', strtotime($dateFrom));
                $fromMonth = (int) date('m', strtotime($dateFrom));
                $fromVal = ($fromYear * 100) + $fromMonth;
                $query->whereRaw('(year * 100 + month) >= ?', [$fromVal]);
            }

            if ($dateTo) {
                $toYear = (int) date('Y', strtotime($dateTo));
                $toMonth = (int) date('m', strtotime($dateTo));
                $toVal = ($toYear * 100) + $toMonth;
                $query->whereRaw('(year * 100 + month) <= ?', [$toVal]);
            }

            $inventory = inventories::resolveCollectionMonetaryValues(
                $query->orderBy('year', 'desc')->orderBy('month', 'desc')->orderBy('id', 'desc')->get()
            );
        }

        return view('inventory', compact('items', 'branches', 'inventory', 'dateFrom', 'dateTo', 'searched', 'latestUnitPrices'));
    }

    /**
     * حفظ سجل أو عدة سجلات لمخزون آخر المدة (بالكمية × سعر آخر فاتورة قبل الضريبة، أو كمبلغ مباشر).
     */
    public function store(StoreInventoryRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $branchId = (int) $validated['branch_id'];
        $month = (int) $validated['month'];
        $year = (int) $validated['year'];

        $rowsToSave = [];
        if (isset($validated['items']) && is_array($validated['items'])) {
            foreach ($validated['items'] as $row) {
                $rowsToSave[] = [
                    'item_id' => (int) $row['item_id'],
                    'branch_id' => $branchId,
                    'month' => $month,
                    'year' => $year,
                    'entry_type' => $row['entry_type'] ?? 'quantity',
                    'quantity' => $row['quantity'] ?? null,
                    'unit_price' => $row['unit_price'] ?? null,
                    'last_inventory' => $row['last_inventory'] ?? null,
                ];
            }
        } else {
            $rowsToSave[] = [
                'item_id' => (int) $validated['item_id'],
                'branch_id' => $branchId,
                'month' => $month,
                'year' => $year,
                'entry_type' => $validated['entry_type'] ?? 'quantity',
                'quantity' => $validated['quantity'] ?? null,
                'unit_price' => $validated['unit_price'] ?? null,
                'last_inventory' => $validated['last_inventory'] ?? null,
            ];
        }

        $itemIds = array_values(array_unique(array_column($rowsToSave, 'item_id')));
        $cutoffDate = Carbon::create($year, $month, 1)->endOfMonth()->toDateString();
        $latestPrices = inventories::getLatestInvoiceUnitPrices($itemIds, $cutoffDate);
        $itemDefaultPrices = items::whereIn('id', $itemIds)->pluck('unit_price', 'id')->all();

        DB::transaction(function () use ($rowsToSave, $latestPrices, $itemDefaultPrices): void {
            foreach ($rowsToSave as $rowData) {
                $inventory = new inventories;
                $this->fillInventoryAttributes(
                    $inventory,
                    $rowData,
                    (string) ($rowData['entry_type'] ?? 'quantity'),
                    $latestPrices,
                    $itemDefaultPrices
                );
                $inventory->save();
            }
        });

        $savedCount = count($rowsToSave);
        $message = $savedCount > 1
            ? "تم إضافة مخزون آخر المدة لعدد {$savedCount} أصناف بنجاح."
            : 'تم إضافة مخزون آخر المدة بنجاح.';

        return redirect()->back()->with('success', $message);
    }

    /**
     * تعديل سجل مخزون آخر المدة.
     */
    public function update(UpdateInventoryRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $entryType = $validated['entry_type'] ?? 'quantity';

        $inventory = inventories::findOrFail((int) $validated['id']);
        $this->fillInventoryAttributes($inventory, $validated, $entryType);
        $inventory->save();

        return redirect()->back()->with('success', 'تم تحديث سجل المخزون بنجاح.');
    }

    /**
     * حذف سجل مخزون آخر المدة.
     */
    public function destroy(int $id): RedirectResponse
    {
        $inventory = inventories::findOrFail($id);
        $inventory->delete();

        return redirect()->back()->with('success', 'تم حذف سجل المخزون بنجاح.');
    }

    /**
     * تعبئة حقول سجل المخزون واحتساب القيمة التقديرية بناءً على آخر فاتورة قبل الضريبة أو السعر اليدوي.
     *
     * @param  array<string, mixed>  $validated
     * @param  array<int, array<string, mixed>>|null  $preloadedLatestPrices
     * @param  array<int, mixed>|null  $preloadedDefaultPrices
     */
    protected function fillInventoryAttributes(
        inventories $inventory,
        array $validated,
        string $entryType,
        ?array $preloadedLatestPrices = null,
        ?array $preloadedDefaultPrices = null
    ): void {
        $itemId = (int) $validated['item_id'];
        $branchId = (int) $validated['branch_id'];
        $month = (int) $validated['month'];
        $year = (int) $validated['year'];

        $inventory->item_id = $itemId;
        $inventory->branch_id = $branchId;
        $inventory->month = $month;
        $inventory->year = $year;
        $inventory->entry_type = $entryType;

        if ($entryType === 'amount') {
            $inventory->quantity = null;
            $inventory->unit_price = null;
            $inventory->last_inventory = round((float) ($validated['last_inventory'] ?? 0), 2);

            return;
        }

        $quantity = round((float) ($validated['quantity'] ?? 0), 3);
        $manualUnitPrice = isset($validated['unit_price']) && $validated['unit_price'] !== '' && $validated['unit_price'] !== null
            ? round((float) $validated['unit_price'], 4)
            : null;

        if ($preloadedLatestPrices !== null) {
            $latestPrices = $preloadedLatestPrices;
        } else {
            $cutoffDate = Carbon::create($year, $month, 1)->endOfMonth()->toDateString();
            $latestPrices = inventories::getLatestInvoiceUnitPrices([$itemId], $cutoffDate);
        }

        $itemDefaultPrice = $preloadedDefaultPrices !== null
            ? (float) ($preloadedDefaultPrices[$itemId] ?? 0)
            : (float) (items::whereKey($itemId)->value('unit_price') ?? 0);

        $effectiveUnitPrice = isset($latestPrices[$itemId]) && $latestPrices[$itemId]['unit_price'] > 0
            ? (float) $latestPrices[$itemId]['unit_price']
            : ($manualUnitPrice ?? $itemDefaultPrice);

        $inventory->quantity = $quantity;
        $inventory->unit_price = $manualUnitPrice;
        $inventory->last_inventory = round($quantity * $effectiveUnitPrice, 2);
    }
}
