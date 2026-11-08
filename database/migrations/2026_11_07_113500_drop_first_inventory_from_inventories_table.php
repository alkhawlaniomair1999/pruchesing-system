<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasColumn('inventories', 'first_inventory')) {
            Schema::table('inventories', function (Blueprint $table) {
                $table->dropColumn('first_inventory');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasColumn('inventories', 'first_inventory')) {
            Schema::table('inventories', function (Blueprint $table) {
                $table->integer('first_inventory')->nullable()->after('year');
            });
        }
    }
};
