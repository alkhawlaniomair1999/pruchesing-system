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
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        // Insert standard departments
        $departments = [
            1 => ['name' => 'قسم اللحوم والدواجن', 'sort_order' => 1],
            2 => ['name' => 'قسم الخضار والفواكه', 'sort_order' => 2],
            3 => ['name' => 'قسم المواد الاولية', 'sort_order' => 3],
            4 => ['name' => 'قسم البار', 'sort_order' => 4],
            5 => ['name' => 'قسم البهارات', 'sort_order' => 5],
            6 => ['name' => 'قسم الارز', 'sort_order' => 6],
            7 => ['name' => 'قسم البلاستيكات', 'sort_order' => 7],
            8 => ['name' => 'قسم المنظفات', 'sort_order' => 8],
            9 => ['name' => 'قسم الطاقة', 'sort_order' => 9],
            10 => ['name' => 'قسم مصروفات عمومية وادارية', 'sort_order' => 10],
        ];

        foreach ($departments as $id => $dept) {
            DB::table('departments')->insert([
                'id' => $id,
                'name' => $dept['name'],
                'sort_order' => $dept['sort_order'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::table('items', function (Blueprint $table) {
            $table->unsignedBigInteger('department_id')->nullable()->after('item');
            $table->foreign('department_id')->references('id')->on('departments')->nullOnDelete();
        });

        // Assign departments according to specified ranges:
        // 1 - 12: قسم اللحوم والدواجن
        DB::table('items')->whereBetween('id', [1, 12])->update(['department_id' => 1]);
        // 13 - 15: قسم الخضار والفواكه
        DB::table('items')->whereBetween('id', [13, 15])->update(['department_id' => 2]);
        // 16 - 69: قسم المواد الاولية
        DB::table('items')->whereBetween('id', [16, 69])->update(['department_id' => 3]);
        // 70 - 80: قسم البار
        DB::table('items')->whereBetween('id', [70, 80])->update(['department_id' => 4]);
        // 81 - 103: قسم البهارات
        DB::table('items')->whereBetween('id', [81, 103])->update(['department_id' => 5]);
        // 104 - 106: قسم الارز
        DB::table('items')->whereBetween('id', [104, 106])->update(['department_id' => 6]);
        // 107 - 143: قسم البلاستيكات
        DB::table('items')->whereBetween('id', [107, 143])->update(['department_id' => 7]);
        // 144 - 171: قسم المنظفات
        DB::table('items')->whereBetween('id', [144, 171])->update(['department_id' => 8]);
        // 172 - 173: قسم الطاقة
        DB::table('items')->whereBetween('id', [172, 173])->update(['department_id' => 9]);
        // 174 - 214: قسم مصروفات عمومية وادارية
        DB::table('items')->whereBetween('id', [174, 214])->update(['department_id' => 10]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->dropForeign(['department_id']);
            $table->dropColumn('department_id');
        });

        Schema::dropIfExists('departments');
    }
};
