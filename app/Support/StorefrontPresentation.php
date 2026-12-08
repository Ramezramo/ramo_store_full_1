<?php

declare(strict_types=1);

namespace App\Support;

final class StorefrontPresentation
{
    public static function attributeLabels(bool $arabic): array
    {
        return $arabic ? [
            'color' => 'اللون',
            'colour' => 'اللون',
            'size' => 'المقاس',
            'material' => 'الخامة',
            'style' => 'الشكل',
        ] : [];
    }

    public static function valueLabels(bool $arabic): array
    {
        if (!$arabic) {
            return [];
        }

        $colors = ['black', 'white', 'blue', 'red', 'green', 'brown', 'beige', 'navy', 'grey', 'gray', 'cream', 'khaki', 'tan'];
        $labels = array_combine($colors, array_map(fn ($color) => StorefrontLabels::color($color, true), $colors));

        return $labels + ['full size' => 'كامل', 'silver' => 'فضي', 'gold' => 'ذهبي', 'nude' => 'بيج', 'sand' => 'رملي', 'pink' => 'وردي'];
    }

    public static function attributeLabel(string $key, bool $arabic): string
    {
        return self::attributeLabels($arabic)[strtolower(trim($key))] ?? $key;
    }

    public static function attributeValue(string $value, bool $arabic): string
    {
        return self::valueLabels($arabic)[strtolower(trim($value))] ?? $value;
    }

    public static function paymentMethod(?string $method, ?string $fallback, bool $arabic): string
    {
        $labels = $arabic ? [
            'cod' => 'الدفع عند الاستلام',
            'vodafone_cash' => 'فودافون كاش',
            'bank_transfer' => 'تحويل بنكي',
            'fawry' => 'فوري',
            'credit_card' => 'كارت بنكي',
            'manual_wallet' => 'محفظة إلكترونية',
            'manual_instapay' => 'إنستاباي',
        ] : [];

        return $labels[$method ?? ''] ?? ($fallback ?: ($arabic ? 'غير محدد' : 'Not specified'));
    }
}
