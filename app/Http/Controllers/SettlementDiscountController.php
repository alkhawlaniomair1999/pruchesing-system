<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSettlementDiscountRequest;
use App\Http\Requests\UpdateSettlementDiscountRequest;
use App\Models\details;
use App\Models\SettlementDiscount;
use App\Models\Suppliers;
use App\Models\SystemOperation;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SettlementDiscountController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        try {
            $suppliers = Suppliers::orderBy('id')->get();
            $dateFrom = $request->input('date_from');
            $dateTo = $request->input('date_to');

            $discountsQuery = SettlementDiscount::with('supplier');

            if ($dateFrom) {
                $discountsQuery->whereDate('discount_date', '>=', $dateFrom);
            }
            if ($dateTo) {
                $discountsQuery->whereDate('discount_date', '<=', $dateTo);
            }

            $discounts = $discountsQuery->orderByDesc('discount_date')->orderByDesc('id')->get();

            // إجمالي الخصومات المسجلة مسبقاً لكل رقم فاتورة
            $existingDiscountsByInvoice = SettlementDiscount::query()
                ->selectRaw('TRIM(invoice_number) as inv_no, SUM(discount_amount) as sum_discount')
                ->groupBy('inv_no')
                ->pluck('sum_discount', 'inv_no');

            // جلب الفواتير المسجلة في جدول التسجيل اليومي لعرضها في القائمة المنسدلة ومعاينة أصنافها
            $invoiceDetails = details::with(['item.unit', 'branch', 'creditSupplier', 'taxSupplier'])
                ->whereNotNull('invoice_number')
                ->where('invoice_number', '!=', '')
                ->where('total', '>', 0)
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->limit(2000)
                ->get();

            $invoicesMap = [];

            foreach ($invoiceDetails as $d) {
                $invNo = trim((string) $d->invoice_number);
                if ($invNo === '') {
                    continue;
                }

                $supplierId = null;
                $supplierName = '-';

                if ($d->payment_method !== 'cash' && $d->account_id) {
                    $supplierId = (int) $d->account_id;
                    $supplierName = $d->creditSupplier->supplier ?? '-';
                } elseif ($d->supplier_id) {
                    $supplierId = (int) $d->supplier_id;
                    $supplierName = $d->taxSupplier->supplier ?? '-';
                }

                if (! isset($invoicesMap[$invNo])) {
                    $prevDisc = round((float) ($existingDiscountsByInvoice[$invNo] ?? 0), 2);
                    $invoicesMap[$invNo] = [
                        'invoice_number' => $invNo,
                        'date' => $d->date,
                        'supplier_id' => $supplierId,
                        'supplier_name' => $supplierName,
                        'payment_method_label' => $d->payment_method === 'cash' ? 'نقد' : 'آجل',
                        'original_total' => 0.0,
                        'previous_discount' => $prevDisc,
                        'items' => [],
                    ];
                }

                $origTotal = round((float) $d->total, 2);
                $origPrice = round((float) $d->price, 2);
                $qty = $d->quantity !== null ? (float) $d->quantity : null;

                $invoicesMap[$invNo]['original_total'] = round($invoicesMap[$invNo]['original_total'] + $origTotal, 2);
                if ($invoicesMap[$invNo]['supplier_id'] === null && $supplierId !== null) {
                    $invoicesMap[$invNo]['supplier_id'] = $supplierId;
                    $invoicesMap[$invNo]['supplier_name'] = $supplierName;
                }

                $invoicesMap[$invNo]['items'][] = [
                    'detail_id' => $d->id,
                    'item_name' => $d->item->item ?? '-',
                    'detail' => $d->detail ?: '-',
                    'unit_name' => $d->item->unit->name ?? '',
                    'branch_name' => $d->branch->branch ?? '-',
                    'quantity' => $qty,
                    'tax' => $d->tax,
                    'original_price_before_tax' => $origPrice,
                    'original_total' => $origTotal,
                    'original_unit_price' => ($qty !== null && $qty > 0) ? round($origPrice / $qty, 2) : null,
                ];
            }

            return view('settlement_discounts', compact(
                'suppliers',
                'discounts',
                'dateFrom',
                'dateTo',
                'invoicesMap'
            ));
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'حدث خطأ أثناء جلب بيانات خصومات السداد.');
        }
    }

    public function store(StoreSettlementDiscountRequest $request): RedirectResponse
    {
        try {
            $invoiceNumber = trim((string) $request->input('invoice_number'));
            $supplierId = (int) $request->input('supplier_id');
            $discountAmount = round((float) $request->input('discount_amount'), 2);
            $discountDate = $request->input('discount_date');
            $notes = trim((string) $request->input('notes'));

            $originalInvoiceTotal = round((float) details::query()
                ->where('invoice_number', $invoiceNumber)
                ->where('total', '>', 0)
                ->sum('total'), 2);

            if ($originalInvoiceTotal > 0 && $discountAmount > $originalInvoiceTotal) {
                return redirect()->back()->withInput()->with('error', 'مبلغ الخصم لا يمكن أن يتجاوز إجمالي قيمة الفاتورة الأصلية ('.number_format($originalInvoiceTotal, 2).').');
            }

            DB::transaction(function () use ($invoiceNumber, $supplierId, $originalInvoiceTotal, $discountAmount, $discountDate, $notes) {
                SettlementDiscount::create([
                    'invoice_number' => $invoiceNumber,
                    'supplier_id' => $supplierId,
                    'original_invoice_total' => $originalInvoiceTotal,
                    'discount_amount' => $discountAmount,
                    'discount_date' => $discountDate,
                    'notes' => $notes ?: null,
                ]);

                $supplier = Suppliers::findOrFail($supplierId);
                $newDebt = round((float) $supplier->debt + $discountAmount, 2);
                $newBalance = round($newDebt - (float) $supplier->credit, 2);
                $supplier->update([
                    'debt' => $newDebt,
                    'balance' => $newBalance,
                ]);

                SystemOperation::create([
                    'user_id' => auth()->id(),
                    'operation_type' => 'إضافة خصم سداد',
                    'details' => 'إضافة خصم سداد - رقم الفاتورة: '.$invoiceNumber.'، المورد: '.$supplier->supplier.'، مبلغ الخصم: '.$discountAmount,
                    'status' => 'successful',
                ]);
            });

            return redirect()->route('settlement-discounts.index')->with('success', 'تم تسجيل خصم السداد وتحديث رصيد المورد والتقارير بنجاح!');
        } catch (Exception $e) {
            return redirect()->back()->withInput()->with('error', 'حدث خطأ أثناء تسجيل خصم السداد.');
        }
    }

    public function update(UpdateSettlementDiscountRequest $request): RedirectResponse
    {
        try {
            $discount = SettlementDiscount::findOrFail($request->input('id'));
            $invoiceNumber = trim((string) $request->input('invoice_number'));
            $newSupplierId = (int) $request->input('supplier_id');
            $newAmount = round((float) $request->input('discount_amount'), 2);
            $discountDate = $request->input('discount_date');
            $notes = trim((string) $request->input('notes'));

            $originalInvoiceTotal = round((float) details::query()
                ->where('invoice_number', $invoiceNumber)
                ->where('total', '>', 0)
                ->sum('total'), 2);

            if ($originalInvoiceTotal > 0 && $newAmount > $originalInvoiceTotal) {
                return redirect()->back()->withInput()->with('error', 'مبلغ الخصم لا يمكن أن يتجاوز إجمالي قيمة الفاتورة الأصلية ('.number_format($originalInvoiceTotal, 2).').');
            }

            DB::transaction(function () use ($discount, $invoiceNumber, $newSupplierId, $originalInvoiceTotal, $newAmount, $discountDate, $notes) {
                $oldSupplierId = (int) $discount->supplier_id;
                $oldAmount = round((float) $discount->discount_amount, 2);

                if ($oldSupplierId !== $newSupplierId) {
                    $oldSupplier = Suppliers::find($oldSupplierId);
                    if ($oldSupplier) {
                        $oldDebt = round((float) $oldSupplier->debt - $oldAmount, 2);
                        $oldSupplier->update([
                            'debt' => $oldDebt,
                            'balance' => round($oldDebt - (float) $oldSupplier->credit, 2),
                        ]);
                    }

                    $newSupplier = Suppliers::findOrFail($newSupplierId);
                    $newDebt = round((float) $newSupplier->debt + $newAmount, 2);
                    $newSupplier->update([
                        'debt' => $newDebt,
                        'balance' => round($newDebt - (float) $newSupplier->credit, 2),
                    ]);
                } else {
                    $supplier = Suppliers::findOrFail($newSupplierId);
                    $newDebt = round((float) $supplier->debt - $oldAmount + $newAmount, 2);
                    $supplier->update([
                        'debt' => $newDebt,
                        'balance' => round($newDebt - (float) $supplier->credit, 2),
                    ]);
                }

                $discount->update([
                    'invoice_number' => $invoiceNumber,
                    'supplier_id' => $newSupplierId,
                    'original_invoice_total' => $originalInvoiceTotal,
                    'discount_amount' => $newAmount,
                    'discount_date' => $discountDate,
                    'notes' => $notes ?: null,
                ]);

                $supplierName = Suppliers::find($newSupplierId)->supplier ?? '-';
                SystemOperation::create([
                    'user_id' => auth()->id(),
                    'operation_type' => 'تعديل خصم سداد',
                    'details' => 'تعديل خصم سداد - رقم الفاتورة: '.$invoiceNumber.'، المورد: '.$supplierName.'، مبلغ الخصم: '.$newAmount,
                    'status' => 'successful',
                ]);
            });

            return redirect()->route('settlement-discounts.index')->with('success', 'تم تحديث خصم السداد بنجاح!');
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'حدث خطأ أثناء تحديث خصم السداد.');
        }
    }

    public function destroy(int $id): RedirectResponse
    {
        try {
            $discount = SettlementDiscount::findOrFail($id);

            DB::transaction(function () use ($discount) {
                $amount = round((float) $discount->discount_amount, 2);
                $supplier = Suppliers::find($discount->supplier_id);

                if ($supplier) {
                    $newDebt = round((float) $supplier->debt - $amount, 2);
                    $supplier->update([
                        'debt' => $newDebt,
                        'balance' => round($newDebt - (float) $supplier->credit, 2),
                    ]);
                }

                $invoiceNo = $discount->invoice_number;
                $supplierName = $supplier->supplier ?? '-';

                $discount->delete();

                SystemOperation::create([
                    'user_id' => auth()->id(),
                    'operation_type' => 'حذف خصم سداد',
                    'details' => 'حذف خصم سداد - رقم الفاتورة: '.$invoiceNo.'، المورد: '.$supplierName.'، المبلغ: '.$amount,
                    'status' => 'successful',
                ]);
            });

            return redirect()->back()->with('success', 'تم حذف خصم السداد وعكس العملية من رصيد المورد والتقارير بنجاح!');
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'حدث خطأ أثناء حذف خصم السداد.');
        }
    }
}
