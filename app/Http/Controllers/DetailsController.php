<?php

namespace App\Http\Controllers;

use App\Models\accounts;
use App\Models\Branch;
use App\Models\details;
use App\Models\InvoiceOcrAlias;
use App\Models\items;
use App\Models\PurchaseReturn;
use App\Models\Suppliers;
use App\Models\SystemOperation;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DetailsController extends Controller
{
    public function index(Request $request)
    {
        try {
            $items = items::with('unit')->get();
            $Branch = Branch::all();
            $accounts = accounts::all();
            $suppliers = Suppliers::all();

            $details = collect();
            $yesterday = now()->subDay()->toDateString();
            $hasCustomDateFilter = $request->hasAny(['date_from', 'date_to']);
            $dateFrom = $hasCustomDateFilter ? $request->input('date_from') : $yesterday;
            $dateTo = $hasCustomDateFilter ? $request->input('date_to') : $yesterday;
            $searched = (bool) ($dateFrom || $dateTo);
            $isDefaultYesterday = ! $hasCustomDateFilter;

            if ($searched) {
                $query = details::query();
                if ($dateFrom) {
                    $query->whereDate('date', '>=', $dateFrom);
                }
                if ($dateTo) {
                    $query->whereDate('date', '<=', $dateTo);
                }
                $details = $query->orderBy('date', 'desc')->orderBy('id', 'desc')->get();
            }

            return view('details', compact('items', 'suppliers', 'Branch', 'accounts', 'details', 'dateFrom', 'dateTo', 'searched', 'isDefaultYesterday'));
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'حدث خطأ أثناء جلب البيانات.');
        }
    }

    public function create()
    {
        // تنفيذ الكود هنا
    }

    public function store(Request $request)
    {
        try {
            $paymentMethod = $request->payment_method === 'cash' ? 'cash' : 'credit';
            $accountId = $paymentMethod === 'cash' ? (int) $request->account : (int) $request->supplier;
            $tax = $request->tax === 'True' ? 'True' : 'False';
            $taxSupplierId = null;

            if ($tax === 'True') {
                $taxSupplierId = $request->filled('tax_supplier_id')
                    ? (int) $request->tax_supplier_id
                    : ($paymentMethod === 'credit' ? $accountId : null);
            }

            // تجهيز قائمة الأصناف سواء تم الإرسال كفاتورة متعددة الأصناف (items[]) أو كصنف منفرد
            $rowsToInsert = [];

            if ($request->has('items') && is_array($request->items)) {
                foreach ($request->items as $row) {
                    $itemId = $row['item'] ?? null;
                    $rowTotal = isset($row['totalPrice']) ? round((float) $row['totalPrice'], 2) : 0.0;
                    if (! $itemId || $rowTotal == 0.0) {
                        continue;
                    }
                    $itemModel = items::find($itemId);
                    $rowDetail = trim((string) ($row['detail'] ?? ''));
                    if ($rowDetail === '') {
                        $rowDetail = $itemModel->item ?? '-';
                    }
                    $rowQuantity = isset($row['quantity']) && $row['quantity'] !== '' && (float) $row['quantity'] != 0.0
                        ? (float) $row['quantity']
                        : null;

                    if ($rowQuantity !== null) {
                        if ($rowTotal < 0) {
                            $rowQuantity = -abs($rowQuantity);
                        } elseif ($rowQuantity < 0) {
                            $rowTotal = -abs($rowTotal);
                        }
                    }

                    $rowsToInsert[] = [
                        'item_id' => (int) $itemId,
                        'item_name' => $itemModel->item ?? '-',
                        'detail' => $rowDetail,
                        'ocr_raw_name' => trim((string) ($row['ocr_raw_name'] ?? '')),
                        'quantity' => $rowQuantity,
                        'total' => $rowTotal,
                    ];
                }
            } elseif ($request->filled('item') && $request->filled('totalPrice')) {
                $itemModel = items::find($request->item);
                $rowTotal = round((float) $request->totalPrice, 2);
                if ($rowTotal != 0.0) {
                    $rowDetail = trim((string) $request->detail) ?: ($itemModel->item ?? '-');
                    $rowQuantity = $request->filled('quantity') && (float) $request->quantity != 0.0
                        ? (float) $request->quantity
                        : null;

                    if ($rowQuantity !== null) {
                        if ($rowTotal < 0) {
                            $rowQuantity = -abs($rowQuantity);
                        } elseif ($rowQuantity < 0) {
                            $rowTotal = -abs($rowTotal);
                        }
                    }

                    $rowsToInsert[] = [
                        'item_id' => (int) $request->item,
                        'item_name' => $itemModel->item ?? '-',
                        'detail' => $rowDetail,
                        'quantity' => $rowQuantity,
                        'total' => $rowTotal,
                    ];
                }
            }

            if (empty($rowsToInsert)) {
                return redirect()->back()->withInput()->with('error', 'يرجى إدخال صنف واحد على الأقل مع السعر الإجمالي.');
            }

            DB::transaction(function () use ($request, $rowsToInsert, $paymentMethod, $accountId, $tax, $taxSupplierId) {
                $branchName = Branch::find($request->branch)->branch ?? '-';
                $invoiceGrandTotal = 0.0;
                $itemNamesList = [];

                foreach ($rowsToInsert as $entry) {
                    $totalPrice = $entry['total'];
                    $priceBeforeTax = $tax === 'True' ? ($totalPrice / 1.15) : $totalPrice;

                    details::create([
                        'detail' => $entry['detail'],
                        'quantity' => $entry['quantity'],
                        'invoice_number' => $request->invoice_number,
                        'total' => $totalPrice,
                        'item_id' => $entry['item_id'],
                        'branch_id' => $request->branch,
                        'payment_method' => $paymentMethod,
                        'account_id' => $accountId,
                        'date' => $request->date,
                        'tax' => $tax,
                        'price' => $priceBeforeTax,
                        'supplier_id' => $taxSupplierId,
                    ]);

                    $invoiceGrandTotal = round($invoiceGrandTotal + $totalPrice, 2);
                    $itemNamesList[] = $entry['item_name'];

                    // التعلم التلقائي لمسمى الصنف من الفاتورة للمشتريات الموجبة فقط
                    if ($totalPrice > 0) {
                        $effectiveSupplierId = $paymentMethod === 'credit' ? $accountId : $taxSupplierId;
                        if (! empty($entry['ocr_raw_name'])) {
                            InvoiceOcrAlias::learnMapping('item', $entry['ocr_raw_name'], $entry['item_id'], $effectiveSupplierId);
                        }
                        if (! empty($entry['detail']) && $entry['detail'] !== '-' && $entry['detail'] !== $entry['item_name']) {
                            InvoiceOcrAlias::learnMapping('item', $entry['detail'], $entry['item_id'], $effectiveSupplierId);
                        }
                    }
                }

                $itemsSummary = implode('، ', $itemNamesList);
                $this->applyDetailFinancialImpact($paymentMethod, $accountId, $invoiceGrandTotal);

                if ($paymentMethod === 'cash') {
                    $cashAccountName = $accountId === details::CASHIER_ACCOUNT_ID
                        ? details::CASHIER_ACCOUNT_NAME
                        : (accounts::find($accountId)->account ?? '-');

                    SystemOperation::create([
                        'user_id' => auth()->id(),
                        'operation_type' => 'إضافة',
                        'details' => 'إضافة تفاصيل ('.count($rowsToInsert).' أصناف) - الأصناف: '.$itemsSummary.', الفرع: '.$branchName.', الحساب: '.$cashAccountName.', الإجمالي: '.$invoiceGrandTotal,
                        'status' => 'successful',
                    ]);
                } else {
                    $supplier = Suppliers::findOrFail($accountId);

                    SystemOperation::create([
                        'user_id' => auth()->id(),
                        'operation_type' => 'إضافة',
                        'details' => 'إضافة تفاصيل ('.count($rowsToInsert).' أصناف) - الأصناف: '.$itemsSummary.', الفرع: '.$branchName.', الحساب: '.$supplier->supplier.', الإجمالي: '.$invoiceGrandTotal,
                        'status' => 'successful',
                    ]);
                }
            });

            $countInserted = count($rowsToInsert);
            $msg = $countInserted > 1
                ? 'تم حفظ الفاتورة بجميع أصنافها ('.$countInserted.' أصناف) بنجاح!'
                : 'تم إنشاء التفاصيل بنجاح!';

            return redirect()->back()->with('success', $msg);
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'حدث خطأ أثناء إنشاء التفاصيل.');
        }
    }

    public function update(Request $request)
    {
        try {
            $det = details::findOrFail($request->id);

            DB::transaction(function () use ($request, $det) {
                $oldInvoiceNumber = trim((string) $det->invoice_number);
                $newPaymentMethod = $request->payment_method === 'cash' ? 'cash' : 'credit';
                $newAccountId = $newPaymentMethod === 'cash'
                    ? (int) $request->account
                    : (int) $request->supplier;
                $newTotal = round((float) $request->totalPrice, 2);
                $newQuantity = $request->filled('quantity') && (float) $request->quantity != 0.0
                    ? (float) $request->quantity
                    : null;

                if ($newQuantity !== null) {
                    if ($newTotal < 0) {
                        $newQuantity = -abs($newQuantity);
                    } elseif ($newQuantity < 0 && $newTotal > 0) {
                        $newTotal = -abs($newTotal);
                    }
                }

                $newTax = $request->tax === 'True' ? 'True' : 'False';
                $newPriceBeforeTax = $newTax === 'True' ? ($newTotal / 1.15) : $newTotal;

                $newTaxSupplierId = null;
                if ($newTax === 'True') {
                    $newTaxSupplierId = $request->filled('tax_supplier_id')
                        ? (int) $request->tax_supplier_id
                        : ($newPaymentMethod === 'credit' ? $newAccountId : null);
                }

                // 1. عكس الأثر المالي القديم للسجل الحالي (إرجاع المبلغ للصندوق أو خصمه من المورد القديم)
                $this->reverseDetailFinancialImpact($det);

                // 2. تطبيق الأثر المالي الجديد للسجل الحالي (خصم من الصندوق الجديد أو إضافة لرصيد المورد الجديد)
                $this->applyDetailFinancialImpact($newPaymentMethod, $newAccountId, $newTotal);

                // 3. تحديث بيانات السجل الحالي
                $det->update([
                    'detail' => $request->detail,
                    'quantity' => $newQuantity,
                    'invoice_number' => $request->invoice_number,
                    'total' => $newTotal,
                    'item_id' => $request->item,
                    'branch_id' => $request->branch,
                    'payment_method' => $newPaymentMethod,
                    'account_id' => $newAccountId,
                    'date' => $request->date,
                    'tax' => $newTax,
                    'price' => $newPriceBeforeTax,
                    'supplier_id' => $newTaxSupplierId,
                ]);

                // 4. في حال اختيار تطبيق تغيير طريقة الدفع والحساب/المورد على باقي أصناف نفس الفاتورة
                if ($request->boolean('apply_to_invoice') && $oldInvoiceNumber !== '') {
                    $siblingDetails = details::where('invoice_number', $oldInvoiceNumber)
                        ->where('id', '!=', $det->id)
                        ->where('total', '>', 0)
                        ->get();

                    foreach ($siblingDetails as $sibling) {
                        $siblingTotal = round((float) $sibling->total, 2);
                        $this->reverseDetailFinancialImpact($sibling);
                        $this->applyDetailFinancialImpact($newPaymentMethod, $newAccountId, $siblingTotal);

                        $siblingTaxSupplierId = $sibling->tax === 'True'
                            ? ($newTaxSupplierId ?: ($newPaymentMethod === 'credit' ? $newAccountId : $sibling->supplier_id))
                            : null;

                        $sibling->update([
                            'invoice_number' => $request->invoice_number,
                            'payment_method' => $newPaymentMethod,
                            'account_id' => $newAccountId,
                            'supplier_id' => $siblingTaxSupplierId,
                        ]);
                    }
                }

                $itemName = items::find($request->item)->item ?? '-';
                $branchName = Branch::find($request->branch)->branch ?? '-';
                $targetAccountName = $newPaymentMethod === 'cash'
                    ? ($newAccountId === details::CASHIER_ACCOUNT_ID ? details::CASHIER_ACCOUNT_NAME : (accounts::find($newAccountId)->account ?? '-'))
                    : (Suppliers::find($newAccountId)->supplier ?? '-');

                SystemOperation::create([
                    'user_id' => auth()->id(),
                    'operation_type' => 'تعديل',
                    'details' => 'تعديل تفاصيل - العنصر: '.$itemName.', الفرع: '.$branchName.', الحساب: '.$targetAccountName.', المبلغ: '.$newTotal,
                    'status' => 'successful',
                ]);
            });

            return redirect()->back()->with('success', 'تم تحديث التفاصيل وضبط أرصدة الصندوق والمورد بنجاح!');
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'حدث خطأ أثناء تحديث التفاصيل.');
        }
    }

    /**
     * عكس الأثر المالي لسجل في جدول details على الحساب النقدي أو المورد (سواء كانت عملية شراء موجبة أو بيع/استرداد سالب).
     */
    protected function reverseDetailFinancialImpact(details $detailRecord): void
    {
        $oldTotal = round((float) $detailRecord->total, 2);
        if ($oldTotal == 0.0) {
            return;
        }

        if ($detailRecord->payment_method === 'cash') {
            if ((int) $detailRecord->account_id === details::CASHIER_ACCOUNT_ID) {
                return;
            }
            $oldAccount = accounts::find($detailRecord->account_id);
            if ($oldAccount) {
                if ($oldTotal > 0) {
                    $newCredit = round((float) $oldAccount->credit - $oldTotal, 2);
                    $newBalance = round((float) $oldAccount->debt - $newCredit, 2);
                    $oldAccount->update([
                        'credit' => $newCredit,
                        'balance' => $newBalance,
                    ]);
                } else {
                    $depositAmount = abs($oldTotal);
                    $newDebt = round((float) $oldAccount->debt - $depositAmount, 2);
                    $newBalance = round($newDebt - (float) $oldAccount->credit, 2);
                    $oldAccount->update([
                        'debt' => $newDebt,
                        'balance' => $newBalance,
                    ]);
                }
            }
        } else {
            $oldSupplier = Suppliers::find($detailRecord->account_id);
            if ($oldSupplier) {
                if ($oldTotal > 0) {
                    $newCredit = round((float) $oldSupplier->credit - $oldTotal, 2);
                    $newBalance = round((float) $oldSupplier->debt - $newCredit, 2);
                    $oldSupplier->update([
                        'credit' => $newCredit,
                        'balance' => $newBalance,
                    ]);
                } else {
                    $deductAmount = abs($oldTotal);
                    $newDebt = round((float) $oldSupplier->debt - $deductAmount, 2);
                    $newBalance = round($newDebt - (float) $oldSupplier->credit, 2);
                    $oldSupplier->update([
                        'debt' => $newDebt,
                        'balance' => $newBalance,
                    ]);
                }
            }
        }
    }

    /**
     * تطبيق الأثر المالي الجديد على الحساب النقدي أو المورد (الشراء الموجب يُقيد دائناً على الصندوق، والبيع/الاسترداد السالب يُودع مديناً في الصندوق).
     */
    protected function applyDetailFinancialImpact(string $paymentMethod, int $accountId, float $totalAmount): void
    {
        $totalAmount = round($totalAmount, 2);
        if ($totalAmount == 0.0) {
            return;
        }

        if ($paymentMethod === 'cash') {
            if ($accountId === details::CASHIER_ACCOUNT_ID) {
                return;
            }
            $newAccount = accounts::findOrFail($accountId);
            if ($totalAmount > 0) {
                $newCredit = round((float) $newAccount->credit + $totalAmount, 2);
                $newBalance = round((float) $newAccount->debt - $newCredit, 2);
                $newAccount->update([
                    'credit' => $newCredit,
                    'balance' => $newBalance,
                ]);
            } else {
                $depositAmount = abs($totalAmount);
                $newDebt = round((float) $newAccount->debt + $depositAmount, 2);
                $newBalance = round($newDebt - (float) $newAccount->credit, 2);
                $newAccount->update([
                    'debt' => $newDebt,
                    'balance' => $newBalance,
                ]);
            }
        } else {
            $newSupplier = Suppliers::findOrFail($accountId);
            if ($totalAmount > 0) {
                $newCredit = round((float) $newSupplier->credit + $totalAmount, 2);
                $newBalance = round((float) $newSupplier->debt - $newCredit, 2);
                $newSupplier->update([
                    'credit' => $newCredit,
                    'balance' => $newBalance,
                ]);
            } else {
                $deductAmount = abs($totalAmount);
                $newDebt = round((float) $newSupplier->debt + $deductAmount, 2);
                $newBalance = round($newDebt - (float) $newSupplier->credit, 2);
                $newSupplier->update([
                    'debt' => $newDebt,
                    'balance' => $newBalance,
                ]);
            }
        }
    }

    public function destroy($id)
    {
        try {
            $c1 = details::findOrFail($id);

            DB::transaction(function () use ($c1, $id) {
                $this->reverseDetailFinancialImpact($c1);

                $itemName = items::find($c1->item_id)->item ?? '-';
                $branchName = Branch::find($c1->branch_id)->branch ?? '-';
                $accountLabel = $c1->payment_method === 'cash'
                    ? ((int) $c1->account_id === details::CASHIER_ACCOUNT_ID ? details::CASHIER_ACCOUNT_NAME : (accounts::find($c1->account_id)->account ?? '-'))
                    : (Suppliers::find($c1->account_id)->supplier ?? '-');

                PurchaseReturn::where('linked_detail_id', $id)->delete();
                $c1->delete();

                SystemOperation::create([
                    'user_id' => auth()->id(),
                    'operation_type' => 'حذف',
                    'details' => 'حذف تفاصيل - العنصر: '.$itemName.', الفرع: '.$branchName.', الحساب: '.$accountLabel.', المبلغ: '.$c1->total,
                    'status' => 'successful',
                ]);
            });

            return redirect()->back()->with('success', 'تم حذف التفاصيل بنجاح!');
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'حدث خطأ أثناء حذف التفاصيل.');
        }
    }
}
