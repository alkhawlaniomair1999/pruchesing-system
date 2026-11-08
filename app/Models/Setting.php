<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    protected $table = 'settings';

    protected $fillable = [
        'company_name',
        'establishment_name',
        'address',
        'cr_number',
        'tax_number',
        'phone',
        'email',
        'logo',
    ];

    /**
     * Get the singleton settings record.
     */
    public static function getSettings(): self
    {
        $settings = static::first();

        if (! $settings) {
            $settings = static::create([
                'company_name' => 'مطعم الجمار الرابع لتقديم الوجبات',
                'establishment_name' => 'مطعم الجمار الرابع لتقديم الوجبات',
                'address' => 'ابو عريش - حي الروضة - شارع الامير محمد بن ناصر',
                'cr_number' => '5901719945',
                'tax_number' => '310767346400003',
                'phone' => null,
                'email' => null,
                'logo' => 'assets/img/jammar2.png',
            ]);
        }

        return $settings;
    }

    /**
     * Get the public URL for the logo.
     */
    public function getLogoUrlAttribute(): string
    {
        if (! empty($this->logo)) {
            if (str_starts_with($this->logo, 'http://') || str_starts_with($this->logo, 'https://')) {
                return $this->logo;
            }

            return asset($this->logo);
        }

        return asset('assets/img/jammar2.png');
    }
}
