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
        if (! Schema::hasColumn('casher_procs', 'box_account_id')) {
            Schema::table('casher_procs', function (Blueprint $table) {
                $table->unsignedBigInteger('box_account_id')->nullable()->after('cash');
                $table->foreign('box_account_id')->references('id')->on('accounts')->nullOnDelete();
            });
        }

        // جلب حساب الصندوق 1 (بسام) والصندوق 2 (عمران)
        $box1 = DB::table('accounts')
            ->where('type', 'box')
            ->where(function ($q) {
                $q->where('id', 4)->orWhere('account', 'like', '%بسام%')->orWhere('account', 'like', '%صندوق 1%');
            })
            ->orderBy('id')
            ->first();

        $box2 = DB::table('accounts')
            ->where('type', 'box')
            ->where(function ($q) {
                $q->where('id', 5)->orWhere('account', 'like', '%عمران%')->orWhere('account', 'like', '%صندوق 2%');
            })
            ->orderBy('id')
            ->first();

        if ($box1 && $box2) {
            // الكاشير بسام والكاشير أحمد نصر -> الصندوق 1 (بسام)
            $bassamAndAhmedIds = DB::table('cashers')
                ->where('casher', 'like', '%بسام%')
                ->orWhere('casher', 'like', '%احمد%')
                ->orWhere('casher', 'like', '%أحمد%')
                ->pluck('id')
                ->toArray();

            // الكاشير عمران -> الصندوق 2 (عمران)
            $omranIds = DB::table('cashers')
                ->where('casher', 'like', '%عمران%')
                ->pluck('id')
                ->toArray();

            // تحديث السجلات المدخلة من بداية شهر نوفمبر
            if (! empty($bassamAndAhmedIds)) {
                DB::table('casher_procs')
                    ->where('date', '>=', '2026-11-01')
                    ->whereIn('casher_id', $bassamAndAhmedIds)
                    ->update(['box_account_id' => $box1->id]);
            }

            if (! empty($omranIds)) {
                // حساب مجموع الكاش الخاص بعمران من بداية نوفمبر والذي كان قد أُضيف خطأً إلى الصندوق الأول
                $omranCashSum = (float) DB::table('casher_procs')
                    ->where('date', '>=', '2026-11-01')
                    ->whereIn('casher_id', $omranIds)
                    ->sum('cash');

                DB::table('casher_procs')
                    ->where('date', '>=', '2026-11-01')
                    ->whereIn('casher_id', $omranIds)
                    ->update(['box_account_id' => $box2->id]);

                if ($omranCashSum > 0) {
                    // خصم كاش عمران من الصندوق 1 (بسام) وإضافته إلى الصندوق 2 (عمران)
                    $newBox1Debt = round((float) $box1->debt - $omranCashSum, 2);
                    $newBox1Balance = round((float) $box1->balance - $omranCashSum, 2);
                    DB::table('accounts')->where('id', $box1->id)->update([
                        'debt' => $newBox1Debt,
                        'balance' => $newBox1Balance,
                        'updated_at' => now(),
                    ]);

                    $newBox2Debt = round((float) $box2->debt + $omranCashSum, 2);
                    $newBox2Balance = round((float) $box2->balance + $omranCashSum, 2);
                    DB::table('accounts')->where('id', $box2->id)->update([
                        'debt' => $newBox2Debt,
                        'balance' => $newBox2Balance,
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('casher_procs', 'box_account_id')) {
            Schema::table('casher_procs', function (Blueprint $table) {
                $table->dropForeign(['box_account_id']);
                $table->dropColumn('box_account_id');
            });
        }
    }
};
