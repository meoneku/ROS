<?php

namespace App\Enums;

enum ThemePreset: string
{
    case Matcha = 'matcha';
    case Terracotta = 'terracotta';
    case Coastal = 'coastal';

    public function label(): string
    {
        return match ($this) {
            self::Matcha => 'Sage Matcha (Kalem Alami)',
            self::Terracotta => 'Terracotta Hangat (Bistro)',
            self::Coastal => 'Coastal Slate (Modern Minimal)',
        };
    }

    public function hexPreview(): string
    {
        return match ($this) {
            self::Matcha => '#5F7A61',
            self::Terracotta => '#B85A3A',
            self::Coastal => '#3B6E75',
        };
    }
}
