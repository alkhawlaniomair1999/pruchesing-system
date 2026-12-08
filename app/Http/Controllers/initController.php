<?php

namespace App\Http\Controllers;

use App\Models\accounts;
use App\Models\Branch;
use App\Models\cashers;
use App\Models\Department;
use App\Models\details;
use App\Models\items;
use App\Models\SettlementDiscount;
use App\Models\Suppliers;
use App\Models\Unit;
use Exception;

class initController extends Controller
{
    public function index()
    {
        try {
            $branchs = Branch::all();
            $data = items::with(['department', 'unit'])
                ->leftJoin('departments', 'departments.id', '=', 'items.department_id')
                ->select('items.*')
                ->orderByRaw('COALESCE(departments.sort_order, 9999) ASC')
                ->orderByRaw('COALESCE(items.department_id, 9999) ASC')
                ->orderBy('items.id')
                ->get();
            $departments = Department::with('items')->orderBy('sort_order')->get();
            $units = Unit::withCount('items')->orderBy('id')->get();
            $data1 = accounts::all();
            $casher = cashers::all();
            $suppliers = Suppliers::all();

            // جلب آخر فاتورة مدخلة لكل صنف لحساب سعر الوحدة قبل الضريبة (السعر قبل الضريبة / الكمية) بعد خصم السداد إن وجد
            $latestDetails = SettlementDiscount::applyDiscountsToDetailRecords(
                details::whereNotNull('quantity')
                    ->where('quantity', '>', 0)
                    ->where('total', '>', 0)
                    ->orderBy('date', 'desc')
                    ->orderBy('id', 'desc')
                    ->get()
                    ->unique('item_id')
                    ->values()
            );

            $lastUnitPrices = [];
            foreach ($latestDetails as $detail) {
                $lastUnitPrices[$detail->item_id] = round((float) $detail->price / (float) $detail->quantity, 2);
            }
            foreach ($data as $itemRecord) {
                if (! isset($lastUnitPrices[$itemRecord->id]) && $itemRecord->unit_price !== null && (float) $itemRecord->unit_price > 0) {
                    $lastUnitPrices[$itemRecord->id] = round((float) $itemRecord->unit_price, 2);
                }
            }

            return view('init', [
                'data' => $data,
                'departments' => $departments,
                'units' => $units,
                'data1' => $data1,
                'branchs' => $branchs,
                'casher' => $casher,
                'suppliers' => $suppliers,
                'lastUnitPrices' => $lastUnitPrices,
            ]);
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'حدث خطأ أثناء جلب البيانات.');
        }
    }
}
