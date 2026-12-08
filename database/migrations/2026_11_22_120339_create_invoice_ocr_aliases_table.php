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
        Schema::create('invoice_ocr_aliases', function (Blueprint $table) {
            $table->id();
            $table->string('alias_type', 30)->default('item'); // 'item' or 'supplier'
            $table->string('invoice_text');
            $table->string('normalized_text');
            $table->unsignedBigInteger('target_id');
            $table->unsignedBigInteger('supplier_id')->nullable();
            $table->unsignedInteger('usage_count')->default(1);
            $table->timestamps();

            $table->index(['alias_type', 'normalized_text']);
            $table->index(['alias_type', 'target_id']);
        });

        // تغذية قاموس التعلم مبدئياً من العمليات السابقة المسجلة في جدول details
        if (Schema::hasTable('details') && Schema::hasTable('items')) {
            $historicalRows = DB::table('details')
                ->whereNotNull('detail')
                ->where('detail', '!=', '')
                ->where('total', '>', 0)
                ->select('detail', 'item_id', 'supplier_id', 'payment_method', 'account_id', DB::raw('COUNT(*) as cnt'))
                ->groupBy('detail', 'item_id', 'supplier_id', 'payment_method', 'account_id')
                ->get();

            $seen = [];
            foreach ($historicalRows as $row) {
                $rawText = trim((string) $row->detail);
                if ($rawText === '' || str_starts_with($rawText, 'مرتجع')) {
                    continue;
                }

                $norm = preg_replace('/[أإآ]/u', 'ا', mb_strtolower($rawText, 'UTF-8'));
                $norm = preg_replace('/ة/u', 'ه', $norm);
                $norm = preg_replace('/ى/u', 'ي', $norm);
                $norm = trim(preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $norm));
                $norm = preg_replace('/\s+/u', ' ', $norm);

                if (mb_strlen($norm, 'UTF-8') < 2) {
                    continue;
                }

                $supId = $row->payment_method !== 'cash' ? $row->account_id : $row->supplier_id;
                $key = $norm.'_'.$row->item_id;
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;

                DB::table('invoice_ocr_aliases')->insert([
                    'alias_type' => 'item',
                    'invoice_text' => mb_substr($rawText, 0, 250, 'UTF-8'),
                    'normalized_text' => mb_substr($norm, 0, 250, 'UTF-8'),
                    'target_id' => $row->item_id,
                    'supplier_id' => $supId ?: null,
                    'usage_count' => max((int) $row->cnt, 1),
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
        Schema::dropIfExists('invoice_ocr_aliases');
    }
};
