<?php

namespace Database\Factories;

use App\Models\SettlementDiscount;
use App\Models\Suppliers;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\SettlementDiscount>
 */
class SettlementDiscountFactory extends Factory
{
    protected $model = SettlementDiscount::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'invoice_number' => (string) fake()->numberBetween(1000, 9999),
            'supplier_id' => Suppliers::query()->value('id') ?? 1,
            'original_invoice_total' => 1000.00,
            'discount_amount' => 50.00,
            'discount_date' => now()->format('Y-m-d'),
            'notes' => 'خصم سداد تجريبي',
        ];
    }
}
