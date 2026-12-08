<?php

namespace Database\Factories;

use App\Models\InvoiceOcrAlias;
use App\Models\items;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\InvoiceOcrAlias>
 */
class InvoiceOcrAliasFactory extends Factory
{
    protected $model = InvoiceOcrAlias::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $text = 'صنف فاتورة تجريبي '.fake()->numberBetween(10, 99);

        return [
            'alias_type' => 'item',
            'invoice_text' => $text,
            'normalized_text' => InvoiceOcrAlias::normalizeText($text),
            'target_id' => items::query()->value('id') ?? 1,
            'supplier_id' => null,
            'usage_count' => 1,
        ];
    }
}
