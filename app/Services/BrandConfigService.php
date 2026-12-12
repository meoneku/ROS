<?php

namespace App\Services;

use App\Enums\ThemePreset;
use App\Models\Branch;
use App\Models\BrandSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class BrandConfigService
{
    private const CACHE_KEY = 'ros.brand_setting.v2';

    public function get(): BrandSetting
    {
        // Cache raw attributes because Laravel 13 restricts unserializing arbitrary PHP objects from cache.
        $attributes = Cache::remember(
            self::CACHE_KEY,
            3600,
            fn (): array => $this->loadOrCreateFromDatabase()->getAttributes(),
        );

        if (! is_array($attributes)) {
            Cache::forget(self::CACHE_KEY);

            return $this->loadOrCreateFromDatabase();
        }

        return (new BrandSetting)->newFromBuilder($attributes);
    }

    public function update(array $data): BrandSetting
    {
        $setting = $this->loadOrCreateFromDatabase();
        $setting->fill($data);
        $setting->save();

        Cache::forget(self::CACHE_KEY);

        return $setting->fresh();
    }

    public function resolveForBranch(?Branch $branch = null): array
    {
        $setting = $this->get();

        return [
            'name' => $branch ? $branch->displayName($setting) : $setting->name,
            'global_name' => $setting->name,
            'tagline' => $branch ? $branch->displayTagline($setting) : $setting->tagline,
            'logo_url' => $setting->logo_path ? Storage::disk('public')->url($setting->logo_path) : null,
            'theme_preset' => $setting->theme_preset instanceof ThemePreset
                ? $setting->theme_preset->value
                : (string) $setting->theme_preset,
            'currency_symbol' => $setting->currency_symbol,
            'tax_rate' => (float) $setting->tax_rate,
            'service_charge_rate' => (float) $setting->service_charge_rate,
            'footer_note' => $setting->footer_note,
        ];
    }

    public function formatMoney(int $amount, ?string $symbol = null): string
    {
        $prefix = $symbol ?? $this->get()->currency_symbol;

        return $prefix.' '.number_format($amount, 0, ',', '.');
    }

    private function loadOrCreateFromDatabase(): BrandSetting
    {
        return BrandSetting::query()->first() ?? BrandSetting::query()->create([
            'name' => 'Kopi & Dapur Senja',
            'tagline' => 'Racikan Nusantara & Kopi Rumahan',
            'theme_preset' => ThemePreset::Matcha,
            'currency_symbol' => 'Rp',
            'tax_rate' => 10.00,
            'service_charge_rate' => 5.00,
            'footer_note' => 'Terima kasih sudah berkunjung. Pembayaran dilakukan di kasir setelah selesai bersantap.',
        ]);
    }
}
