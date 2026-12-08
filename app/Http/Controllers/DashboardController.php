<?php

namespace App\Http\Controllers;

use App\Models\accounts;
use App\Models\casher_procs;
use App\Models\details;
use App\Models\emps;
use App\Models\items;
use App\Models\Suppliers;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the executive financial dashboard.
     */
    public function index(): View
    {
        $yesterday = now()->subDay()->toDateString();
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();

        $totalCashBankBalance = (float) accounts::query()->sum('balance');
        $boxesBalance = (float) accounts::query()->where('type', 'box')->sum('balance');
        $banksBalance = (float) accounts::query()->where('type', 'bank')->sum('balance');
        $accountsCount = accounts::query()->count();

        $suppliersNetBalance = (float) Suppliers::query()->sum('balance');
        $activeSuppliersCount = Suppliers::query()->where('balance', '!=', 0)->count();

        $monthPurchasesTotal = (float) details::query()->whereBetween('date', [$monthStart, $monthEnd])->sum('total');
        $yesterdayPurchasesTotal = (float) details::query()->whereDate('date', $yesterday)->sum('total');

        $yesterdayCashierSales = (float) casher_procs::query()->whereDate('date', $yesterday)->sum('total');
        $monthCashierSales = (float) casher_procs::query()->whereBetween('date', [$monthStart, $monthEnd])->sum('total');

        $itemsCount = items::query()->count();
        $employeesCount = emps::query()->count();

        $recentOperations = details::query()
            ->with(['item', 'branch', 'cashAccount', 'creditSupplier'])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        return view('dashboard', compact(
            'yesterday',
            'totalCashBankBalance',
            'boxesBalance',
            'banksBalance',
            'accountsCount',
            'suppliersNetBalance',
            'activeSuppliersCount',
            'monthPurchasesTotal',
            'yesterdayPurchasesTotal',
            'yesterdayCashierSales',
            'monthCashierSales',
            'itemsCount',
            'employeesCount',
            'recentOperations'
        ));
    }
}
