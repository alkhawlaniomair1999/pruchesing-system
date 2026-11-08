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
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('company_name')->default('مطعم الجمار الرابع لتقديم الوجبات');
            $table->string('establishment_name')->nullable()->default('مطعم الجمار الرابع لتقديم الوجبات');
            $table->string('address')->nullable()->default('ابو عريش - حي الروضة - شارع الامير محمد بن ناصر');
            $table->string('cr_number')->nullable()->default('5901719945');
            $table->string('tax_number')->nullable()->default('310767346400003');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('logo')->nullable()->default('assets/img/jammar2.png');
            $table->timestamps();
        });

        // Insert initial default record
        DB::table('settings')->insert([
            'company_name' => 'مطعم الجمار الرابع لتقديم الوجبات',
            'establishment_name' => 'مطعم الجمار الرابع لتقديم الوجبات',
            'address' => 'ابو عريش - حي الروضة - شارع الامير محمد بن ناصر',
            'cr_number' => '5901719945',
            'tax_number' => '310767346400003',
            'phone' => null,
            'email' => null,
            'logo' => 'assets/img/jammar2.png',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
