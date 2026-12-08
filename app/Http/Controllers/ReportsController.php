<?php

namespace App\Http\Controllers;

use App\Models\accounts;
use App\Models\AccountTransfer;
use App\Models\Branch;
use App\Models\casher_procs;
use App\Models\cashers;
use App\Models\Department;
use App\Models\details;
use App\Models\inventories;
use App\Models\items;
use App\Models\Payment;
use App\Models\SettlementDiscount;
use App\Models\Suppliers;
use App\Models\SupplyDetail;
use App\Models\SystemOperation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Mpdf\Mpdf;

class ReportsController extends Controller
{
    public function index()
    {
        $cashers = cashers::all();
        $branches = Branch::all();
        $suppliers = Suppliers::all();
        $departments = Department::orderBy('sort_order')->get();
        $accounts = accounts::with('branch')->orderBy('type')->orderBy('id')->get();

        return view('month_report', [
            'cashers' => $cashers,
            'branches' => $branches,
            'suppliers' => $suppliers,
            'departments' => $departments,
            'accounts' => $accounts,
        ]);
    }

    /**
     * تقرير تفصيلي للتسجيل اليومي يعرض كل البيانات المدخلة خلال فترة محددة.
     */
    public function details_report(Request $request)
    {
        if (! $request->isMethod('post') && ! $request->has('date_from')) {
            return redirect()->route('reports.index');
        }

        $request->validate([
            'date_from' => 'required|date',
            'date_to' => 'required|date',
            'branch_id' => 'nullable|exists:branches,id',
            'department_id' => 'nullable|exists:departments,id',
            'payment_method' => 'nullable|in:cash,credit',
        ]);

        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        if ($dateFrom > $dateTo) {
            $temp = $dateFrom;
            $dateFrom = $dateTo;
            $dateTo = $temp;
        }

        $query = details::with(['item.unit', 'item.department', 'branch', 'cashAccount', 'creditSupplier', 'taxSupplier'])
            ->whereDate('date', '>=', $dateFrom)
            ->whereDate('date', '<=', $dateTo);

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->input('branch_id'));
        }

        if ($request->filled('department_id')) {
            $departmentId = $request->input('department_id');
            $query->whereHas('item', function ($itemQuery) use ($departmentId) {
                $itemQuery->where('department_id', $departmentId);
            });
        }

        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->input('payment_method'));
        }

        $records = SettlementDiscount::applyDiscountsToDetailRecords(
            $query->orderBy('date')->orderBy('id')->get()
        );

        $reportRows = $records->map(function ($d) {
            $total = round((float) $d->total, 2);
            $priceBeforeTax = round((float) $d->price, 2);
            $taxAmount = round($total - $priceBeforeTax, 2);
            $quantity = $d->quantity !== null ? (float) $d->quantity : null;
            $unitPrice = ($quantity !== null && $quantity != 0) ? round(abs($priceBeforeTax / $quantity), 2) : null;

            if ($d->payment_method === 'cash') {
                $accountName = (int) $d->account_id === details::CASHIER_ACCOUNT_ID
                    ? details::CASHIER_ACCOUNT_NAME
                    : ($d->cashAccount->account ?? '-');
            } else {
                $accountName = $d->creditSupplier->supplier ?? '-';
            }

            return [
                'id' => $d->id,
                'date' => $d->date,
                'invoice_number' => $d->invoice_number ?: '-',
                'detail' => $d->detail ?: '-',
                'department' => $d->item->department->name ?? 'غير مصنف',
                'item' => $d->item->item ?? '-',
                'quantity' => $quantity,
                'unit' => $d->item->unit->name ?? '',
                'unit_price' => $unitPrice,
                'branch' => $d->branch->branch ?? '-',
                'payment_method' => $d->payment_method === 'cash' ? 'نقد' : 'آجل',
                'account' => $accountName,
                'has_tax' => $d->tax === 'True',
                'tax_supplier' => $d->taxSupplier->supplier ?? '-',
                'tax_supplier_number' => $d->taxSupplier->tax_number ?? '-',
                'price_before_tax' => $priceBeforeTax,
                'tax_amount' => $taxAmount,
                'total' => $total,
            ];
        });

        $totalBeforeTax = round($reportRows->sum('price_before_tax'), 2);
        $totalTax = round($reportRows->sum('tax_amount'), 2);
        $grandTotal = round($reportRows->sum('total'), 2);
        $cashTotal = round($reportRows->where('payment_method', 'نقد')->sum('total'), 2);
        $creditTotal = round($reportRows->where('payment_method', 'آجل')->sum('total'), 2);

        $selectedBranch = $request->filled('branch_id') ? Branch::find($request->input('branch_id')) : null;
        $selectedDepartment = $request->filled('department_id') ? Department::find($request->input('department_id')) : null;
        $selectedPaymentMethod = $request->input('payment_method');

        return view('details_report', compact(
            'reportRows',
            'dateFrom',
            'dateTo',
            'totalBeforeTax',
            'totalTax',
            'grandTotal',
            'cashTotal',
            'creditTotal',
            'selectedBranch',
            'selectedDepartment',
            'selectedPaymentMethod'
        ));
    }

    public function opreation_sys(Request $request)
    {
        $users = User::all();

        $opreations = collect();
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $searched = $request->hasAny(['date_from', 'date_to']);

        if ($searched && ($dateFrom || $dateTo)) {
            $query = SystemOperation::query();
            if ($dateFrom) {
                $query->whereDate('created_at', '>=', $dateFrom);
            }
            if ($dateTo) {
                $query->whereDate('created_at', '<=', $dateTo);
            }
            $opreations = $query->orderBy('created_at', 'desc')->get();
        }

        return view('opreatin_sys', compact('opreations', 'users', 'dateFrom', 'dateTo', 'searched'));
    }

    public function monthly(Request $request)
    {
        $month = $request->input('month');
        $year = $request->input('year');

        $details = SettlementDiscount::applyDiscountsToDetailRecords(
            details::whereYear('date', $year)->whereMonth('date', $month)->get()
        );
        $accounts = accounts::all();
        $branches = Branch::all();
        $items = items::with('department')->get();
        $departments = Department::with('items')->orderBy('sort_order')->get();

        return view('reports', [
            'accounts' => $accounts,
            'branches' => $branches,
            'details' => $details,
            'items' => $items,
            'departments' => $departments,
            'month' => $month,
            'year' => $year,
        ]);
    }

    public function monthly_tax(Request $request)
    {
        $month = $request->input('month');
        $year = $request->input('year');

        $details = SettlementDiscount::applyDiscountsToDetailRecords(
            details::whereYear('date', $year)->whereMonth('date', $month)->get()
        );
        $accounts = accounts::all();
        $branches = Branch::all();
        $items = items::with('department')->get();
        $departments = Department::with('items')->orderBy('sort_order')->get();

        return view('print.monthly_tax', [
            'accounts' => $accounts,
            'branches' => $branches,
            'details' => $details,
            'items' => $items,
            'departments' => $departments,
            'month' => $month,
            'year' => $year,
        ]);
    }

    public function casher(Request $request)
    {
        $casher = $request->input('casher');
        $month = $request->input('month');
        $year = $request->input('year');

        $c = cashers::where('id', $casher)->first();
        $casher_proc = casher_procs::whereYear('date', $year)->whereMonth('date', $month)->where('casher_id', $casher)->get();

        return view('casher_report', ['month' => $month, 'year' => $year, 'c' => $c, 'casher_proc' => $casher_proc]);
    }

    public function branch(Request $request)
    {
        $branchId = $request->input('branch');
        $month = $request->input('month');
        $year = $request->input('year');

        $operations = DB::table('casher_procs')
            ->select(
                DB::raw('DATE(casher_procs.date) as operation_date'),
                DB::raw('SUM(casher_procs.total) as total_sum'),
                DB::raw('SUM(casher_procs.cash) as cash_sum'),
                DB::raw('SUM(casher_procs.out) as out_sum'),
                DB::raw('SUM(casher_procs.bank) as bank_sum'),
                DB::raw('SUM(casher_procs.plus) as plus_sum')
            )
            ->join('cashers', 'casher_procs.casher_id', '=', 'cashers.id')
            ->join('branches', 'cashers.branch_id', '=', 'branches.id')
            ->where('branches.id', $branchId)
            ->whereYear('casher_procs.date', $year)
            ->whereMonth('casher_procs.date', $month)
            ->groupBy('operation_date')
            ->get();

        $branches = Branch::all();

        return view('branch_report', compact('operations', 'month', 'year', 'branches', 'branchId'));
    }

    public function total(Request $request)
    {
        $month = $request->input('month');
        $year = $request->input('year');

        $operations = casher_procs::select(
            DB::raw('DATE(date) as operation_date'),
            DB::raw('SUM(total) as total_sum'),
            DB::raw('SUM(cash) as cash_sum'),
            DB::raw('SUM(`out`) as out_sum'), // إضافة backticks حول out
            DB::raw('SUM(bank) as bank_sum'),
            DB::raw('SUM(plus) as plus_sum')
        )
            ->whereYear('date', $year)
            ->whereMonth('date', $month)
            ->groupBy('operation_date')
            ->get();

        return view('total_report', compact('operations', 'month', 'year'));
    }

    public function inventory(Request $request)
    {
        $request->validate([
            'month' => ['required', 'integer', 'min:1', 'max:12'],
            'year' => ['required', 'integer', 'min:2020', 'max:2100'],
            'branch_ids' => ['nullable', 'array'],
            'branch_ids.*' => ['integer', 'exists:branches,id'],
        ]);

        $month = (int) $request->input('month');
        $year = (int) $request->input('year');

        $prevMonth = $month === 1 ? 12 : $month - 1;
        $prevYear = $month === 1 ? $year - 1 : $year;

        $allBranches = Branch::orderBy('id')->get();
        $requestedBranchIds = collect($request->input('branch_ids', []))
            ->filter(fn ($id) => (int) $id > 0)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $branches = $requestedBranchIds->isNotEmpty()
            ? $allBranches->whereIn('id', $requestedBranchIds)->values()
            : $allBranches;

        $selectedBranchIds = $branches->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
        $isSingleBranch = $branches->count() === 1;

        $rawDetails = SettlementDiscount::applyDiscountsToDetailRecords(
            details::whereYear('date', $year)
                ->whereMonth('date', $month)
                ->whereIn('branch_id', $selectedBranchIds)
                ->get()
        );

        $details = $rawDetails
            ->groupBy(fn ($d) => $d->item_id.'_'.$d->branch_id)
            ->map(function ($group) {
                $first = $group->first();

                return (object) [
                    'item_id' => $first->item_id,
                    'branch_id' => $first->branch_id,
                    'total_sum' => round((float) $group->sum('price'), 2),
                ];
            })
            ->values();

        $inventories = inventories::resolveCollectionMonetaryValues(
            inventories::where('year', $year)
                ->where('month', $month)
                ->whereIn('branch_id', $selectedBranchIds)
                ->get()
        );
        $prevInventories = inventories::resolveCollectionMonetaryValues(
            inventories::where('year', $prevYear)
                ->where('month', $prevMonth)
                ->whereIn('branch_id', $selectedBranchIds)
                ->get()
        );

        $items = items::with(['unit', 'department'])
            ->leftJoin('departments', 'departments.id', '=', 'items.department_id')
            ->where(function ($query) {
                $query->whereNull('items.department_id')
                    ->orWhere(function ($q) {
                        $q->whereNotIn('departments.id', [10, 29])
                            ->where('departments.name', 'not like', '%مصروفات%')
                            ->where('departments.name', 'not like', '%مسحوبات%')
                            ->where('departments.name', 'not like', '%مستحقة%');
                    });
            })
            ->select('items.*')
            ->orderByRaw('COALESCE(departments.sort_order, 9999) ASC')
            ->orderByRaw('COALESCE(items.department_id, 9999) ASC')
            ->orderBy('items.id')
            ->get();

        return view('inventory_report', compact(
            'inventories',
            'prevInventories',
            'details',
            'month',
            'year',
            'branches',
            'allBranches',
            'selectedBranchIds',
            'isSingleBranch',
            'items'
        ));
    }

    // public function inventory(Request $request)
    // {
    //     $month = $request->input('month');
    //     $year  = $request->input('year');

    //     // جلب البيانات المطلوبة
    //     $details = DB::table('details')
    //         ->select('item_id', 'branch_id', DB::raw('SUM(total) as total_sum'))
    //         ->whereMonth('date', $month)
    //         ->whereYear('date', $year)
    //         ->groupBy('item_id', 'branch_id')
    //         ->get();

    //     $inventories = inventories::where('year', $year)->where('month', $month)->get();
    //     $branches    = Branch::all();
    //     $items       = items::all();

    //     // تحويل قالب Blade إلى HTML
    //     $html = view('inventory_report', compact('inventories', 'details', 'month', 'year', 'branches', 'items'))->render();

    //     try {
    //         // إنشاء مثيل لمكتبة mPDF مع إعدادات تدعم اللغة العربية والتنسيق الأفقي (landscape)
    //         $mpdf = new Mpdf([
    //             'debug'        => true,
    //             'default_font' => 'dejavusans',
    //             'format'       => 'A4-L'
    //         ]);

    //         // كتابة مخرجات الـ HTML إلى ملف PDF
    //         $mpdf->WriteHTML($html);

    //         // عرض ملف الـ PDF في المتصفح (يمكنك استخدام 'D' للتنزيل)
    //         return $mpdf->Output('inventory_report.pdf', 'I');
    //     } catch (\Exception $e) {
    //         // تسجيل الخطأ في سجلات Laravel
    //         \Log::error('Error generating PDF: ' . $e->getMessage());
    //         // إعادة استجابة JSON مع رسالة خطأ مناسبة
    //         return response()->json(['error' => 'حدث خطأ أثناء توليد ملف PDF.'], 500);
    //     }
    // }

    public function supplier_statement(Request $request)
    {
        $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'date_from' => 'required|date',
            'date_to' => 'required|date',
        ]);

        $supplierId = $request->input('supplier_id');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        // التأكد من الترتيب الصحيح للتواريخ
        if ($dateFrom > $dateTo) {
            $temp = $dateFrom;
            $dateFrom = $dateTo;
            $dateTo = $temp;
        }

        $supplier = Suppliers::findOrFail($supplierId);

        // 1. حساب الرصيد السابق قبل تاريخ البداية ($dateFrom)
        // أ) مشتريات/فواتير التسجيل اليومي الآجل السابقة
        $prevDetailsCredit = details::where('account_id', $supplierId)
            ->where('payment_method', '!=', 'cash')
            ->whereDate('date', '<', $dateFrom)
            ->sum('total');

        // ب) سندات الدفع/الصرف السابقة للمورد (مدين)
        $prevPaymentsDebit = Payment::where('supplier', $supplierId)
            ->whereDate('date', '<', $dateFrom)
            ->sum('amount');

        // ج) التوريدات الآجلة السابقة
        $prevSupplyCredit = SupplyDetail::where('supplier_id', $supplierId)
            ->where('payment_type', 'credit')
            ->whereDate('date', '<', $dateFrom)
            ->sum('amount');

        // د) خصومات السداد السابقة للمورد (مدين)
        $prevDiscountsDebit = SettlementDiscount::where('supplier_id', $supplierId)
            ->whereDate('discount_date', '<', $dateFrom)
            ->sum('discount_amount');

        // الرصيد السابق المستحق للمورد (دائن - مدين)
        $previousDebit = round((float) ($prevPaymentsDebit + $prevDiscountsDebit), 2);
        $previousCredit = round((float) ($prevDetailsCredit + $prevSupplyCredit), 2);
        $previousBalance = round($previousCredit - $previousDebit, 2);

        // 2. جلب حركات التسجيل اليومي خلال الفترة المحددة
        $detailsQuery = details::where('account_id', $supplierId)
            ->where('payment_method', '!=', 'cash')
            ->whereDate('date', '>=', $dateFrom)
            ->whereDate('date', '<=', $dateTo)
            ->get();

        $movements = collect();

        $positiveDetails = $detailsQuery->filter(function ($item) {
            return (float) $item->total >= 0;
        });

        $returnDetails = $detailsQuery->filter(function ($item) {
            return (float) $item->total < 0;
        });

        // أ) تجميع الفواتير الموجبة التي لها نفس رقم الفاتورة ونفس المورد كصف واحد
        $invoicesGrouped = $positiveDetails->filter(function ($item) {
            return ! empty(trim((string) $item->invoice_number));
        })->groupBy(function ($item) {
            return trim((string) $item->invoice_number);
        });

        foreach ($invoicesGrouped as $invoiceNo => $items) {
            $sumTotal = $items->sum('total');
            $date = $items->min('date');
            $itemsList = $items->pluck('detail')->filter()->unique()->implode('، ');

            $movements->push([
                'date' => $date,
                'type' => 'فاتورة مشتريات',
                'invoice_number' => $invoiceNo,
                'description' => 'فاتورة رقم '.$invoiceNo.($itemsList ? ' ('.$itemsList.')' : ''),
                'debit' => 0,
                'credit' => (float) $sumTotal,
                'raw_date' => $date,
            ]);
        }

        // ب) السجلات الموجبة التي ليس لها رقم فاتورة (قيم فارغة أو null)
        $detailsWithoutInvoice = $positiveDetails->filter(function ($item) {
            return empty(trim((string) $item->invoice_number));
        });

        foreach ($detailsWithoutInvoice as $d) {
            $movements->push([
                'date' => $d->date,
                'type' => 'تسجيل يومي',
                'invoice_number' => '-',
                'description' => $d->detail ?: 'مشتريات بدون رقم فاتورة',
                'debit' => 0,
                'credit' => (float) $d->total,
                'raw_date' => $d->date,
            ]);
        }

        // ج) سجلات مرتجعات المشتريات (تظهر في جانب المدين لتخفيض رصيد المورد)
        foreach ($returnDetails as $d) {
            $invNo = trim((string) $d->invoice_number);
            $movements->push([
                'date' => $d->date,
                'type' => 'مرتجع مشتريات',
                'invoice_number' => $invNo !== '' ? $invNo : '-',
                'description' => $d->detail ?: 'مرتجع مشتريات',
                'debit' => abs((float) $d->total),
                'credit' => 0,
                'raw_date' => $d->date,
            ]);
        }

        // 3. جلب سندات السداد للمورد خلال الفترة (payments)
        $payments = Payment::where('supplier', $supplierId)
            ->whereDate('date', '>=', $dateFrom)
            ->whereDate('date', '<=', $dateTo)
            ->get();

        foreach ($payments as $p) {
            $movements->push([
                'date' => $p->date,
                'type' => 'سند دفع',
                'invoice_number' => '-',
                'description' => 'سند صرف / سداد: '.($p->details ?: 'بدون تفاصيل'),
                'debit' => (float) $p->amount,
                'credit' => 0,
                'raw_date' => $p->date,
            ]);
        }

        // 4. جلب عمليات التوريد الآجل خلال الفترة (supply_details)
        $supplies = SupplyDetail::where('supplier_id', $supplierId)
            ->where('payment_type', 'credit')
            ->whereDate('date', '>=', $dateFrom)
            ->whereDate('date', '<=', $dateTo)
            ->get();

        foreach ($supplies as $s) {
            $movements->push([
                'date' => $s->date,
                'type' => 'توريد آجل',
                'invoice_number' => '-',
                'description' => 'عملية توريد: '.($s->details ?: 'بدون تفاصيل'),
                'debit' => 0,
                'credit' => (float) $s->amount,
                'raw_date' => $s->date,
            ]);
        }

        // 5. جلب عمليات خصم السداد للمورد خلال الفترة (settlement_discounts)
        $settlementDiscounts = SettlementDiscount::where('supplier_id', $supplierId)
            ->whereDate('discount_date', '>=', $dateFrom)
            ->whereDate('discount_date', '<=', $dateTo)
            ->get();

        foreach ($settlementDiscounts as $sd) {
            $invNo = trim((string) $sd->invoice_number);
            $dateStr = $sd->discount_date ? $sd->discount_date->format('Y-m-d') : '-';
            $desc = 'خصم سداد على فاتورة رقم '.($invNo !== '' ? $invNo : '-');
            if (! empty($sd->notes)) {
                $desc .= ' ('.$sd->notes.')';
            }

            $movements->push([
                'date' => $dateStr,
                'type' => 'خصم سداد',
                'invoice_number' => $invNo !== '' ? $invNo : '-',
                'description' => $desc,
                'debit' => (float) $sd->discount_amount,
                'credit' => 0,
                'raw_date' => $dateStr,
            ]);
        }

        // ترتيب الحركات تصاعدياً حسب التاريخ
        $sortedMovements = $movements->sortBy('raw_date')->values();

        // حساب الرصيد التراكمي لكل حركة
        $runningBalance = $previousBalance;
        $totalDebit = 0;
        $totalCredit = 0;

        $calculatedMovements = $sortedMovements->map(function ($row) use (&$runningBalance, &$totalDebit, &$totalCredit) {
            $runningBalance += ($row['credit'] - $row['debit']);
            $totalDebit += $row['debit'];
            $totalCredit += $row['credit'];

            $row['balance'] = $runningBalance;

            return $row;
        });

        $finalBalance = $runningBalance;

        return view('supplier_statement', compact(
            'supplier',
            'dateFrom',
            'dateTo',
            'previousDebit',
            'previousCredit',
            'previousBalance',
            'calculatedMovements',
            'totalDebit',
            'totalCredit',
            'finalBalance'
        ));
    }

    public function tax_report(Request $request)
    {
        // إذا لم يتم إرسال البيانات بعد، أعد التوجيه لصفحة التقارير
        if (! $request->isMethod('post') && ! $request->has('date_from')) {
            return redirect()->route('reports.index');
        }

        $request->validate([
            'date_from' => 'required|date',
            'date_to' => 'required|date',
        ]);

        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        // التأكد من الترتيب الصحيح للتواريخ
        if ($dateFrom > $dateTo) {
            $temp = $dateFrom;
            $dateFrom = $dateTo;
            $dateTo = $temp;
        }

        // جلب سجلات التسجيل اليومي التي الضريبة فيها = True بين التاريخين مع تطبيق خصومات السداد
        $taxRecords = SettlementDiscount::applyDiscountsToDetailRecords(
            details::where('tax', 'True')
                ->whereDate('date', '>=', $dateFrom)
                ->whereDate('date', '<=', $dateTo)
                ->orderBy('date', 'asc')
                ->get()
        );

        $suppliers = Suppliers::all()->keyBy('id');

        // تجهيز بيانات التقرير
        $reportRows = $taxRecords->map(function ($d) use ($suppliers) {
            $amountBeforeTax = round((float) $d->price, 2);          // المبلغ قبل الضريبة
            $amountAfterTax = round((float) $d->total, 2);          // المبلغ بعد الضريبة (الإجمالي)
            $taxAmount = round($amountAfterTax - $amountBeforeTax, 2); // مبلغ الضريبة

            // اسم المورد ورقمه الضريبي: أولاً من supplier_id الجديد، وإلا من account_id عند الآجل
            $supplierName = '-';
            $supplierTaxNumber = '-';
            if (! empty($d->supplier_id) && isset($suppliers[$d->supplier_id])) {
                $supplierName = $suppliers[$d->supplier_id]->supplier;
                $supplierTaxNumber = $suppliers[$d->supplier_id]->tax_number ?: '-';
            } elseif ($d->payment_method !== 'cash' && ! empty($d->account_id) && isset($suppliers[$d->account_id])) {
                $supplierName = $suppliers[$d->account_id]->supplier;
                $supplierTaxNumber = $suppliers[$d->account_id]->tax_number ?: '-';
            }

            return [
                'date' => $d->date,
                'invoice_number' => $d->invoice_number ?: '-',
                'supplier_name' => $supplierName,
                'supplier_tax_number' => $supplierTaxNumber,
                'amount_before_tax' => $amountBeforeTax,
                'amount_after_tax' => $amountAfterTax,
                'tax_amount' => $taxAmount,
            ];
        });

        // الإجماليات
        $totalBeforeTax = round($reportRows->sum('amount_before_tax'), 2);
        $totalAfterTax = round($reportRows->sum('amount_after_tax'), 2);
        $totalTax = round($reportRows->sum('tax_amount'), 2);

        return view('tax_report', compact(
            'reportRows',
            'dateFrom',
            'dateTo',
            'totalBeforeTax',
            'totalAfterTax',
            'totalTax'
        ));
    }

    public function income_statement(Request $request)
    {
        if (! $request->isMethod('post') && ! $request->has('date_from')) {
            return redirect()->route('reports.index');
        }

        $request->validate([
            'date_from' => 'required|date',
            'date_to' => 'required|date',
            'other_revenue' => 'nullable|numeric|min:0',
            'casher_plus' => 'nullable|numeric|min:0',
        ]);

        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        if ($dateFrom > $dateTo) {
            $temp = $dateFrom;
            $dateFrom = $dateTo;
            $dateTo = $temp;
        }

        // جلب إجمالي مبيعات الكواشير تلقائياً خلال الفترة المحددة قبل الضريبة (÷ 1.15)
        $grossSalesRevenue = (float) casher_procs::whereDate('date', '>=', $dateFrom)
            ->whereDate('date', '<=', $dateTo)
            ->sum('total');
        $salesRevenue = round($grossSalesRevenue / 1.15, 2);
        $otherRevenue = round((float) $request->input('other_revenue', 0), 2);
        $casherPlus = round((float) $request->input('casher_plus', 0), 2);
        $totalSales = round($salesRevenue + $otherRevenue + $casherPlus, 2);

        // تحديد الشهر والسنة للفترة لحساب مخزون أول المدة (الشهر السابق) ومخزون آخر المدة (الشهر الحالي) بنفس طريقة تقرير المخزون
        $reportDate = \Carbon\Carbon::parse($dateTo);
        $month = (int) $reportDate->month;
        $year = (int) $reportDate->year;
        $prevMonth = $month === 1 ? 12 : $month - 1;
        $prevYear = $month === 1 ? $year - 1 : $year;

        // 1. رصيد أول المدة لكل صنف (مجموع رصيد آخر المدة للشهر السابق في جميع الفروع بعد احتساب الكمية × سعر آخر فاتورة)
        $firstInventorySums = inventories::sumMonetaryValuesByItem($prevYear, $prevMonth);

        // 2. رصيد آخر المدة لكل صنف (مجموع رصيد آخر المدة للشهر الحالي في جميع الفروع بعد احتساب الكمية × سعر آخر فاتورة)
        $lastInventorySums = inventories::sumMonetaryValuesByItem($year, $month);

        // 3. نزل خلال الفترة لكل صنف بدون الضريبة من جدول التسجيل اليومي (details) مع تخفيض خصومات السداد
        $itemSums = SettlementDiscount::sumDiscountedPricesByItem(
            details::whereDate('date', '>=', $dateFrom)
                ->whereDate('date', '<=', $dateTo)
                ->get()
        );

        $allDepartments = Department::with(['items' => function ($q) {
            $q->orderBy('id');
        }])->orderBy('sort_order')->get();

        // أصناف "يخصم من الأرباح" (الأصناف 210 إلى 214)
        $deductedItemIds = [210, 211, 212, 213, 214];

        $cogsDepartments = [];
        $totalCogs = 0.0;

        $gaItems = [];
        $totalGaExpenses = 0.0;

        $deductedItems = [];
        $totalDeducted = 0.0;

        foreach ($allDepartments as $dept) {
            if (Department::isExcludedFromIncomeAndInventory((int) $dept->id, $dept->name)) {
                continue;
            }

            $isGaDept = ($dept->id == 10 || str_contains($dept->name, 'مصروفات'));

            if (! $isGaDept) {
                $deptTotal = 0.0;
                $deptItemsList = [];

                foreach ($dept->items as $item) {
                    // حساب المنصرف بنفس معادلة تقرير المخزون: رصيد أول المدة + نزل خلال المدة - رصيد آخر المدة
                    $firstInv = (float) ($firstInventorySums[$item->id] ?? 0);
                    $purchased = (float) ($itemSums[$item->id] ?? 0);
                    $lastInv = (float) ($lastInventorySums[$item->id] ?? 0);

                    $amount = round(($firstInv + $purchased) - $lastInv, 2);
                    if ($amount == 0.0) {
                        continue;
                    }

                    $deptTotal += $amount;
                    $deptItemsList[] = [
                        'id' => $item->id,
                        'name' => $item->item,
                        'amount' => $amount,
                    ];
                }

                $deptTotal = round($deptTotal, 2);
                $totalCogs += $deptTotal;

                foreach ($deptItemsList as &$row) {
                    $row['dept_percent'] = $deptTotal > 0 ? round(($row['amount'] / $deptTotal) * 100, 2) : 0.0;
                }
                unset($row);

                if (! empty($deptItemsList)) {
                    $cogsDepartments[] = [
                        'id' => $dept->id,
                        'name' => $dept->name,
                        'items' => $deptItemsList,
                        'total' => $deptTotal,
                        'sales_percent' => $totalSales > 0 ? round(($deptTotal / $totalSales) * 100, 2) : 0.0,
                    ];
                }
            } else {
                foreach ($dept->items as $item) {
                    $amount = round((float) ($itemSums[$item->id] ?? 0), 2);
                    if ($amount == 0.0) {
                        continue;
                    }

                    if (in_array($item->id, $deductedItemIds)) {
                        $totalDeducted += $amount;
                        $deductedItems[] = [
                            'id' => $item->id,
                            'name' => $item->item,
                            'amount' => $amount,
                        ];
                    } else {
                        $totalGaExpenses += $amount;
                        $gaItems[] = [
                            'id' => $item->id,
                            'name' => $item->item,
                            'amount' => $amount,
                        ];
                    }
                }
            }
        }

        $totalCogs = round($totalCogs, 2);
        $totalGaExpenses = round($totalGaExpenses, 2);
        $totalDeducted = round($totalDeducted, 2);

        foreach ($gaItems as &$gaRow) {
            $gaRow['dept_percent'] = $totalGaExpenses > 0 ? round(($gaRow['amount'] / $totalGaExpenses) * 100, 2) : 0.0;
        }
        unset($gaRow);

        $cogsSalesPercent = $totalSales > 0 ? round(($totalCogs / $totalSales) * 100, 2) : 0.0;
        $grossProfit = round($totalSales - $totalCogs, 2);
        $grossProfitPercent = $totalSales > 0 ? round(($grossProfit / $totalSales) * 100, 2) : 0.0;

        $gaSalesPercent = $totalSales > 0 ? round(($totalGaExpenses / $totalSales) * 100, 2) : 0.0;
        $netProfit = round($grossProfit - $totalGaExpenses, 2);
        $netProfitPercent = $totalSales > 0 ? round(($netProfit / $totalSales) * 100, 2) : 0.0;

        return view('income_statement', compact(
            'dateFrom',
            'dateTo',
            'salesRevenue',
            'otherRevenue',
            'casherPlus',
            'totalSales',
            'cogsDepartments',
            'totalCogs',
            'cogsSalesPercent',
            'grossProfit',
            'grossProfitPercent',
            'gaItems',
            'totalGaExpenses',
            'gaSalesPercent',
            'netProfit',
            'netProfitPercent',
            'deductedItems',
            'totalDeducted'
        ));
    }

    /**
     * تقرير قائمة الدخل التجميعية حسب القسم.
     */
    public function income_statement_summary(Request $request)
    {
        if (! $request->isMethod('post') && ! $request->has('date_from')) {
            return redirect()->route('reports.index');
        }

        $request->validate([
            'date_from' => 'required|date',
            'date_to' => 'required|date',
            'other_revenue' => 'nullable|numeric|min:0',
            'casher_plus' => 'nullable|numeric|min:0',
        ]);

        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        if ($dateFrom > $dateTo) {
            $temp = $dateFrom;
            $dateFrom = $dateTo;
            $dateTo = $temp;
        }

        // جلب إجمالي مبيعات الكواشير تلقائياً خلال الفترة المحددة قبل الضريبة (÷ 1.15)
        $grossSalesRevenue = (float) casher_procs::whereDate('date', '>=', $dateFrom)
            ->whereDate('date', '<=', $dateTo)
            ->sum('total');
        $salesRevenue = round($grossSalesRevenue / 1.15, 2);
        $otherRevenue = round((float) $request->input('other_revenue', 0), 2);
        $casherPlus = round((float) $request->input('casher_plus', 0), 2);
        $totalSales = round($salesRevenue + $otherRevenue + $casherPlus, 2);

        $reportDate = \Carbon\Carbon::parse($dateTo);
        $month = (int) $reportDate->month;
        $year = (int) $reportDate->year;
        $prevMonth = $month === 1 ? 12 : $month - 1;
        $prevYear = $month === 1 ? $year - 1 : $year;

        $firstInventorySums = inventories::sumMonetaryValuesByItem($prevYear, $prevMonth);

        $lastInventorySums = inventories::sumMonetaryValuesByItem($year, $month);

        $itemSums = SettlementDiscount::sumDiscountedPricesByItem(
            details::whereDate('date', '>=', $dateFrom)
                ->whereDate('date', '<=', $dateTo)
                ->get()
        );

        $allDepartments = Department::with(['items' => function ($q) {
            $q->orderBy('id');
        }])->orderBy('sort_order')->get();

        $deductedItemIds = [210, 211, 212, 213, 214];

        $cogsDepartments = [];
        $totalCogs = 0.0;
        $totalFirstInv = 0.0;
        $totalPurchased = 0.0;
        $totalLastInv = 0.0;
        $gaItems = [];
        $totalGaExpenses = 0.0;
        $totalDeducted = 0.0;
        $deductedItems = [];

        foreach ($allDepartments as $dept) {
            if (Department::isExcludedFromIncomeAndInventory((int) $dept->id, $dept->name)) {
                continue;
            }

            $isGaDept = ($dept->id == 10 || str_contains($dept->name, 'مصروفات'));

            if (! $isGaDept) {
                $deptFirstInv = 0.0;
                $deptPurchased = 0.0;
                $deptLastInv = 0.0;
                $deptConsumed = 0.0;

                foreach ($dept->items as $item) {
                    $firstInv = (float) ($firstInventorySums[$item->id] ?? 0);
                    $purchased = (float) ($itemSums[$item->id] ?? 0);
                    $lastInv = (float) ($lastInventorySums[$item->id] ?? 0);
                    $consumed = round(($firstInv + $purchased) - $lastInv, 2);

                    $deptFirstInv += $firstInv;
                    $deptPurchased += $purchased;
                    $deptLastInv += $lastInv;
                    $deptConsumed += $consumed;
                }

                $deptFirstInv = round($deptFirstInv, 2);
                $deptPurchased = round($deptPurchased, 2);
                $deptLastInv = round($deptLastInv, 2);
                $deptConsumed = round($deptConsumed, 2);

                $totalFirstInv += $deptFirstInv;
                $totalPurchased += $deptPurchased;
                $totalLastInv += $deptLastInv;
                $totalCogs += $deptConsumed;

                $cogsDepartments[] = [
                    'id' => $dept->id,
                    'name' => $dept->name,
                    'first_inventory' => $deptFirstInv,
                    'purchased' => $deptPurchased,
                    'last_inventory' => $deptLastInv,
                    'total' => $deptConsumed,
                    'sales_percent' => $totalSales > 0 ? round(($deptConsumed / $totalSales) * 100, 2) : 0.0,
                ];
            } else {
                foreach ($dept->items as $item) {
                    $amount = round((float) ($itemSums[$item->id] ?? 0), 2);
                    if ($amount == 0.0) {
                        continue;
                    }

                    if (in_array($item->id, $deductedItemIds)) {
                        $totalDeducted += $amount;
                        $deductedItems[] = [
                            'id' => $item->id,
                            'name' => $item->item,
                            'amount' => $amount,
                        ];
                    } else {
                        $totalGaExpenses += $amount;
                        $gaItems[] = [
                            'id' => $item->id,
                            'name' => $item->item,
                            'amount' => $amount,
                        ];
                    }
                }
            }
        }

        $totalFirstInv = round($totalFirstInv, 2);
        $totalPurchased = round($totalPurchased, 2);
        $totalLastInv = round($totalLastInv, 2);
        $totalCogs = round($totalCogs, 2);
        $totalGaExpenses = round($totalGaExpenses, 2);
        $totalDeducted = round($totalDeducted, 2);

        foreach ($gaItems as &$gaRow) {
            $gaRow['dept_percent'] = $totalGaExpenses > 0 ? round(($gaRow['amount'] / $totalGaExpenses) * 100, 2) : 0.0;
            $gaRow['sales_percent'] = $totalSales > 0 ? round(($gaRow['amount'] / $totalSales) * 100, 2) : 0.0;
        }
        unset($gaRow);

        foreach ($cogsDepartments as &$deptRow) {
            $deptRow['cogs_percent'] = $totalCogs > 0 ? round(($deptRow['total'] / $totalCogs) * 100, 2) : 0.0;
        }
        unset($deptRow);

        $cogsSalesPercent = $totalSales > 0 ? round(($totalCogs / $totalSales) * 100, 2) : 0.0;
        $grossProfit = round($totalSales - $totalCogs, 2);
        $grossProfitPercent = $totalSales > 0 ? round(($grossProfit / $totalSales) * 100, 2) : 0.0;

        $gaSalesPercent = $totalSales > 0 ? round(($totalGaExpenses / $totalSales) * 100, 2) : 0.0;
        $netProfit = round($grossProfit - $totalGaExpenses, 2);
        $netProfitPercent = $totalSales > 0 ? round(($netProfit / $totalSales) * 100, 2) : 0.0;

        $finalNetProfit = round($netProfit - $totalDeducted, 2);
        $finalNetProfitPercent = $totalSales > 0 ? round(($finalNetProfit / $totalSales) * 100, 2) : 0.0;

        return view('income_statement_summary', compact(
            'dateFrom',
            'dateTo',
            'salesRevenue',
            'otherRevenue',
            'casherPlus',
            'totalSales',
            'cogsDepartments',
            'totalFirstInv',
            'totalPurchased',
            'totalLastInv',
            'totalCogs',
            'cogsSalesPercent',
            'grossProfit',
            'grossProfitPercent',
            'gaItems',
            'totalGaExpenses',
            'gaSalesPercent',
            'netProfit',
            'netProfitPercent',
            'deductedItems',
            'totalDeducted',
            'finalNetProfit',
            'finalNetProfitPercent'
        ));
    }

    /**
     * تقرير ملخص قائمة الدخل المختصرة (الإجمالية مع تقسيم الأرباح والضيافة).
     */
    public function income_statement_brief(Request $request)
    {
        if (! $request->isMethod('post') && ! $request->has('date_from')) {
            return redirect()->route('reports.index');
        }

        $request->validate([
            'date_from' => 'required|date',
            'date_to' => 'required|date',
            'other_revenue' => 'nullable|numeric|min:0',
            'casher_plus' => 'nullable|numeric|min:0',
        ]);

        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        if ($dateFrom > $dateTo) {
            $temp = $dateFrom;
            $dateFrom = $dateTo;
            $dateTo = $temp;
        }

        // جلب إجمالي مبيعات الكواشير تلقائياً خلال الفترة المحددة قبل الضريبة (÷ 1.15)
        $grossSalesRevenue = (float) casher_procs::whereDate('date', '>=', $dateFrom)
            ->whereDate('date', '<=', $dateTo)
            ->sum('total');
        $salesRevenue = round($grossSalesRevenue / 1.15, 2);
        $otherRevenue = round((float) $request->input('other_revenue', 0), 2);
        $casherPlus = round((float) $request->input('casher_plus', 0), 2);
        $totalSales = round($salesRevenue + $otherRevenue + $casherPlus, 2);

        $reportDate = \Carbon\Carbon::parse($dateTo);
        $month = (int) $reportDate->month;
        $year = (int) $reportDate->year;
        $prevMonth = $month === 1 ? 12 : $month - 1;
        $prevYear = $month === 1 ? $year - 1 : $year;

        $monthsAr = [
            1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل',
            5 => 'مايو', 6 => 'يونيو', 7 => 'يوليو', 8 => 'أغسطس',
            9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر',
        ];
        $monthNameAr = $monthsAr[$month] ?? $month;

        $firstInventorySums = inventories::sumMonetaryValuesByItem($prevYear, $prevMonth);

        $lastInventorySums = inventories::sumMonetaryValuesByItem($year, $month);

        $itemSums = SettlementDiscount::sumDiscountedPricesByItem(
            details::whereDate('date', '>=', $dateFrom)
                ->whereDate('date', '<=', $dateTo)
                ->get()
        );

        $allDepartments = Department::with(['items' => function ($q) {
            $q->orderBy('id');
        }])->orderBy('sort_order')->get();

        $deductedItemIds = [210, 211, 212, 213, 214];
        $totalCogs = 0.0;
        $totalGaExpenses = 0.0;

        foreach ($allDepartments as $dept) {
            if (Department::isExcludedFromIncomeAndInventory((int) $dept->id, $dept->name)) {
                continue;
            }

            $isGaDept = ($dept->id == 10 || str_contains($dept->name, 'مصروفات'));

            if (! $isGaDept) {
                foreach ($dept->items as $item) {
                    $firstInv = (float) ($firstInventorySums[$item->id] ?? 0);
                    $purchased = (float) ($itemSums[$item->id] ?? 0);
                    $lastInv = (float) ($lastInventorySums[$item->id] ?? 0);
                    $consumed = round(($firstInv + $purchased) - $lastInv, 2);
                    $totalCogs += $consumed;
                }
            } else {
                foreach ($dept->items as $item) {
                    $amount = round((float) ($itemSums[$item->id] ?? 0), 2);
                    if (! in_array($item->id, $deductedItemIds)) {
                        $totalGaExpenses += $amount;
                    }
                }
            }
        }

        $totalCogs = round($totalCogs, 2);
        $totalGaExpenses = round($totalGaExpenses, 2);

        $cogsSalesPercent = $totalSales > 0 ? round(($totalCogs / $totalSales) * 100, 2) : 0.0;
        $grossProfit = round($totalSales - $totalCogs, 2);
        $grossProfitPercent = $totalSales > 0 ? round(($grossProfit / $totalSales) * 100, 2) : 0.0;

        $gaSalesPercent = $totalSales > 0 ? round(($totalGaExpenses / $totalSales) * 100, 2) : 0.0;
        $netProfit = round($grossProfit - $totalGaExpenses, 2);
        $netProfitPercent = $totalSales > 0 ? round(($netProfit / $totalSales) * 100, 2) : 0.0;

        // تقسيم الربح: 10% نسبة التشغيل، 45% جبران، 45% فهد
        $operatingShare = round($netProfit * 0.10, 2);
        $jibranShare = round($netProfit * 0.45, 2);
        $fahadShare = round($netProfit * 0.45, 2);

        // خصم الضيافة (صنف 212: مصروف ضيافة جبران، وصنف 211: مصروف ضيافة فهد ظفران)
        $jibranHospitality = round((float) ($itemSums[212] ?? 0), 2);
        $fahadHospitality = round((float) ($itemSums[211] ?? 0), 2);

        $jibranNetAfterHospitality = round($jibranShare - $jibranHospitality, 2);
        $fahadNetAfterHospitality = round($fahadShare - $fahadHospitality, 2);

        return view('income_statement_brief', compact(
            'dateFrom',
            'dateTo',
            'monthNameAr',
            'year',
            'salesRevenue',
            'otherRevenue',
            'casherPlus',
            'totalSales',
            'totalCogs',
            'cogsSalesPercent',
            'grossProfit',
            'grossProfitPercent',
            'totalGaExpenses',
            'gaSalesPercent',
            'netProfit',
            'netProfitPercent',
            'operatingShare',
            'jibranShare',
            'fahadShare',
            'jibranHospitality',
            'fahadHospitality',
            'jibranNetAfterHospitality',
            'fahadNetAfterHospitality'
        ));
    }

    /**
     * تقرير المقارنة بين شهرين.
     */
    public function monthly_comparison(Request $request)
    {
        if (! $request->isMethod('post') && ! $request->has('month1')) {
            return redirect()->route('reports.index');
        }

        $request->validate([
            'month1' => 'required|integer|min:1|max:12',
            'year1' => 'required|integer|min:2020|max:2100',
            'month2' => 'required|integer|min:1|max:12',
            'year2' => 'required|integer|min:2020|max:2100',
            'branch_id' => 'nullable|exists:branches,id',
        ]);

        $month1 = (int) $request->input('month1');
        $year1 = (int) $request->input('year1');
        $month2 = (int) $request->input('month2');
        $year2 = (int) $request->input('year2');
        $branchId = $request->input('branch_id');

        $monthsAr = [
            1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل',
            5 => 'مايو', 6 => 'يونيو', 7 => 'يوليو', 8 => 'أغسطس',
            9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر',
        ];
        $period1Label = ($monthsAr[$month1] ?? $month1).' '.$year1;
        $period2Label = ($monthsAr[$month2] ?? $month2).' '.$year2;

        $branches = Branch::all();
        $selectedBranch = $branchId ? Branch::find($branchId) : null;

        // 1. مقارنة عمليات الكاشير والمبيعات للشهرين
        $casherQuery1 = casher_procs::whereYear('date', $year1)->whereMonth('date', $month1);
        $casherQuery2 = casher_procs::whereYear('date', $year2)->whereMonth('date', $month2);

        if ($branchId) {
            $branchCasherIds = cashers::where('branch_id', $branchId)->pluck('id');
            $casherQuery1->whereIn('casher_id', $branchCasherIds);
            $casherQuery2->whereIn('casher_id', $branchCasherIds);
        }

        $cp1 = $casherQuery1->selectRaw('COALESCE(SUM(total),0) as total, COALESCE(SUM(bank),0) as bank, COALESCE(SUM(cash),0) as cash, COALESCE(SUM(`out`),0) as out_sum, COALESCE(SUM(plus),0) as plus_sum')->first();
        $cp2 = $casherQuery2->selectRaw('COALESCE(SUM(total),0) as total, COALESCE(SUM(bank),0) as bank, COALESCE(SUM(cash),0) as cash, COALESCE(SUM(`out`),0) as out_sum, COALESCE(SUM(plus),0) as plus_sum')->first();

        $cp1->net_sales = round(((float) ($cp1->total ?? 0)) / 1.15, 2);
        $cp2->net_sales = round(((float) ($cp2->total ?? 0)) / 1.15, 2);

        $casherMetrics = [
            ['label' => 'إجمالي المبيعات (ق.ض)', 'key' => 'net_sales'],
            ['label' => 'مبيعات البنك', 'key' => 'bank'],
            ['label' => 'مبيعات الكاش', 'key' => 'cash'],
            ['label' => 'مصروفات الكاشير', 'key' => 'out_sum'],
            ['label' => 'العجز / الزيادة', 'key' => 'plus_sum'],
        ];

        $casherComparison = [];
        foreach ($casherMetrics as $m) {
            $k = $m['key'];
            $v1 = round((float) ($cp1->$k ?? 0), 2);
            $v2 = round((float) ($cp2->$k ?? 0), 2);
            $diff = round($v2 - $v1, 2);
            $pct = $v1 != 0 ? round(($diff / abs($v1)) * 100, 2) : ($v2 != 0 ? 100.0 : 0.0);
            $casherComparison[] = [
                'label' => $m['label'],
                'val1' => $v1,
                'val2' => $v2,
                'diff' => $diff,
                'percent' => $pct,
            ];
        }

        // 2. مقارنة المشتريات والمنصرف للأقسام والأصناف
        $detailsQuery1 = details::whereYear('date', $year1)->whereMonth('date', $month1);
        $detailsQuery2 = details::whereYear('date', $year2)->whereMonth('date', $month2);
        if ($branchId) {
            $detailsQuery1->where('branch_id', $branchId);
            $detailsQuery2->where('branch_id', $branchId);
        }

        $purchases1ByItem = SettlementDiscount::sumDiscountedPricesByItem($detailsQuery1->get());

        $purchases2ByItem = SettlementDiscount::sumDiscountedPricesByItem($detailsQuery2->get());

        // حساب المخزون للشهرين (أول المدة وآخر المدة)
        $prevMonth1 = $month1 === 1 ? 12 : $month1 - 1;
        $prevYear1 = $month1 === 1 ? $year1 - 1 : $year1;
        $prevMonth2 = $month2 === 1 ? 12 : $month2 - 1;
        $prevYear2 = $month2 === 1 ? $year2 - 1 : $year2;

        $invHelper = function (int $y, int $m) use ($branchId) {
            return inventories::sumMonetaryValuesByItem($y, $m, $branchId ? (int) $branchId : null);
        };

        $firstInv1 = $invHelper($prevYear1, $prevMonth1);
        $lastInv1 = $invHelper($year1, $month1);
        $firstInv2 = $invHelper($prevYear2, $prevMonth2);
        $lastInv2 = $invHelper($year2, $month2);

        $departments = Department::with(['items' => function ($q) {
            $q->orderBy('id');
        }])->orderBy('sort_order')->get();

        $departmentRows = [];
        $grandPurchases1 = 0.0;
        $grandPurchases2 = 0.0;
        $grandConsumed1 = 0.0;
        $grandConsumed2 = 0.0;

        foreach ($departments as $dept) {
            $isGaDept = ($dept->id == 10 || str_contains($dept->name, 'مصروفات'));
            $deptPurchases1 = 0.0;
            $deptPurchases2 = 0.0;
            $deptConsumed1 = 0.0;
            $deptConsumed2 = 0.0;
            $itemRows = [];

            foreach ($dept->items as $item) {
                $p1 = round((float) ($purchases1ByItem[$item->id] ?? 0), 2);
                $p2 = round((float) ($purchases2ByItem[$item->id] ?? 0), 2);
                $pDiff = round($p2 - $p1, 2);
                $pPct = $p1 != 0 ? round(($pDiff / abs($p1)) * 100, 2) : ($p2 != 0 ? 100.0 : 0.0);

                if ($isGaDept) {
                    $c1 = $p1;
                    $c2 = $p2;
                } else {
                    $f1 = (float) ($firstInv1[$item->id] ?? 0);
                    $l1 = (float) ($lastInv1[$item->id] ?? 0);
                    $c1 = round(($f1 + $p1) - $l1, 2);

                    $f2 = (float) ($firstInv2[$item->id] ?? 0);
                    $l2 = (float) ($lastInv2[$item->id] ?? 0);
                    $c2 = round(($f2 + $p2) - $l2, 2);
                }

                $cDiff = round($c2 - $c1, 2);
                $cPct = $c1 != 0 ? round(($cDiff / abs($c1)) * 100, 2) : ($c2 != 0 ? 100.0 : 0.0);

                $deptPurchases1 += $p1;
                $deptPurchases2 += $p2;
                $deptConsumed1 += $c1;
                $deptConsumed2 += $c2;

                $itemRows[] = [
                    'id' => $item->id,
                    'name' => $item->item,
                    'purchases1' => $p1,
                    'purchases2' => $p2,
                    'purchases_diff' => $pDiff,
                    'purchases_percent' => $pPct,
                    'consumed1' => $c1,
                    'consumed2' => $c2,
                    'consumed_diff' => $cDiff,
                    'consumed_percent' => $cPct,
                ];
            }

            $deptPurchases1 = round($deptPurchases1, 2);
            $deptPurchases2 = round($deptPurchases2, 2);
            $deptPDiff = round($deptPurchases2 - $deptPurchases1, 2);
            $deptPPct = $deptPurchases1 != 0 ? round(($deptPDiff / abs($deptPurchases1)) * 100, 2) : ($deptPurchases2 != 0 ? 100.0 : 0.0);

            $deptConsumed1 = round($deptConsumed1, 2);
            $deptConsumed2 = round($deptConsumed2, 2);
            $deptCDiff = round($deptConsumed2 - $deptConsumed1, 2);
            $deptCPct = $deptConsumed1 != 0 ? round(($deptCDiff / abs($deptConsumed1)) * 100, 2) : ($deptConsumed2 != 0 ? 100.0 : 0.0);

            $grandPurchases1 += $deptPurchases1;
            $grandPurchases2 += $deptPurchases2;
            $grandConsumed1 += $deptConsumed1;
            $grandConsumed2 += $deptConsumed2;

            $departmentRows[] = [
                'id' => $dept->id,
                'name' => $dept->name,
                'purchases1' => $deptPurchases1,
                'purchases2' => $deptPurchases2,
                'purchases_diff' => $deptPDiff,
                'purchases_percent' => $deptPPct,
                'consumed1' => $deptConsumed1,
                'consumed2' => $deptConsumed2,
                'consumed_diff' => $deptCDiff,
                'consumed_percent' => $deptCPct,
                'items' => $itemRows,
            ];
        }

        $grandPurchases1 = round($grandPurchases1, 2);
        $grandPurchases2 = round($grandPurchases2, 2);
        $grandPurchasesDiff = round($grandPurchases2 - $grandPurchases1, 2);
        $grandPurchasesPercent = $grandPurchases1 != 0 ? round(($grandPurchasesDiff / abs($grandPurchases1)) * 100, 2) : ($grandPurchases2 != 0 ? 100.0 : 0.0);

        $grandConsumed1 = round($grandConsumed1, 2);
        $grandConsumed2 = round($grandConsumed2, 2);
        $grandConsumedDiff = round($grandConsumed2 - $grandConsumed1, 2);
        $grandConsumedPercent = $grandConsumed1 != 0 ? round(($grandConsumedDiff / abs($grandConsumed1)) * 100, 2) : ($grandConsumed2 != 0 ? 100.0 : 0.0);

        return view('monthly_comparison', compact(
            'month1',
            'year1',
            'month2',
            'year2',
            'branchId',
            'branches',
            'selectedBranch',
            'period1Label',
            'period2Label',
            'casherComparison',
            'departmentRows',
            'grandPurchases1',
            'grandPurchases2',
            'grandPurchasesDiff',
            'grandPurchasesPercent',
            'grandConsumed1',
            'grandConsumed2',
            'grandConsumedDiff',
            'grandConsumedPercent'
        ));
    }

    /**
     * تقرير حركة الصناديق والبنك بين تاريخين مع الرصيد السابق والحركات التفصيلية والرصيد التراكمي.
     */
    public function accounts_movement(Request $request)
    {
        $request->validate([
            'account_id' => ['nullable', 'integer', 'exists:accounts,id'],
            'account_type' => ['nullable', 'in:all,box,bank'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
        ]);

        $dateFrom = $request->input('date_from') ?: now()->startOfMonth()->toDateString();
        $dateTo = $request->input('date_to') ?: now()->toDateString();

        if ($dateFrom > $dateTo) {
            $temp = $dateFrom;
            $dateFrom = $dateTo;
            $dateTo = $temp;
        }

        $accountId = $request->filled('account_id') ? (int) $request->input('account_id') : null;
        $accountType = (string) ($request->input('account_type') ?: 'all');

        $allAccounts = accounts::with('branch')->orderBy('type')->orderBy('id')->get();

        $selectedAccounts = $allAccounts->filter(function (accounts $acc) use ($accountId, $accountType): bool {
            if ($accountId !== null) {
                return (int) $acc->id === $accountId;
            }
            if ($accountType !== 'all' && $acc->type !== $accountType) {
                return false;
            }

            return true;
        })->values();

        $branchPrimaryBoxIds = [];
        $branchPrimaryBankIds = [];
        foreach ($allAccounts->sortBy('id') as $acc) {
            $bId = (int) $acc->branch_id;
            if ($acc->type === 'box' && ! isset($branchPrimaryBoxIds[$bId])) {
                $branchPrimaryBoxIds[$bId] = (int) $acc->id;
            }
            if ($acc->type === 'bank' && ! isset($branchPrimaryBankIds[$bId])) {
                $branchPrimaryBankIds[$bId] = (int) $acc->id;
            }
        }

        $cashersByBranch = cashers::all()
            ->groupBy('branch_id')
            ->map(fn ($group) => $group->pluck('id')->map(fn ($id) => (int) $id)->all())
            ->all();
        $cashersMap = cashers::pluck('casher', 'id')->all();
        $suppliersMap = Suppliers::pluck('supplier', 'id')->all();
        $accountsMap = $allAccounts->pluck('account', 'id')->all();

        $accountLedgers = [];
        $summaryTotals = [
            'previous_balance' => 0.0,
            'period_inflow' => 0.0,
            'period_outflow' => 0.0,
            'net_change' => 0.0,
            'ending_balance' => 0.0,
            'current_balance' => 0.0,
            'movements_count' => 0,
        ];

        foreach ($selectedAccounts as $account) {
            $ledger = $this->buildAccountMovementLedger(
                $account,
                $dateFrom,
                $dateTo,
                $branchPrimaryBoxIds,
                $branchPrimaryBankIds,
                $cashersByBranch,
                $cashersMap,
                $suppliersMap,
                $accountsMap
            );

            $accountLedgers[] = $ledger;
            $summaryTotals['previous_balance'] = round($summaryTotals['previous_balance'] + $ledger['previous_balance'], 2);
            $summaryTotals['period_inflow'] = round($summaryTotals['period_inflow'] + $ledger['period_inflow'], 2);
            $summaryTotals['period_outflow'] = round($summaryTotals['period_outflow'] + $ledger['period_outflow'], 2);
            $summaryTotals['net_change'] = round($summaryTotals['net_change'] + $ledger['net_change'], 2);
            $summaryTotals['ending_balance'] = round($summaryTotals['ending_balance'] + $ledger['ending_balance'], 2);
            $summaryTotals['current_balance'] = round($summaryTotals['current_balance'] + $ledger['current_balance'], 2);
            $summaryTotals['movements_count'] += count($ledger['movements']);
        }

        $selectedAccount = $accountId !== null ? $allAccounts->firstWhere('id', $accountId) : null;

        return view('accounts_movement_report', compact(
            'allAccounts',
            'selectedAccount',
            'accountId',
            'accountType',
            'dateFrom',
            'dateTo',
            'accountLedgers',
            'summaryTotals'
        ));
    }

    /**
     * تجميع حركات حساب صندوق أو بنك مع الرصيد السابق والرصيد التراكمي بدقة مطابقة للرصيد الفعلي.
     *
     * @param  array<int, int>  $branchPrimaryBoxIds
     * @param  array<int, int>  $branchPrimaryBankIds
     * @param  array<int, array<int, int>>  $cashersByBranch
     * @param  array<int, string>  $cashersMap
     * @param  array<int, string>  $suppliersMap
     * @param  array<int, string>  $accountsMap
     * @return array<string, mixed>
     */
    protected function buildAccountMovementLedger(
        accounts $account,
        string $dateFrom,
        string $dateTo,
        array $branchPrimaryBoxIds,
        array $branchPrimaryBankIds,
        array $cashersByBranch,
        array $cashersMap,
        array $suppliersMap,
        array $accountsMap
    ): array {
        $accountId = (int) $account->id;
        $branchId = (int) $account->branch_id;
        $branchCasherIds = $cashersByBranch[$branchId] ?? [];
        $isPrimaryBox = ($branchPrimaryBoxIds[$branchId] ?? null) === $accountId;
        $isPrimaryBank = ($branchPrimaryBankIds[$branchId] ?? null) === $accountId;

        $periodMovements = [];
        $periodInflow = 0.0;
        $periodOutflow = 0.0;
        $afterInflow = 0.0;
        $afterOutflow = 0.0;

        $registerMovement = function (
            string $rawDate,
            float $inflow,
            float $outflow,
            string $type,
            string $badgeClass,
            string $reference,
            string $description,
            int $sortOrder,
            int $recordId
        ) use ($dateFrom, $dateTo, &$periodMovements, &$periodInflow, &$periodOutflow, &$afterInflow, &$afterOutflow): void {
            $dateStr = substr(trim($rawDate), 0, 10);
            $inflow = round($inflow, 2);
            $outflow = round($outflow, 2);

            if ($inflow == 0.0 && $outflow == 0.0) {
                return;
            }

            if ($dateStr > $dateTo) {
                $afterInflow += $inflow;
                $afterOutflow += $outflow;

                return;
            }

            if ($dateStr >= $dateFrom && $dateStr <= $dateTo) {
                $periodInflow += $inflow;
                $periodOutflow += $outflow;
                $periodMovements[] = [
                    'date' => $dateStr,
                    'type' => $type,
                    'badge_class' => $badgeClass,
                    'reference' => $reference,
                    'description' => $description,
                    'inflow' => $inflow,
                    'outflow' => $outflow,
                    'sort_order' => $sortOrder,
                    'record_id' => $recordId,
                ];
            }
        };

        // 1. عمليات الكاشير (توريد نقدي للصندوق أو إيداع شبكة/بنك للحساب البنكي)
        if ($account->type === 'box') {
            $boxCasherQuery = casher_procs::query()
                ->where('cash', '!=', 0)
                ->where(function ($q) use ($accountId, $isPrimaryBox, $branchCasherIds) {
                    $q->where('box_account_id', $accountId);
                    if ($isPrimaryBox && ! empty($branchCasherIds)) {
                        $q->orWhere(function ($q2) use ($branchCasherIds) {
                            $q2->whereNull('box_account_id')->whereIn('casher_id', $branchCasherIds);
                        });
                    }
                })
                ->whereDate('date', '>=', $dateFrom)
                ->get(['id', 'date', 'cash', 'casher_id']);

            foreach ($boxCasherQuery as $cp) {
                $amt = (float) $cp->cash;
                $casherName = $cashersMap[$cp->casher_id] ?? '-';
                $registerMovement(
                    (string) $cp->date,
                    $amt > 0 ? $amt : 0.0,
                    $amt < 0 ? abs($amt) : 0.0,
                    'مبيعات كاشير (كاش)',
                    'badge-casher-cash',
                    '#'.$cp->id,
                    'توريد كاش - الكاشير: '.$casherName,
                    1,
                    (int) $cp->id
                );
            }
        } elseif ($account->type === 'bank' && $isPrimaryBank && ! empty($branchCasherIds)) {
            $bankCasherQuery = casher_procs::query()
                ->where('bank', '!=', 0)
                ->whereIn('casher_id', $branchCasherIds)
                ->whereDate('date', '>=', $dateFrom)
                ->get(['id', 'date', 'bank', 'casher_id']);

            foreach ($bankCasherQuery as $cp) {
                $amt = (float) $cp->bank;
                $casherName = $cashersMap[$cp->casher_id] ?? '-';
                $registerMovement(
                    (string) $cp->date,
                    $amt > 0 ? $amt : 0.0,
                    $amt < 0 ? abs($amt) : 0.0,
                    'مبيعات كاشير (بنك)',
                    'badge-casher-bank',
                    '#'.$cp->id,
                    'إيداع شبكة/بنك - الكاشير: '.$casherName,
                    1,
                    (int) $cp->id
                );
            }
        }

        // 2. التسجيل اليومي النقدي (مشتريات/مصروفات نقدية صادرة، ومرتجعات/مبيعات نقدية واردة)
        $cashDetails = details::with('item')
            ->where('payment_method', 'cash')
            ->where('account_id', $accountId)
            ->whereDate('date', '>=', $dateFrom)
            ->get(['id', 'date', 'invoice_number', 'detail', 'item_id', 'total']);

        foreach ($cashDetails as $det) {
            $amt = (float) $det->total;
            $itemName = $det->item?->item ?? '';
            $desc = trim($itemName.($det->detail && $det->detail !== $itemName ? ' - '.$det->detail : ''));
            if ($desc === '') {
                $desc = 'عملية تسجيل يومي نقدي';
            }

            if ($amt >= 0) {
                $registerMovement(
                    (string) $det->date,
                    0.0,
                    $amt,
                    'تسجيل يومي (نقد)',
                    'badge-detail-out',
                    $det->invoice_number ?: '#'.$det->id,
                    $desc,
                    2,
                    (int) $det->id
                );
            } else {
                $registerMovement(
                    (string) $det->date,
                    abs($amt),
                    0.0,
                    'مرتجع / إيداع نقدي',
                    'badge-detail-in',
                    $det->invoice_number ?: '#'.$det->id,
                    $desc,
                    2,
                    (int) $det->id
                );
            }
        }

        // 3. سندات الدفع للموردين من هذا الحساب
        $payments = Payment::query()
            ->where('account', $accountId)
            ->whereDate('date', '>=', $dateFrom)
            ->get(['id', 'date', 'supplier', 'amount', 'details']);

        foreach ($payments as $pay) {
            $supplierName = $suppliersMap[$pay->supplier] ?? '-';
            $desc = 'سند دفع للمورد: '.$supplierName.($pay->details ? ' - '.$pay->details : '');
            $registerMovement(
                (string) $pay->date,
                0.0,
                (float) $pay->amount,
                'سند دفع مورد',
                'badge-payment',
                '#'.$pay->id,
                $desc,
                3,
                (int) $pay->id
            );
        }

        // 4. التوريدات النقدية من هذا الحساب
        $cashSupplies = SupplyDetail::query()
            ->where('payment_type', 'cash')
            ->where('account_name', $accountId)
            ->whereDate('date', '>=', $dateFrom)
            ->get(['id', 'date', 'supplier_id', 'amount', 'details']);

        foreach ($cashSupplies as $sup) {
            $supplierName = $suppliersMap[$sup->supplier_id] ?? '-';
            $desc = 'توريد نقدي للمورد: '.$supplierName.($sup->details ? ' - '.$sup->details : '');
            $registerMovement(
                (string) $sup->date,
                0.0,
                (float) $sup->amount,
                'توريد نقدي',
                'badge-supply',
                '#'.$sup->id,
                $desc,
                4,
                (int) $sup->id
            );
        }

        // 5. التحويلات بين الصناديق والبنك (صادر ووارد)
        $transfers = AccountTransfer::query()
            ->where(function ($q) use ($accountId) {
                $q->where('from_account_id', $accountId)
                    ->orWhere('to_account_id', $accountId);
            })
            ->whereDate('date', '>=', $dateFrom)
            ->get(['id', 'date', 'transfer_number', 'from_account_id', 'to_account_id', 'amount', 'notes']);

        foreach ($transfers as $trf) {
            $amt = (float) $trf->amount;
            $ref = $trf->transfer_number ?: '#'.$trf->id;
            if ((int) $trf->from_account_id === $accountId) {
                $targetName = $accountsMap[$trf->to_account_id] ?? '-';
                $desc = 'تحويل صادر إلى: '.$targetName.($trf->notes ? ' - '.$trf->notes : '');
                $registerMovement((string) $trf->date, 0.0, $amt, 'تحويل صادر', 'badge-transfer-out', $ref, $desc, 5, (int) $trf->id);
            }
            if ((int) $trf->to_account_id === $accountId) {
                $sourceName = $accountsMap[$trf->from_account_id] ?? '-';
                $desc = 'تحويل وارد من: '.$sourceName.($trf->notes ? ' - '.$trf->notes : '');
                $registerMovement((string) $trf->date, $amt, 0.0, 'تحويل وارد', 'badge-transfer-in', $ref, $desc, 5, (int) $trf->id);
            }
        }

        usort($periodMovements, function (array $a, array $b): int {
            if ($a['date'] !== $b['date']) {
                return strcmp($a['date'], $b['date']);
            }
            if ($a['sort_order'] !== $b['sort_order']) {
                return $a['sort_order'] <=> $b['sort_order'];
            }

            return $a['record_id'] <=> $b['record_id'];
        });

        $currentBalance = round((float) $account->balance, 2);
        $periodInflow = round($periodInflow, 2);
        $periodOutflow = round($periodOutflow, 2);
        $afterInflow = round($afterInflow, 2);
        $afterOutflow = round($afterOutflow, 2);

        $netPeriodChange = round($periodInflow - $periodOutflow, 2);
        $netAfterChange = round($afterInflow - $afterOutflow, 2);

        // الرصيد السابق قبل بداية الفترة يتطابق رياضياً مع الرصيد الفعلي الحالي في accounts
        $previousBalance = round($currentBalance - $netPeriodChange - $netAfterChange, 2);

        $runningBalance = $previousBalance;
        foreach ($periodMovements as &$move) {
            $runningBalance = round($runningBalance + $move['inflow'] - $move['outflow'], 2);
            $move['balance'] = $runningBalance;
        }
        unset($move);

        return [
            'account' => $account,
            'previous_balance' => $previousBalance,
            'period_inflow' => $periodInflow,
            'period_outflow' => $periodOutflow,
            'net_change' => $netPeriodChange,
            'ending_balance' => round($runningBalance, 2),
            'current_balance' => $currentBalance,
            'movements' => $periodMovements,
        ];
    }

    /**
     * تقرير تجميعي لأرصدة الموردين الذين رصيدهم لا يساوي صفر (حالياً أو حتى تاريخ محدد).
     */
    public function suppliers_balances(Request $request)
    {
        $request->validate([
            'balance_type' => ['nullable', 'in:all,owed_to_supplier,owed_by_supplier'],
            'date_to' => ['nullable', 'date'],
        ]);

        $balanceType = (string) ($request->input('balance_type') ?: 'all');
        $dateTo = $request->filled('date_to') ? (string) $request->input('date_to') : null;

        $allSuppliers = Suppliers::orderBy('supplier')->get();

        $afterDetailsCredit = [];
        $afterSupplyCredit = [];
        $afterPaymentsDebit = [];
        $afterDiscountsDebit = [];

        if ($dateTo !== null) {
            $afterDetailsCredit = details::query()
                ->where('payment_method', '!=', 'cash')
                ->whereDate('date', '>', $dateTo)
                ->selectRaw('account_id, COALESCE(SUM(total), 0) as sum_total')
                ->groupBy('account_id')
                ->pluck('sum_total', 'account_id')
                ->all();

            $afterSupplyCredit = SupplyDetail::query()
                ->where('payment_type', 'credit')
                ->whereDate('date', '>', $dateTo)
                ->selectRaw('supplier_id, COALESCE(SUM(amount), 0) as sum_amount')
                ->groupBy('supplier_id')
                ->pluck('sum_amount', 'supplier_id')
                ->all();

            $afterPaymentsDebit = Payment::query()
                ->whereDate('date', '>', $dateTo)
                ->selectRaw('supplier, COALESCE(SUM(amount), 0) as sum_amount')
                ->groupBy('supplier')
                ->pluck('sum_amount', 'supplier')
                ->all();

            $afterDiscountsDebit = SettlementDiscount::query()
                ->whereDate('discount_date', '>', $dateTo)
                ->selectRaw('supplier_id, COALESCE(SUM(discount_amount), 0) as sum_discount')
                ->groupBy('supplier_id')
                ->pluck('sum_discount', 'supplier_id')
                ->all();
        }

        $supplierRows = [];
        $totals = [
            'count' => 0,
            'owed_to_count' => 0,
            'owed_by_count' => 0,
            'total_debt' => 0.0,
            'total_credit' => 0.0,
            'total_owed_to_suppliers' => 0.0,
            'total_owed_by_suppliers' => 0.0,
            'net_balance' => 0.0,
        ];

        foreach ($allSuppliers as $supplier) {
            $supId = (int) $supplier->id;
            $debt = round((float) $supplier->debt, 2);
            $credit = round((float) $supplier->credit, 2);

            if ($dateTo !== null) {
                $afterDeb = (float) ($afterPaymentsDebit[$supId] ?? 0) + (float) ($afterDiscountsDebit[$supId] ?? 0);
                $afterCred = (float) ($afterDetailsCredit[$supId] ?? 0) + (float) ($afterSupplyCredit[$supId] ?? 0);
                $debt = round($debt - $afterDeb, 2);
                $credit = round($credit - $afterCred, 2);
                $balance = round($debt - $credit, 2);
            } else {
                $balance = round((float) $supplier->balance, 2);
            }

            if (abs($balance) < 0.01) {
                continue;
            }

            if ($balanceType === 'owed_to_supplier' && $balance >= 0) {
                continue;
            }
            if ($balanceType === 'owed_by_supplier' && $balance <= 0) {
                continue;
            }

            $owedToSupplier = $balance < 0 ? round(abs($balance), 2) : 0.0;
            $owedBySupplier = $balance > 0 ? round($balance, 2) : 0.0;

            $supplierRows[] = [
                'id' => $supId,
                'name' => $supplier->supplier,
                'tax_number' => $supplier->tax_number ?: '-',
                'debt' => $debt,
                'credit' => $credit,
                'balance' => $balance,
                'owed_to_supplier' => $owedToSupplier,
                'owed_by_supplier' => $owedBySupplier,
                'is_owed_to_supplier' => $balance < 0,
                'status_label' => $balance < 0 ? 'مستحق للمورد (دائن)' : 'مستحق على المورد (مدين)',
            ];

            $totals['count']++;
            if ($balance < 0) {
                $totals['owed_to_count']++;
            } else {
                $totals['owed_by_count']++;
            }
            $totals['total_debt'] = round($totals['total_debt'] + $debt, 2);
            $totals['total_credit'] = round($totals['total_credit'] + $credit, 2);
            $totals['total_owed_to_suppliers'] = round($totals['total_owed_to_suppliers'] + $owedToSupplier, 2);
            $totals['total_owed_by_suppliers'] = round($totals['total_owed_by_suppliers'] + $owedBySupplier, 2);
            $totals['net_balance'] = round($totals['net_balance'] + $balance, 2);
        }

        usort($supplierRows, fn (array $a, array $b): int => abs($b['balance']) <=> abs($a['balance']));

        return view('suppliers_balances_report', compact(
            'supplierRows',
            'totals',
            'balanceType',
            'dateTo'
        ));
    }
}
