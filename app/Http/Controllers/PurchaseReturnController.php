<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePurchaseReturnRequest;
use App\Models\accounts;
use App\Models\Branch;
use App\Models\details;
use App\Models\items;
use App\Models\PurchaseReturn;
use App\Models\Suppliers;
use App\Models\SystemOperation;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PurchaseReturnController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        try {
            $items = items::with('unit')->orderBy('id')->get();
            $branches = Branch::all();
            $accounts = accounts::all();
            $suppliers = Suppliers::all();

            $dateFrom = $request->input('date_from');
            $dateTo = $request->input('date_to');

            $returnsQuery = PurchaseReturn::with([
                'item.unit',
                'branch',
                'cashAccount',
                'creditSupplier',
                'taxSupplier',
            ]);

            if ($dateFrom) {
                $returnsQuery->whereDate('return_date', '>=', $dateFrom);
            }
            if ($dateTo) {
                $returnsQuery->whereDate('return_date', '<=', $dateTo);
            }

            $returns = $returnsQuery->orderByDesc('return_date')->orderByDesc('id')->get();

            // حساب الكميات والمبالغ المرتجعة مسبقاً لكل عملية شراء أصلية
            $previousReturnsByDetail = PurchaseReturn::query()
                ->whereNotNull('original_detail_id')
                ->selectRaw('original_detail_id, SUM(COALESCE(returned_quantity, 0)) as sum_qty, SUM(total_amount) as sum_total')
                ->groupBy('original_detail_id')
                ->get()
                ->keyBy('original_detail_id');

            // جلب عمليات الشراء الموجبة لاختيار الفاتورة أو الصنف منها
            $purchaseDetails = details::with(['item.unit', 'branch', 'cashAccount', 'creditSupplier', 'taxSupplier'])
                ->where('total', '>', 0)
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->limit(1500)
                ->get();

            $invoicesMap = [];
            $purchaseRecordsJson = [];

            foreach ($purchaseDetails as $d) {
                $prev = $previousReturnsByDetail->get($d->id);
                $prevQty = $prev ? (float) $prev->sum_qty : 0.0;
                $prevTotal = $prev ? (float) $prev->sum_total : 0.0;

                $origQty = $d->quantity !== null ? (float) $d->quantity : null;
                $origTotal = round((float) $d->total, 2);
                $remainingQty = $origQty !== null ? max(round($origQty - $prevQty, 3), 0) : null;
                $remainingTotal = max(round($origTotal - $prevTotal, 2), 0);

                if ($remainingTotal <= 0) {
                    continue;
                }

                $accountName = $d->payment_method === 'cash'
                    ? ((int) $d->account_id === details::CASHIER_ACCOUNT_ID ? details::CASHIER_ACCOUNT_NAME : ($d->cashAccount->account ?? '-'))
                    : ($d->creditSupplier->supplier ?? '-');

                $unitName = $d->item->unit->name ?? '';
                $unitPriceTotal = ($origQty !== null && $origQty > 0) ? round($origTotal / $origQty, 4) : null;

                $recordData = [
                    'detail_id' => $d->id,
                    'date' => $d->date,
                    'invoice_number' => trim((string) $d->invoice_number),
                    'detail' => $d->detail ?: ($d->item->item ?? '-'),
                    'item_id' => $d->item_id,
                    'item_name' => $d->item->item ?? '-',
                    'unit_name' => $unitName,
                    'branch_id' => $d->branch_id,
                    'branch_name' => $d->branch->branch ?? '-',
                    'payment_method' => $d->payment_method,
                    'payment_method_label' => $d->payment_method === 'cash' ? 'نقد' : 'آجل',
                    'account_id' => $d->account_id,
                    'account_name' => $accountName,
                    'tax' => $d->tax,
                    'supplier_id' => $d->supplier_id,
                    'tax_supplier_name' => $d->taxSupplier->supplier ?? '-',
                    'original_quantity' => $origQty,
                    'returned_quantity_before' => round($prevQty, 3),
                    'remaining_quantity' => $remainingQty,
                    'original_total' => $origTotal,
                    'returned_total_before' => round($prevTotal, 2),
                    'remaining_total' => $remainingTotal,
                    'unit_price_total' => $unitPriceTotal,
                ];

                $purchaseRecordsJson[$d->id] = $recordData;

                $invNo = trim((string) $d->invoice_number);
                if ($invNo !== '') {
                    if (! isset($invoicesMap[$invNo])) {
                        $invoicesMap[$invNo] = [
                            'invoice_number' => $invNo,
                            'date' => $d->date,
                            'account_name' => $accountName,
                            'payment_method_label' => $d->payment_method === 'cash' ? 'نقد' : 'آجل',
                            'total' => 0,
                            'remaining_total' => 0,
                            'items' => [],
                        ];
                    }
                    $invoicesMap[$invNo]['total'] = round($invoicesMap[$invNo]['total'] + $origTotal, 2);
                    $invoicesMap[$invNo]['remaining_total'] = round($invoicesMap[$invNo]['remaining_total'] + $remainingTotal, 2);
                    $invoicesMap[$invNo]['items'][] = $recordData;
                }
            }

            return view('purchase_returns', compact(
                'items',
                'branches',
                'accounts',
                'suppliers',
                'returns',
                'dateFrom',
                'dateTo',
                'invoicesMap',
                'purchaseRecordsJson'
            ));
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'حدث خطأ أثناء جلب بيانات المرتجعات.');
        }
    }

    public function store(StorePurchaseReturnRequest $request): RedirectResponse
    {
        try {
            $mode = $request->input('return_mode', 'item');
            $returnDate = $request->input('return_date');
            $reason = trim((string) $request->input('reason'));

            if ($mode === 'invoice') {
                $invoiceNumber = trim((string) $request->input('invoice_number'));
                $invoiceItemsInput = $request->input('invoice_items', []);

                $selectedRows = collect($invoiceItemsInput)->filter(function ($row) {
                    return ! empty($row['selected']);
                });

                if ($selectedRows->isEmpty()) {
                    return redirect()->back()->withInput()->with('error', 'يرجى تحديد صنف واحد على الأقل من الفاتورة للإرجاع.');
                }

                DB::transaction(function () use ($selectedRows, $invoiceNumber, $returnDate, $reason) {
                    foreach ($selectedRows as $row) {
                        $originalDetail = details::findOrFail($row['detail_id']);

                        $returnedQty = isset($row['returned_quantity']) && $row['returned_quantity'] !== ''
                            ? round((float) $row['returned_quantity'], 3)
                            : ($originalDetail->quantity !== null ? (float) $originalDetail->quantity : null);

                        $returnTotal = isset($row['return_total']) && $row['return_total'] !== ''
                            ? round((float) $row['return_total'], 2)
                            : 0.0;

                        if ($returnTotal <= 0 && $returnedQty !== null && $originalDetail->quantity > 0) {
                            $returnTotal = round(((float) $originalDetail->total / (float) $originalDetail->quantity) * $returnedQty, 2);
                        } elseif ($returnTotal <= 0) {
                            $returnTotal = round((float) $originalDetail->total, 2);
                        }

                        $this->processSingleReturn([
                            'return_type' => 'invoice',
                            'original_detail_id' => $originalDetail->id,
                            'invoice_number' => $invoiceNumber ?: $originalDetail->invoice_number,
                            'item_id' => (int) $originalDetail->item_id,
                            'branch_id' => (int) $originalDetail->branch_id,
                            'payment_method' => $originalDetail->payment_method,
                            'account_id' => (int) $originalDetail->account_id,
                            'tax' => $originalDetail->tax,
                            'supplier_id' => $originalDetail->supplier_id ? (int) $originalDetail->supplier_id : null,
                            'returned_quantity' => $returnedQty,
                            'total_amount' => $returnTotal,
                            'return_date' => $returnDate,
                            'reason' => $reason ?: ('مرتجع من فاتورة رقم '.$invoiceNumber),
                        ]);
                    }
                });

                return redirect()->route('purchase-returns.index')->with('success', 'تم تسجيل مرتجع الفاتورة وتحديث المخزون والحسابات والتقارير بنجاح!');
            }

            // وضع مرتجع صنف
            $paymentMethod = $request->input('payment_method');
            $accountId = $paymentMethod === 'cash'
                ? (int) $request->input('account_id')
                : (int) $request->input('supplier_account_id');
            $tax = $request->input('tax');
            $taxSupplierId = ($tax === 'True' && $request->filled('tax_supplier_id'))
                ? (int) $request->input('tax_supplier_id')
                : null;
            $returnedQty = $request->filled('returned_quantity')
                ? round((float) $request->input('returned_quantity'), 3)
                : null;
            $totalAmount = round((float) $request->input('total_amount'), 2);

            DB::transaction(function () use ($request, $paymentMethod, $accountId, $tax, $taxSupplierId, $returnedQty, $totalAmount, $returnDate, $reason) {
                $this->processSingleReturn([
                    'return_type' => 'item',
                    'original_detail_id' => $request->filled('original_detail_id') ? (int) $request->input('original_detail_id') : null,
                    'invoice_number' => $request->input('invoice_number'),
                    'item_id' => (int) $request->input('item_id'),
                    'branch_id' => (int) $request->input('branch_id'),
                    'payment_method' => $paymentMethod,
                    'account_id' => $accountId,
                    'tax' => $tax,
                    'supplier_id' => $taxSupplierId,
                    'returned_quantity' => $returnedQty,
                    'total_amount' => $totalAmount,
                    'return_date' => $returnDate,
                    'reason' => $reason,
                ]);
            });

            return redirect()->route('purchase-returns.index')->with('success', 'تم تسجيل مرتجع الصنف وتحديث المخزون والحسابات والتقارير بنجاح!');
        } catch (Exception $e) {
            return redirect()->back()->withInput()->with('error', 'حدث خطأ أثناء تسجيل المرتجع.');
        }
    }

    /**
     * تنفيذ عملية المرتجع الواحدة: إنشاء قيد عكسي سالب في جدول details لضبط المخزون والتقارير، وتعديل رصيد الحساب أو المورد.
     *
     * @param  array<string, mixed>  $data
     */
    protected function processSingleReturn(array $data): PurchaseReturn
    {
        $totalAmount = round((float) $data['total_amount'], 2);
        $tax = (string) $data['tax'];
        $priceBeforeTax = $tax === 'True'
            ? round($totalAmount / 1.15, 2)
            : $totalAmount;
        $taxAmount = round($totalAmount - $priceBeforeTax, 2);
        $returnedQty = $data['returned_quantity'] !== null ? round((float) $data['returned_quantity'], 3) : null;

        $itemModel = items::find($data['item_id']);
        $branchModel = Branch::find($data['branch_id']);
        $itemName = $itemModel->item ?? 'صنف';

        $detailText = 'مرتجع مشتريات: '.$itemName;
        if (! empty($data['reason'])) {
            $detailText .= ' - '.$data['reason'];
        }

        // 1. إنشاء سجل سالب مرتبط في جدول details لضبط المخزون وجميع التقارير تلقائياً
        $linkedDetail = details::create([
            'detail' => $detailText,
            'quantity' => $returnedQty !== null ? -$returnedQty : null,
            'invoice_number' => $data['invoice_number'] ?: null,
            'total' => -$totalAmount,
            'tax' => $tax,
            'price' => -$priceBeforeTax,
            'payment_method' => $data['payment_method'],
            'date' => $data['return_date'],
            'item_id' => $data['item_id'],
            'branch_id' => $data['branch_id'],
            'account_id' => $data['account_id'],
            'supplier_id' => $data['supplier_id'],
        ]);

        // 2. إنشاء سجل المرتجع في جدول purchase_returns
        $purchaseReturn = PurchaseReturn::create([
            'return_type' => $data['return_type'],
            'original_detail_id' => $data['original_detail_id'],
            'linked_detail_id' => $linkedDetail->id,
            'invoice_number' => $data['invoice_number'] ?: null,
            'item_id' => $data['item_id'],
            'branch_id' => $data['branch_id'],
            'payment_method' => $data['payment_method'],
            'account_id' => $data['account_id'],
            'tax' => $tax,
            'supplier_id' => $data['supplier_id'],
            'returned_quantity' => $returnedQty,
            'price_before_tax' => $priceBeforeTax,
            'tax_amount' => $taxAmount,
            'total_amount' => $totalAmount,
            'return_date' => $data['return_date'],
            'reason' => $data['reason'] ?: null,
        ]);

        // 3. ضبط رصيد الحساب النقدي أو رصيد المورد
        if ($data['payment_method'] === 'cash') {
            if ((int) $data['account_id'] === details::CASHIER_ACCOUNT_ID) {
                $accountLabel = details::CASHIER_ACCOUNT_NAME;
            } else {
                $account = accounts::find($data['account_id']);
                if ($account) {
                    $newCredit = round((float) $account->credit - $totalAmount, 2);
                    $newBalance = round((float) $account->debt - $newCredit, 2);
                    $account->update([
                        'credit' => $newCredit,
                        'balance' => $newBalance,
                    ]);
                }
                $accountLabel = $account->account ?? '-';
            }
        } else {
            $supplier = Suppliers::find($data['account_id']);
            if ($supplier) {
                $newCredit = round((float) $supplier->credit - $totalAmount, 2);
                $newBalance = round((float) $supplier->debt - $newCredit, 2);
                $supplier->update([
                    'credit' => $newCredit,
                    'balance' => $newBalance,
                ]);
            }
            $accountLabel = $supplier->supplier ?? '-';
        }

        SystemOperation::create([
            'user_id' => auth()->id(),
            'operation_type' => 'إضافة مرتجع',
            'details' => 'إضافة مرتجع مشتريات - الصنف: '.$itemName.'، الكمية: '.($returnedQty ?? '-').'، الفرع: '.($branchModel->branch ?? '-').'، الحساب/المورد: '.$accountLabel.'، المبلغ: '.$totalAmount,
            'status' => 'successful',
        ]);

        return $purchaseReturn;
    }

    public function destroy(int $id): RedirectResponse
    {
        try {
            $purchaseReturn = PurchaseReturn::findOrFail($id);

            DB::transaction(function () use ($purchaseReturn) {
                $totalAmount = round((float) $purchaseReturn->total_amount, 2);
                $itemName = $purchaseReturn->item->item ?? '-';
                $branchName = $purchaseReturn->branch->branch ?? '-';

                if ($purchaseReturn->payment_method === 'cash') {
                    if ((int) $purchaseReturn->account_id === details::CASHIER_ACCOUNT_ID) {
                        $accountLabel = details::CASHIER_ACCOUNT_NAME;
                    } else {
                        $account = accounts::find($purchaseReturn->account_id);
                        if ($account) {
                            $newCredit = round((float) $account->credit + $totalAmount, 2);
                            $newBalance = round((float) $account->debt - $newCredit, 2);
                            $account->update([
                                'credit' => $newCredit,
                                'balance' => $newBalance,
                            ]);
                        }
                        $accountLabel = $account->account ?? '-';
                    }
                } else {
                    $supplier = Suppliers::find($purchaseReturn->account_id);
                    if ($supplier) {
                        $newCredit = round((float) $supplier->credit + $totalAmount, 2);
                        $newBalance = round((float) $supplier->debt - $newCredit, 2);
                        $supplier->update([
                            'credit' => $newCredit,
                            'balance' => $newBalance,
                        ]);
                    }
                    $accountLabel = $supplier->supplier ?? '-';
                }

                if ($purchaseReturn->linked_detail_id) {
                    details::where('id', $purchaseReturn->linked_detail_id)->delete();
                }

                $purchaseReturn->delete();

                SystemOperation::create([
                    'user_id' => auth()->id(),
                    'operation_type' => 'حذف مرتجع',
                    'details' => 'حذف مرتجع مشتريات - الصنف: '.$itemName.'، الفرع: '.$branchName.'، الحساب/المورد: '.$accountLabel.'، المبلغ: '.$totalAmount,
                    'status' => 'successful',
                ]);
            });

            return redirect()->back()->with('success', 'تم حذف المرتجع وعكس العملية من المخزون والحسابات بنجاح!');
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'حدث خطأ أثناء حذف المرتجع.');
        }
    }
}
