<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    protected $fillable = [
        'institution_name', 'short_name', 'tagline', 'phone', 'whatsapp', 'email', 'address',
        'office_hours', 'location_url', 'preregistration_url', 'logo_path', 'favicon_path',
        'logo_alt', 'hero_title', 'hero_description', 'hero_cta_label', 'hero_cta_url',
        'font_family', 'colors', 'social_links', 'contact_is_verified', 'seo_title',
        'seo_description', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'colors' => 'array',
            'social_links' => 'array',
            'contact_is_verified' => 'boolean',
        ];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate(['id' => 1], [
            'institution_name' => 'Consejo de Seguridad Ciudadana Municipal de Santo Domingo',
            'short_name' => 'CSCM-SD',
            'tagline' => 'Seguridad al servicio de la comunidad',
            'phone' => '095 956 7208',
            'hero_title' => 'Alarmas comunitarias para barrios más seguros',
            'hero_description' => 'Conoce cómo la organización vecinal y las alarmas comunitarias fortalecen la prevención en los barrios.',
            'hero_cta_label' => 'Conoce el programa',
            'hero_cta_url' => '/alarmas-comunitarias',
            'font_family' => 'system',
            'colors' => self::defaultColors(),
            'social_links' => [],
            'contact_is_verified' => false,
        ]);
    }

    public static function defaultColors(): array
    {
        return [
            'primary' => '#2A1C48',
            'secondary' => '#03B1D6',
            'success' => '#07A950',
            'danger' => '#EB2C45',
            'accent' => '#F8923A',
            'background' => '#FFFFFF',
        ];
    }

    public static function fontOptions(): array
    {
        return [
            'system' => 'Sistema (recomendado)',
            'humanist' => 'Humanista (Trebuchet)',
            'serif' => 'Serif (Georgia)',
            'rounded' => 'Redondeada (según dispositivo)',
        ];
    }

    public function themeColor(string $key): string
    {
        $value = $this->colors[$key] ?? self::defaultColors()[$key] ?? '#FFFFFF';

        return is_string($value) && preg_match('/^#[0-9A-Fa-f]{6}$/', $value)
            ? strtoupper($value)
            : (self::defaultColors()[$key] ?? '#FFFFFF');
    }

    public function cssFontFamily(): string
    {
        return match ($this->font_family) {
            'humanist' => '"Trebuchet MS", Arial, sans-serif',
            'serif' => 'Georgia, Cambria, "Times New Roman", serif',
            'rounded' => 'ui-rounded, "Arial Rounded MT Bold", system-ui, sans-serif',
            default => 'system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif',
        };
    }
}
