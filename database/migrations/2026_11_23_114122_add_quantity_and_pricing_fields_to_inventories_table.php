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
        Schema::table('inventories', function (Blueprint $table) {
            $table->string('entry_type', 20)->default('quantity')->after('year');
            $table->decimal('quantity', 14, 3)->nullable()->after('entry_type');
            $table->decimal('unit_price', 14, 4)->nullable()->after('quantity');
        });

        // الحفاظ على السجلات القديمة (مثل مخزون أكتوبر 2026) كمبالغ مباشرة دون التأثر بطريقة الإدخال الجديدة بالكمية
        DB::table('inventories')->update(['entry_type' => 'amount']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inventories', function (Blueprint $table) {
            $table->dropColumn(['entry_type', 'quantity', 'unit_price']);
        });
    }
};
