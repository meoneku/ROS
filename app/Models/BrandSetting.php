<?php

namespace App\Models;

use App\Enums\ThemePreset;
use Illuminate\Database\Eloquent\Model;

class BrandSetting extends Model
{
    protected $fillable = [
        'name',
        'tagline',
        'logo_path',
        'theme_preset',
        'currency_symbol',
        'tax_rate',
        'service_charge_rate',
        'footer_note',
    ];

    protected function casts(): array
    {
        return [
            'theme_preset' => ThemePreset::class,
            'tax_rate' => 'float',
            'service_charge_rate' => 'float',
        ];
    }
}
