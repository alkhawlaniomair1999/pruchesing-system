<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // جعل حقل الحساب (account) قابلاً لأن يكون فارغاً في جدول سندات الدفع لدعم قيود الرصيد السابق المدين
        Schema::table('payments', function (Blueprint $table) {
            $table->unsignedBigInteger('account')->nullable()->change();
        });

        $suppliers = DB::table('suppliers')->get();

        foreach ($suppliers as $s) {
            // مجموع الحركات الدائنة المسجلة للمورد من بداية شهر 11 (2026-11-01)
            $novDetailsCredit = (float) DB::table('details')
                ->where('account_id', $s->id)
                ->where('payment_method', '!=', 'cash')
                ->whereDate('date', '>=', '2026-11-01')
                ->sum('total');

            $novSuppliesCredit = (float) DB::table('supply_details')
                ->where('supplier_id', $s->id)
                ->where('payment_type', 'credit')
                ->whereDate('date', '>=', '2026-11-01')
                ->sum('amount');

            $novCredit = round($novDetailsCredit + $novSuppliesCredit, 2);

            // مجموع الحركات المدينة (السداد) المسجلة للمورد من بداية شهر 11 (2026-11-01)
            $novDebit = round((float) DB::table('payments')
                ->where('supplier', $s->id)
                ->whereDate('date', '>=', '2026-11-01')
                ->sum('amount'), 2);

            // الحركات السابقة الموجودة مسبقاً قبل شهر 11 (إن وجدت)
            $existingPrevCredit = round(
                (float) DB::table('details')
                    ->where('account_id', $s->id)
                    ->where('payment_method', '!=', 'cash')
                    ->whereDate('date', '<', '2026-11-01')
                    ->sum('total')
                +
                (float) DB::table('supply_details')
                    ->where('supplier_id', $s->id)
                    ->where('payment_type', 'credit')
                    ->whereDate('date', '<', '2026-11-01')
                    ->sum('amount'),
                2
            );

            $existingPrevDebit = round((float) DB::table('payments')
                ->where('supplier', $s->id)
                ->whereDate('date', '<', '2026-11-01')
                ->sum('amount'), 2);

            $currentDebt = round((float) $s->debt, 2);
            $currentCredit = round((float) $s->credit, 2);
            $currentBalance = round((float) $s->balance, 2);

            // إذا كان المورد لديه رصيد سالب (دائن) ولكن حقلي المدين والدائن = 0، نصحح حقل الدائن ليطابق الرصيد مع الحفاظ على الرصيد الحالي
            if ($currentDebt == 0.0 && $currentCredit == 0.0 && $currentBalance != 0.0) {
                if ($currentBalance < 0) {
                    $currentCredit = round(abs($currentBalance), 2);
                } else {
                    $currentDebt = round($currentBalance, 2);
                }
                DB::table('suppliers')->where('id', $s->id)->update([
                    'debt' => $currentDebt,
                    'credit' => $currentCredit,
                ]);
            }

            // حساب الرصيد السابق (المدين والدائن) قبل 2026-11-01 الذي لم يُسجل كحركة بعد
            $missingPrevCredit = round($currentCredit - $novCredit - $existingPrevCredit, 2);
            $missingPrevDebit = round($currentDebt - $novDebit - $existingPrevDebit, 2);

            if ($missingPrevCredit > 0) {
                DB::table('supply_details')->insert([
                    'supplier_id' => $s->id,
                    'amount' => $missingPrevCredit,
                    'payment_type' => 'credit',
                    'details' => 'رصيد سابق (دائن)',
                    'account_name' => null,
                    'date' => '2026-10-31',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            if ($missingPrevDebit > 0) {
                DB::table('payments')->insert([
                    'supplier' => $s->id,
                    'account' => null,
                    'amount' => $missingPrevDebit,
                    'date' => '2026-10-31',
                    'details' => 'رصيد سابق (مدين)',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('supply_details')
            ->where('date', '2026-10-31')
            ->where('details', 'رصيد سابق (دائن)')
            ->delete();

        DB::table('payments')
            ->where('date', '2026-10-31')
            ->where('details', 'رصيد سابق (مدين)')
            ->delete();
    }
};
