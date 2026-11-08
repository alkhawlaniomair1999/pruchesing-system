<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\inventories;
use App\Models\items;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $items = items::whereDoesntHave('department', function ($query) {
            $query->where('id', 10)
                ->orWhere('name', 'like', '%مصروفات%');
        })->get();
        $branches = Branch::all();

        $inventory = collect();
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $searched = $request->hasAny(['date_from', 'date_to']);

        if ($searched && ($dateFrom || $dateTo)) {
            $query = inventories::query();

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

            $inventory = $query->orderBy('year', 'desc')->orderBy('month', 'desc')->get();
        }

        return view('inventory', compact('items', 'branches', 'inventory', 'dateFrom', 'dateTo', 'searched'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $inventory = new inventories;
        $inventory->item_id = $request->item_id;
        $inventory->branch_id = $request->branch_id;
        $inventory->month = $request->month;
        $inventory->year = $request->year;
        $inventory->last_inventory = $request->last_inventory;
        $inventory->save();

        return redirect()->back()->with('success', 'Inventory created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show()
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit()
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        $inventory = inventories::findOrFail($request->id);
        $inventory->item_id = $request->item_id;
        $inventory->branch_id = $request->branch_id;
        $inventory->month = $request->month;
        $inventory->year = $request->year;
        $inventory->last_inventory = $request->last_inventory;
        $inventory->save();

        return redirect()->back()->with('success', 'Inventory updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $inventory = inventories::findOrFail($id);
        $inventory->delete();

        return redirect()->back()->with('success', 'Inventory deleted successfully.');
    }
}
