<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Redirect;
use App\Services\MediaLibraryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RedirectAdminController extends Controller
{
    public const STATES = ['' => 'Todos', 'activos' => 'Activos', 'pausados' => 'Pausados'];

    public function index(Request $request): View
    {
        $editing = $request->integer('edit')
            ? Redirect::query()->findOrFail($request->integer('edit'))
            : new Redirect(['is_active' => true]);
        abort_if($editing->exists && $request->user()->cannot('redirects.update'), 403);

        $search = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $state = array_key_exists((string) $request->query('estado'), self::STATES) ? (string) $request->query('estado') : '';

        $query = Redirect::query()->latest('id');

        if ($search !== '') {
            $term = '%'.addcslashes($search, '%_\\').'%';
            $query->where(fn ($q) => $q->where('slug', 'like', $term)
                ->orWhere('destination', 'like', $term)
                ->orWhere('description', 'like', $term));
        }

        match ($state) {
            'activos' => $query->where('is_active', true),
            'pausados' => $query->where('is_active', false),
            default => null,
        };

        $items = $query->paginate(15)->withQueryString();
        $selected = $request->integer('sel') ? Redirect::query()->find($request->integer('sel')) : null;

        return view('admin.redirects.index', [
            'items' => $items,
            'editing' => $editing,
            'selected' => $editing->exists ? $editing : ($selected ?? $items->first()),
            // El formulario se muestra al crear, al editar o si hubo errores de validación.
            'showForm' => $editing->exists || ($request->user()->can('redirects.create')
                && ($request->boolean('nuevo') || session()->has('errors') || Redirect::query()->doesntExist())),
            'search' => $search,
            'state' => $state,
            'total' => Redirect::query()->count(),
        ]);
    }

    public function store(Request $request, MediaLibraryService $media): RedirectResponse
    {
        $validated = $this->validateRedirect($request);
        $redirect = new Redirect($validated);
        $redirect->created_by = $request->user()->id;
        $redirect->updated_by = $request->user()->id;

        if ($request->hasFile('qr_file')) {
            $asset = $media->store($request->file('qr_file'), $request->user(), 'QR '.$validated['slug'], 'Código QR para '.$validated['slug']);
            $redirect->qr_path = $asset->custom_properties['path'];
        }

        $redirect->save();
        $this->logChange($request, 'Creó un enlace corto.', $redirect);

        return to_route('admin.redirects.index')->with('status', 'Enlace corto guardado.')
            ->with('active_redirect_tab', 'form');
    }

    public function update(Request $request, Redirect $redirect, MediaLibraryService $media): RedirectResponse
    {
        $validated = $this->validateRedirect($request, $redirect);
        $redirect->fill($validated);
        $redirect->updated_by = $request->user()->id;

        if ($request->hasFile('qr_file')) {
            $asset = $media->store($request->file('qr_file'), $request->user(), 'QR '.$validated['slug'], 'Código QR para '.$validated['slug']);
            $redirect->qr_path = $asset->custom_properties['path'];
        }

        $redirect->save();
        $this->logChange($request, 'Actualizó un enlace corto.', $redirect);

        return to_route('admin.redirects.index', ['sel' => $redirect->id])->with('status', 'Enlace corto actualizado.')
            ->with('active_redirect_tab', 'form');
    }

    public function destroy(Request $request, Redirect $redirect): RedirectResponse
    {
        $redirect->delete();
        $this->logChange($request, 'Eliminó un enlace corto.', $redirect);

        return back()->with('status', 'Enlace corto eliminado.')
            ->with('active_redirect_tab', $request->input('active_tab') === 'links' ? 'links' : 'form');
    }

    private function validateRedirect(Request $request, ?Redirect $redirect = null): array
    {
        return $request->validate([
            'slug' => ['required', 'string', 'alpha_dash:ascii', 'max:100', Rule::unique('redirects', 'slug')->ignore($redirect?->id)],
            'destination' => ['required', 'string', 'max:2048', function (string $attribute, mixed $value, \Closure $fail): void {
                $value = (string) $value;
                if (str_starts_with($value, '/')) {
                    if (str_starts_with($value, '//') || preg_match('/[\x00-\x20\\\\]/', $value) || preg_match('~^/admin(?:/|$)~i', $value) || preg_match('~^/r(?:/|$)~i', $value)) {
                        $fail('El destino interno no puede ser administrativo, recursivo ni una ruta de protocolo externo.');
                    }

                    return;
                }

                $parts = parse_url($value);
                if (! filter_var($value, FILTER_VALIDATE_URL) || strtolower($parts['scheme'] ?? '') !== 'https' || empty($parts['host'] ?? null) || isset($parts['user']) || isset($parts['pass'])) {
                    $fail('El destino externo debe ser una dirección HTTPS válida.');
                }
            }],
            'description' => ['nullable', 'string', 'max:180'],
            'is_active' => ['nullable', 'boolean'],
            'qr_file' => ['nullable', 'file', 'mimes:png', 'max:2048'],
        ]);
    }

    private function logChange(Request $request, string $message, Redirect $redirect): void
    {
        activity('redirects')->causedBy($request->user())->withProperties([
            'redirect_id' => $redirect->id,
            'slug' => $redirect->slug,
            'destination_host' => parse_url($redirect->destination, PHP_URL_HOST),
        ])->log($message);
    }
}
