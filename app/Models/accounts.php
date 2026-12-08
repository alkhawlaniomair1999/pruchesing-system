<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class accounts extends Model
{
    use HasFactory;

    protected $fillable = ['account', 'debt', 'credit', 'balance', 'type', 'branch_id', 'updated_at', 'created_at'];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function financialOperations(): MorphMany
    {
        return $this->morphMany(FinancialOperation::class, 'related');
    }
}
