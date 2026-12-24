<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    protected $fillable = [
        'institution_name', 'short_name', 'tagline', 'phone', 'whatsapp', 'email', 'address',
        'office_hours', 'map_embed_url', 'logo_path', 'favicon_path',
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

    /** Dominios de WhatsApp aceptados como enlace (grupos, canales y chats). */
    public const WHATSAPP_HOSTS = ['chat.whatsapp.com', 'wa.me', 'whatsapp.com', 'www.whatsapp.com', 'api.whatsapp.com'];

    /**
     * Extrae la dirección de un mapa de Google Maps a partir del <iframe>
     * copiado de «Compartir → Insertar un mapa» o de su enlace. Devuelve
     * null si no es un mapa incrustable de Google. Nunca se guarda el HTML
     * pegado: solo esta dirección validada.
     */
    public static function extractMapEmbed(?string $input): ?string
    {
        $input = trim((string) $input);

        if ($input === '') {
            return null;
        }

        if (preg_match('/\bsrc\s*=\s*(["\'])(.*?)\1/is', $input, $match)) {
            $input = $match[2];
        }

        $url = trim(html_entity_decode($input, ENT_QUOTES | ENT_HTML5));
        $parts = parse_url($url);

        if ($parts === false || strtolower($parts['scheme'] ?? '') !== 'https' || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        $host = strtolower($parts['host'] ?? '');
        $path = $parts['path'] ?? '';

        if (! in_array($host, ['www.google.com', 'google.com', 'maps.google.com'], true) || ! str_starts_with($path, '/maps/embed')) {
            return null;
        }

        return strlen($url) <= 2048 && ! preg_match('/[\s"\'<>]/', $url) ? $url : null;
    }

    /**
     * ¿El valor es un enlace HTTPS de WhatsApp (grupo, canal o chat)?
     */
    public static function isWhatsappLink(?string $value): bool
    {
        $parts = parse_url(trim((string) $value));

        return is_array($parts)
            && strtolower($parts['scheme'] ?? '') === 'https'
            && in_array(strtolower($parts['host'] ?? ''), self::WHATSAPP_HOSTS, true)
            && ! isset($parts['user']) && ! isset($parts['pass']);
    }

    public function whatsappIsLink(): bool
    {
        return self::isWhatsappLink($this->whatsapp);
    }

    /**
     * Enlace que abre WhatsApp: el enlace guardado o wa.me con el número
     * (los números que empiezan con 0 se convierten al prefijo de Ecuador).
     */
    public function whatsappUrl(): ?string
    {
        if (blank($this->whatsapp)) {
            return null;
        }

        if ($this->whatsappIsLink()) {
            return trim($this->whatsapp);
        }

        $digits = preg_replace('/\D/', '', $this->whatsapp);

        if (str_starts_with($digits, '0')) {
            $digits = '593'.substr($digits, 1);
        }

        return $digits !== '' ? 'https://wa.me/'.$digits : null;
    }

    /**
     * Abre la dirección en Google Maps (para el botón bajo el mapa).
     */
    public function mapsSearchUrl(): ?string
    {
        return filled($this->address)
            ? 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($this->address.', Santo Domingo, Ecuador')
            : null;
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
