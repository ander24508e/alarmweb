<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PageSection;
use App\Models\SiteSetting;
use App\Services\MediaLibraryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SiteSettingsController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings.general', ['settings' => SiteSetting::current()]);
    }

    public function update(Request $request, MediaLibraryService $media): RedirectResponse
    {
        $validated = $request->validate([
            'institution_name' => ['required', 'string', 'max:180'],
            'short_name' => ['required', 'string', 'max:40'],
            'tagline' => ['required', 'string', 'max:180'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[+0-9() .-]*$/'],
            'whatsapp' => ['nullable', 'string', 'max:255', function (string $attribute, mixed $value, \Closure $fail): void {
                $value = trim((string) $value);
                if (! preg_match('/^[+0-9() .-]{7,40}$/', $value) && ! SiteSetting::isWhatsappLink($value)) {
                    $fail('Escribe un número de teléfono o un enlace de WhatsApp (por ejemplo https://chat.whatsapp.com/…).');
                }
            }],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'office_hours' => ['nullable', 'string', 'max:180'],
            'map_embed' => ['nullable', 'string', 'max:5000', function (string $attribute, mixed $value, \Closure $fail): void {
                if (filled($value) && SiteSetting::extractMapEmbed((string) $value) === null) {
                    $fail('Pega el código «Insertar un mapa» de Google Maps (empieza con <iframe src="https://www.google.com/maps/embed…).');
                }
            }],
            'hero_title' => ['required', 'string', 'max:180'],
            'hero_description' => ['required', 'string', 'max:1200'],
            'hero_cta_label' => ['required', 'string', 'max:80'],
            'hero_cta_url' => ['required', 'string', 'max:2048', function (string $attribute, mixed $value, \Closure $fail): void {
                $value = (string) $value;
                if (str_starts_with($value, '/')) {
                    if (str_starts_with($value, '//') || preg_match('/[\x00-\x20\\\\]/', $value) || preg_match('~^/admin(?:/|$)~i', $value)) {
                        $fail('El botón principal debe dirigir a una ruta pública segura.');
                    }

                    return;
                }

                $parts = parse_url($value);
                if (! filter_var($value, FILTER_VALIDATE_URL) || strtolower($parts['scheme'] ?? '') !== 'https' || empty($parts['host'] ?? null) || isset($parts['user']) || isset($parts['pass'])) {
                    $fail('El botón principal debe usar una ruta pública o un enlace HTTPS válido.');
                }
            }],
            'logo_alt' => ['required', 'string', 'max:180'],
            'social_links.facebook' => ['nullable', 'url', 'starts_with:https://'],
            'social_links.instagram' => ['nullable', 'url', 'starts_with:https://'],
            'social_links.youtube' => ['nullable', 'url', 'starts_with:https://'],
            'social_links.tiktok' => ['nullable', 'url', 'starts_with:https://'],
            'logo_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'favicon_file' => ['nullable', 'image', 'mimes:png,webp', 'max:2048'],
            'contact_is_verified' => ['nullable', 'boolean'],
        ]);

        $settings = SiteSetting::current();
        $settings->fill([
            'institution_name' => $validated['institution_name'],
            'short_name' => $validated['short_name'],
            'tagline' => $validated['tagline'],
            'phone' => $validated['phone'] ?? null,
            'whatsapp' => filled($validated['whatsapp'] ?? null) ? trim($validated['whatsapp']) : null,
            'email' => $validated['email'] ?? null,
            'address' => $validated['address'] ?? null,
            'office_hours' => $validated['office_hours'] ?? null,
            'map_embed_url' => SiteSetting::extractMapEmbed($validated['map_embed'] ?? null),
            'hero_title' => $validated['hero_title'],
            'hero_description' => $validated['hero_description'],
            'hero_cta_label' => $validated['hero_cta_label'],
            'hero_cta_url' => $validated['hero_cta_url'],
            'logo_alt' => $validated['logo_alt'],
            'social_links' => array_filter($validated['social_links'] ?? []),
            'contact_is_verified' => (bool) ($validated['contact_is_verified'] ?? false),
            'updated_by' => $request->user()->id,
        ]);

        if ($request->hasFile('logo_file')) {
            $asset = $media->store($request->file('logo_file'), $request->user(), 'Logotipo institucional', $validated['logo_alt']);
            $settings->logo_path = $asset->custom_properties['path'];
        }

        if ($request->hasFile('favicon_file')) {
            $asset = $media->store($request->file('favicon_file'), $request->user(), 'Favicon institucional', '');
            $settings->favicon_path = $asset->custom_properties['path'];
        }

        $settings->save();

        activity('settings')->causedBy($request->user())->withProperties([
            'fields' => array_keys($validated),
        ])->log('Actualizó la configuración institucional.');

        return back()->with('status', 'Configuración institucional guardada.')
            ->with('active_settings_tab', $request->input('active_tab', 'identity'));
    }

    public function appearance(): View
    {
        return view('admin.settings.appearance', [
            'settings' => SiteSetting::current(),
            'fonts' => SiteSetting::fontOptions(),
            'defaults' => SiteSetting::defaultColors(),
            'sections' => PageSection::query()->orderBy('position')->get(),
        ]);
    }

    public function updateAppearance(Request $request): RedirectResponse
    {
        $colorRule = ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'];
        $validated = $request->validate([
            'colors' => ['required', 'array'],
            'colors.primary' => $colorRule,
            'colors.secondary' => $colorRule,
            'colors.success' => $colorRule,
            'colors.danger' => $colorRule,
            'colors.accent' => $colorRule,
            'colors.background' => $colorRule,
            'font_family' => ['required', Rule::in(array_keys(SiteSetting::fontOptions()))],
        ]);

        $settings = SiteSetting::current();
        $settings->update([
            'colors' => array_map('strtoupper', $validated['colors']),
            'font_family' => $validated['font_family'],
            'updated_by' => $request->user()->id,
        ]);

        activity('settings')->causedBy($request->user())->withProperties([
            'fields' => ['colors', 'font_family'],
        ])->log('Actualizó la apariencia institucional.');

        return back()->with('status', 'Apariencia guardada. Los cambios ya están publicados.')
            ->with('active_appearance_tab', 'theme');
    }

    public function updateSections(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'sections' => ['required', 'array'],
            'sections.*.is_visible' => ['required', 'boolean'],
            'sections.*.position' => ['required', 'integer', 'min:0', 'max:1000'],
        ]);

        foreach ($validated['sections'] as $id => $data) {
            PageSection::query()->whereKey($id)->update([
                'is_visible' => (bool) $data['is_visible'],
                'position' => $data['position'],
            ]);
        }

        activity('settings')->causedBy($request->user())->withProperties([
            'section_ids' => array_map('intval', array_keys($validated['sections'])),
        ])->log('Actualizó el orden y visibilidad de las secciones públicas.');

        return back()->with('status', 'Orden y visibilidad de secciones guardados.')
            ->with('active_appearance_tab', 'sections');
    }
}
