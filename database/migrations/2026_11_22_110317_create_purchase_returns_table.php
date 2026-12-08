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
        Schema::create('purchase_returns', function (Blueprint $table) {
            $table->id();
            $table->string('return_type')->default('item'); // 'invoice' or 'item'
            $table->unsignedBigInteger('original_detail_id')->nullable();
            $table->unsignedBigInteger('linked_detail_id')->nullable();
            $table->string('invoice_number')->nullable();
            $table->unsignedBigInteger('item_id');
            $table->unsignedBigInteger('branch_id');
            $table->string('payment_method'); // 'cash' or 'credit'
            $table->unsignedBigInteger('account_id');
            $table->string('tax')->default('False'); // 'True' or 'False'
            $table->unsignedBigInteger('supplier_id')->nullable();
            $table->decimal('returned_quantity', 12, 3)->nullable();
            $table->decimal('price_before_tax', 12, 2);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2);
            $table->date('return_date');
            $table->string('reason')->nullable();
            $table->timestamps();

            $table->foreign('original_detail_id')->references('id')->on('details')->nullOnDelete();
            $table->foreign('linked_detail_id')->references('id')->on('details')->nullOnDelete();
            $table->foreign('item_id')->references('id')->on('items')->cascadeOnDelete();
            $table->foreign('branch_id')->references('id')->on('branches')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchase_returns');
    }
};
