<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Department extends Model
{
    use HasFactory;

    protected $table = 'departments';

    protected $fillable = [
        'name',
        'sort_order',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(items::class, 'department_id');
    }

    /**
     * تحديد ما إذا كان القسم مستثنى من تقارير قائمة الدخل والمخزون (مثل قسم مسحوبات ومصروفات مستحقة).
     */
    public static function isExcludedFromIncomeAndInventory(?int $id, ?string $name): bool
    {
        if ($id === 29) {
            return true;
        }

        $trimmed = trim((string) $name);
        if ($trimmed === '') {
            return false;
        }

        return str_contains($trimmed, 'مسحوبات')
            || str_contains($trimmed, 'مصروفات مستحقة')
            || str_contains($trimmed, 'مصروفات مستحقه');
    }
}
