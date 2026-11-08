<?php

namespace App\Http\Controllers;

use App\Models\accounts;
use App\Models\AccountTransfer;
use App\Models\FinancialOperation;
use App\Models\SystemOperation;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccountTransferController extends Controller
{
    public function index(Request $request): \Illuminate\View\View
    {
        $allAccounts = accounts::orderBy('account')->get();

        $transfers = collect();
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $searched = $request->hasAny(['date_from', 'date_to']);

        if ($searched && ($dateFrom || $dateTo)) {
            $query = AccountTransfer::with(['fromAccount', 'toAccount']);
            if ($dateFrom) {
                $query->whereDate('date', '>=', $dateFrom);
            }
            if ($dateTo) {
                $query->whereDate('date', '<=', $dateTo);
            }
            $transfers = $query->orderBy('date', 'desc')->get();
        } else {
            $transfers = AccountTransfer::with(['fromAccount', 'toAccount'])
                ->orderBy('date', 'desc')
                ->limit(100)
                ->get();
        }

        return view('account_transfer', compact('allAccounts', 'transfers', 'dateFrom', 'dateTo', 'searched'));
    }

    public function store(Request $request): \Illuminate\Http\RedirectResponse
    {
        $request->validate([
            'from_account_id' => 'required|exists:accounts,id',
            'to_account_id' => 'required|exists:accounts,id|different:from_account_id',
            'amount' => 'required|numeric|min:0.01',
            'date' => 'required|date',
            'notes' => 'nullable|string|max:500',
        ], [
            'to_account_id.different' => 'يجب أن يكون الحساب المحوَّل إليه مختلفاً عن الحساب المحوَّل منه.',
        ]);

        $fromAccountId = $request->input('from_account_id');
        $toAccountId = $request->input('to_account_id');
        $amount = (float) $request->input('amount');

        DB::beginTransaction();

        try {
            $fromAccount = accounts::findOrFail($fromAccountId);
            $toAccount = accounts::findOrFail($toAccountId);

            if ($fromAccount->balance < $amount) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'رصيد الحساب غير كافٍ. الرصيد الحالي: '.number_format($fromAccount->balance, 2));
            }

            $transferNumber = 'TRF-'.date('Ymd').'-'.str_pad(
                AccountTransfer::whereDate('created_at', today())->count() + 1,
                4,
                '0',
                STR_PAD_LEFT
            );

            AccountTransfer::create([
                'transfer_number' => $transferNumber,
                'from_account_id' => $fromAccountId,
                'to_account_id' => $toAccountId,
                'amount' => $amount,
                'date' => $request->input('date'),
                'notes' => $request->input('notes'),
                'user_id' => auth()->id(),
            ]);

            // Debit from source account (reduce balance)
            $fromAccount->credit += $amount;
            $fromAccount->balance -= $amount;
            $fromAccount->save();

            // Credit to destination account (increase balance)
            $toAccount->debt += $amount;
            $toAccount->balance += $amount;
            $toAccount->save();

            FinancialOperation::create([
                'related_id' => $fromAccount->id,
                'related_type' => 'Account',
                'operation_type' => 'تحويل صادر',
                'debit' => 0,
                'credit' => $amount,
                'balance' => $fromAccount->balance,
                'details' => "تحويل صادر إلى حساب [{$toAccount->account}] - رقم: {$transferNumber}",
                'user_id' => auth()->id(),
            ]);

            FinancialOperation::create([
                'related_id' => $toAccount->id,
                'related_type' => 'Account',
                'operation_type' => 'تحويل وارد',
                'debit' => $amount,
                'credit' => 0,
                'balance' => $toAccount->balance,
                'details' => "تحويل وارد من حساب [{$fromAccount->account}] - رقم: {$transferNumber}",
                'user_id' => auth()->id(),
            ]);

            SystemOperation::create([
                'user_id' => auth()->id(),
                'operation_type' => 'تحويل',
                'details' => "تحويل مبلغ {$amount} من حساب [{$fromAccount->account}] إلى حساب [{$toAccount->account}] - رقم التحويل: {$transferNumber}",
                'status' => 'successful',
            ]);

            DB::commit();

            return redirect()->back()->with('success', "تم تحويل المبلغ بنجاح! رقم التحويل: {$transferNumber}");
        } catch (Exception $e) {
            DB::rollBack();

            return redirect()->back()->withInput()->with('error', 'حدث خطأ أثناء تنفيذ التحويل: '.$e->getMessage());
        }
    }

    public function destroy(int $id): \Illuminate\Http\RedirectResponse
    {
        DB::beginTransaction();

        try {
            $transfer = AccountTransfer::with(['fromAccount', 'toAccount'])->findOrFail($id);

            // Reverse the transfer
            $fromAccount = $transfer->fromAccount;
            $toAccount = $transfer->toAccount;
            $amount = $transfer->amount;

            $fromAccount->credit -= $amount;
            $fromAccount->balance += $amount;
            $fromAccount->save();

            $toAccount->debt -= $amount;
            $toAccount->balance -= $amount;
            $toAccount->save();

            SystemOperation::create([
                'user_id' => auth()->id(),
                'operation_type' => 'حذف',
                'details' => "حذف تحويل رقم [{$transfer->transfer_number}] بمبلغ {$amount}",
                'status' => 'successful',
            ]);

            $transfer->delete();

            DB::commit();

            return redirect()->back()->with('success', 'تم حذف التحويل وعكس العملية بنجاح!');
        } catch (Exception $e) {
            DB::rollBack();

            return redirect()->back()->with('error', 'حدث خطأ أثناء حذف التحويل: '.$e->getMessage());
        }
    }
}
