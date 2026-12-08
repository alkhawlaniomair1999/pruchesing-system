<?php

namespace Database\Factories;

use App\Models\accounts;
use App\Models\Branch;
use App\Models\items;
use App\Models\PurchaseReturn;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\PurchaseReturn>
 */
class PurchaseReturnFactory extends Factory
{
    protected $model = PurchaseReturn::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'return_type' => 'item',
            'original_detail_id' => null,
            'linked_detail_id' => null,
            'invoice_number' => (string) fake()->numberBetween(1000, 9999),
            'item_id' => items::query()->value('id') ?? 1,
            'branch_id' => Branch::query()->value('id') ?? 1,
            'payment_method' => 'cash',
            'account_id' => accounts::query()->value('id') ?? 1,
            'tax' => 'True',
            'supplier_id' => null,
            'returned_quantity' => 1,
            'price_before_tax' => 100.00,
            'tax_amount' => 15.00,
            'total_amount' => 115.00,
            'return_date' => now()->format('Y-m-d'),
            'reason' => 'مرتجع تجريبي',
        ];
    }
}
