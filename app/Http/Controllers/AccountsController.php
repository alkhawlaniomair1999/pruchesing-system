<?php

namespace App\Http\Controllers;

use App\Models\accounts;
use App\Models\Branch;
use App\Models\SystemOperation;
use Exception;
use Illuminate\Http\Request;

class AccountsController extends Controller
{
    public function index()
    {
        // تنفيذ الكود هنا
    }

    public function create()
    {
        // تنفيذ الكود هنا
    }

    public function store(Request $request)
    {
        try {
            $data = $request->account_name;
            $d_branch = $request->branch;
            $d_type = $request->type;
            $openingBalance = (float) ($request->opening_balance ?? 0);
            $account = accounts::create([
                'account' => $data,
                'debt' => $openingBalance,
                'credit' => 0,
                'balance' => $openingBalance,
                'branch_id' => $d_branch,
                'type' => $d_type,
            ]);
            $br = Branch::where('id', $d_branch)->first();
            SystemOperation::create([
                'user_id' => auth()->id(),
                'operation_type' => 'إضافة',
                'details' => 'إضافة حساب جديد: '.$account->account.', الفرع: '.$br->branch.', الرصيد الافتتاحي: '.$openingBalance,
                'status' => 'successful',
            ]);

            return redirect()->back()->with('success', 'تم إنشاء الحساب بنجاح!');
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'حدث خطأ أثناء إنشاء الحساب.');
        }
    }

    public function show(accounts $accounts)
    {
        // تنفيذ الكود هنا
    }

    public function edit(accounts $accounts)
    {
        // تنفيذ الكود هنا
    }

    public function update(Request $request)
    {
        try {
            $b1['account'] = $request->newName;
            $b1['type'] = $request->type;

            accounts::where('id', $request->id)->update($b1);

            SystemOperation::create([
                'user_id' => auth()->id(),
                'operation_type' => 'تعديل',
                'details' => 'تعديل حساب: '.$request->newName.', النوع الجديد: '.$request->type,
                'status' => 'successful',
            ]);

            return redirect()->back()->with('success', 'تم تحديث الحساب بنجاح!');
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'حدث خطأ أثناء تحديث الحساب.');
        }
    }

    public function destroy($id)
    {
        try {
            $account = accounts::findOrFail($id);
            $accountName = $account->account;
            $account->delete();

            SystemOperation::create([
                'user_id' => auth()->id(),
                'operation_type' => 'حذف',
                'details' => 'حذف حساب: '.$accountName,
                'status' => 'successful',
            ]);

            return redirect()->back()->with('success', 'تم حذف الحساب بنجاح!');
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'حدث خطأ أثناء حذف الحساب.');
        }
    }
}
