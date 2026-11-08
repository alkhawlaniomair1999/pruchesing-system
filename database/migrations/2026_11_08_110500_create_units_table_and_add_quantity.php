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
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        $defaultUnits = ['كيلو', 'جرام', 'حبة', 'كرتون', 'علبة', 'كيس', 'لتر', 'جالون', 'ربطة', 'صندوق', 'باكت', 'طبق', 'شدة', 'رول', 'متر', 'خدمة'];
        $now = now();
        foreach ($defaultUnits as $unitName) {
            DB::table('units')->insert([
                'name' => $unitName,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        Schema::table('items', function (Blueprint $table) {
            $table->unsignedBigInteger('unit_id')->nullable()->after('department_id');
            $table->foreign('unit_id')->references('id')->on('units')->nullOnDelete();
        });

        Schema::table('details', function (Blueprint $table) {
            $table->decimal('quantity', 12, 3)->nullable()->after('detail');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('details', function (Blueprint $table) {
            $table->dropColumn('quantity');
        });

        Schema::table('items', function (Blueprint $table) {
            $table->dropForeign(['unit_id']);
            $table->dropColumn('unit_id');
        });

        Schema::dropIfExists('units');
    }
};
