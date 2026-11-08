<?php

namespace App\Http\Controllers;

use App\Models\accounts;
use App\Models\Branch;
use App\Models\casher_procs;
use App\Models\cashers;
use App\Models\Department;
use App\Models\details;
use App\Models\inventories;
use App\Models\items;
use App\Models\Payment;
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

        return view('month_report', ['cashers' => $cashers, 'branches' => $branches, 'suppliers' => $suppliers, 'departments' => $departments]);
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

        $records = $query->orderBy('date')->orderBy('id')->get();

        $reportRows = $records->map(function ($d) {
            $total = round((float) $d->total, 2);
            $priceBeforeTax = round((float) $d->price, 2);
            $taxAmount = round($total - $priceBeforeTax, 2);
            $quantity = $d->quantity !== null ? (float) $d->quantity : null;
            $unitPrice = ($quantity !== null && $quantity > 0) ? round($priceBeforeTax / $quantity, 2) : null;

            if ($d->payment_method === 'cash') {
                $accountName = $d->cashAccount->account ?? '-';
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

        $details = details::whereYear('date', $year)->whereMonth('date', $month)->get();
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

        $details = details::whereYear('date', $year)->whereMonth('date', $month)->get();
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
        $month = (int) $request->input('month');
        $year = (int) $request->input('year');

        $prevMonth = $month === 1 ? 12 : $month - 1;
        $prevYear = $month === 1 ? $year - 1 : $year;

        $details = DB::table('details')
            ->select('item_id', 'branch_id', DB::raw('SUM(total) as total_sum'))
            ->whereMonth('date', $month)
            ->whereYear('date', $year)
            ->groupBy('item_id', 'branch_id')
            ->get();

        $inventories = inventories::where('year', $year)->where('month', $month)->get();
        $prevInventories = inventories::where('year', $prevYear)->where('month', $prevMonth)->get();
        $branches = Branch::all();
        $items = items::whereDoesntHave('department', function ($query) {
            $query->where('id', 10)
                ->orWhere('name', 'like', '%مصروفات%');
        })->get();

        return view('inventory_report', compact('inventories', 'prevInventories', 'details', 'month', 'year', 'branches', 'items'));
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

        // الرصيد السابق المستحق للمورد (دائن - مدين)
        $previousBalance = ($prevDetailsCredit + $prevSupplyCredit) - $prevPaymentsDebit;

        // 2. جلب حركات التسجيل اليومي خلال الفترة المحددة
        $detailsQuery = details::where('account_id', $supplierId)
            ->where('payment_method', '!=', 'cash')
            ->whereDate('date', '>=', $dateFrom)
            ->whereDate('date', '<=', $dateTo)
            ->get();

        $movements = collect();

        // أ) تجميع الفواتير التي لها نفس رقم الفاتورة ونفس المورد كصف واحد
        $invoicesGrouped = $detailsQuery->filter(function ($item) {
            return ! empty(trim($item->invoice_number));
        })->groupBy(function ($item) {
            return trim($item->invoice_number);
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

        // ب) السجلات التي ليس لها رقم فاتورة (قيم فارغة أو null)
        $detailsWithoutInvoice = $detailsQuery->filter(function ($item) {
            return empty(trim($item->invoice_number));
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

        // جلب سجلات التسجيل اليومي التي الضريبة فيها = True بين التاريخين
        $taxRecords = details::where('tax', 'True')
            ->whereDate('date', '>=', $dateFrom)
            ->whereDate('date', '<=', $dateTo)
            ->orderBy('date', 'asc')
            ->get();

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
            'sales_revenue' => 'required|numeric|min:0',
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

        $salesRevenue = round((float) $request->input('sales_revenue', 0), 2);
        $otherRevenue = round((float) $request->input('other_revenue', 0), 2);
        $casherPlus = round((float) $request->input('casher_plus', 0), 2);
        $totalSales = round($salesRevenue + $otherRevenue + $casherPlus, 2);

        // تحديد الشهر والسنة للفترة لحساب مخزون أول المدة (الشهر السابق) ومخزون آخر المدة (الشهر الحالي) بنفس طريقة تقرير المخزون
        $reportDate = \Carbon\Carbon::parse($dateTo);
        $month = (int) $reportDate->month;
        $year = (int) $reportDate->year;
        $prevMonth = $month === 1 ? 12 : $month - 1;
        $prevYear = $month === 1 ? $year - 1 : $year;

        // 1. رصيد أول المدة لكل صنف (مجموع رصيد آخر المدة للشهر السابق في جميع الفروع)
        $firstInventorySums = inventories::where('year', $prevYear)
            ->where('month', $prevMonth)
            ->select('item_id', DB::raw('SUM(last_inventory) as first_inv_sum'))
            ->groupBy('item_id')
            ->pluck('first_inv_sum', 'item_id');

        // 2. رصيد آخر المدة لكل صنف (مجموع رصيد آخر المدة للشهر الحالي في جميع الفروع)
        $lastInventorySums = inventories::where('year', $year)
            ->where('month', $month)
            ->select('item_id', DB::raw('SUM(last_inventory) as last_inv_sum'))
            ->groupBy('item_id')
            ->pluck('last_inv_sum', 'item_id');

        // 3. نزل خلال الفترة لكل صنف من جدول التسجيل اليومي (details) بنفس طريقة تقرير المخزون
        $itemSums = details::whereDate('date', '>=', $dateFrom)
            ->whereDate('date', '<=', $dateTo)
            ->select('item_id', DB::raw('SUM(total) as total_amount'))
            ->groupBy('item_id')
            ->pluck('total_amount', 'item_id');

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

                $cogsDepartments[] = [
                    'id' => $dept->id,
                    'name' => $dept->name,
                    'items' => $deptItemsList,
                    'total' => $deptTotal,
                    'sales_percent' => $totalSales > 0 ? round(($deptTotal / $totalSales) * 100, 2) : 0.0,
                ];
            } else {
                foreach ($dept->items as $item) {
                    $amount = round((float) ($itemSums[$item->id] ?? 0), 2);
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
}
