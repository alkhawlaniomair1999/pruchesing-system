<?php

namespace App\Http\Controllers;

use App\Models\accounts;
use App\Models\Branch;
use App\Models\cashers;
use App\Models\Department;
use App\Models\details;
use App\Models\items;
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
                ->orderBy('department_id')
                ->orderBy('id')
                ->get();
            $departments = Department::with('items')->orderBy('sort_order')->get();
            $units = Unit::withCount('items')->orderBy('id')->get();
            $data1 = accounts::all();
            $casher = cashers::all();
            $suppliers = Suppliers::all();

            // جلب آخر فاتورة مدخلة لكل صنف لحساب سعر الوحدة قبل الضريبة (السعر قبل الضريبة / الكمية)
            $latestDetails = details::whereNotNull('quantity')
                ->where('quantity', '>', 0)
                ->orderBy('date', 'desc')
                ->orderBy('id', 'desc')
                ->get()
                ->unique('item_id');

            $lastUnitPrices = [];
            foreach ($latestDetails as $detail) {
                $lastUnitPrices[$detail->item_id] = round((float) $detail->price / (float) $detail->quantity, 2);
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
