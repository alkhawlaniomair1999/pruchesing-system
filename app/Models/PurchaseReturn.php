<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseReturn extends Model
{
    /** @use HasFactory<\Database\Factories\PurchaseReturnFactory> */
    use HasFactory;

    protected $fillable = [
        'return_type',
        'original_detail_id',
        'linked_detail_id',
        'invoice_number',
        'item_id',
        'branch_id',
        'payment_method',
        'account_id',
        'tax',
        'supplier_id',
        'returned_quantity',
        'price_before_tax',
        'tax_amount',
        'total_amount',
        'return_date',
        'reason',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'returned_quantity' => 'decimal:3',
            'price_before_tax' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'return_date' => 'date:Y-m-d',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(items::class, 'item_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(accounts::class, 'account_id');
    }

    public function creditSupplier(): BelongsTo
    {
        return $this->belongsTo(Suppliers::class, 'account_id');
    }

    public function taxSupplier(): BelongsTo
    {
        return $this->belongsTo(Suppliers::class, 'supplier_id');
    }

    public function originalDetail(): BelongsTo
    {
        return $this->belongsTo(details::class, 'original_detail_id');
    }

    public function linkedDetail(): BelongsTo
    {
        return $this->belongsTo(details::class, 'linked_detail_id');
    }
}
