<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class inventories extends Model
{
    use HasFactory;

    protected $fillable = ['item_id', 'branch_id', 'month', 'year', 'last_inventory', 'updated_at', 'created_at'];
}
