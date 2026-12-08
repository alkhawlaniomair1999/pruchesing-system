<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class casher_procs extends Model
{
    use HasFactory;

    protected $fillable = [
        'total',
        'date',
        'bank',
        'cash',
        'box_account_id',
        'out',
        'plus',
        'casher_id',
        'updated_at',
        'created_at',
    ];

    public function casher(): BelongsTo
    {
        return $this->belongsTo(cashers::class);
    }

    public function boxAccount(): BelongsTo
    {
        return $this->belongsTo(accounts::class, 'box_account_id');
    }
}
