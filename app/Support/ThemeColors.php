<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Colores configurables de la interfaz (tablas y pantalla de venta).
 * Se guardan en settings como hex (#rrggbb); si falta o es inválido se usa el predeterminado.
 */
final class ThemeColors
{
    public const DEFAULTS = [
        'color_grid_header_bg' => '#1e3a8a',
        'color_grid_header_text' => '#ffffff',
        'color_grid_stripe' => '#3b82f6',
        'color_grid_hover' => '#f59e0b',
        'color_sales_primary' => '#16a34a',
        'color_sales_cancelled' => '#ef4444',
    ];

    public const PATTERN = '/^#[0-9a-fA-F]{6}$/';

    /**
     * @return array<string, string>
     */
    public static function current(): array
    {
        $settings = Setting::map();

        $colors = [];

        foreach (self::DEFAULTS as $key => $default) {
            $value = $settings[$key] ?? null;
            $colors[$key] = is_string($value) && preg_match(self::PATTERN, $value) ? strtolower($value) : $default;
        }

        return $colors;
    }
}
