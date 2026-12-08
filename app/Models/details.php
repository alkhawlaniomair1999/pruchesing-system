<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class details extends Model
{
    use HasFactory;

    public const CASHIER_ACCOUNT_ID = 0;

    public const CASHIER_ACCOUNT_NAME = 'حساب كاشير';

    protected $fillable = ['detail', 'quantity', 'invoice_number', 'total', 'tax', 'price', 'payment_method', 'date', 'item_id', 'branch_id', 'account_id', 'supplier_id', 'updated_at', 'created_at'];

    public function item(): BelongsTo
    {
        return $this->belongsTo(items::class, 'item_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    /**
     * الحساب النقدي (عند الدفع نقداً يكون account_id رقم الحساب).
     */
    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(accounts::class, 'account_id');
    }

    /**
     * المورد (عند الدفع آجلاً يكون account_id رقم المورد).
     */
    public function creditSupplier(): BelongsTo
    {
        return $this->belongsTo(Suppliers::class, 'account_id');
    }

    public function taxSupplier(): BelongsTo
    {
        return $this->belongsTo(Suppliers::class, 'supplier_id');
    }
}
