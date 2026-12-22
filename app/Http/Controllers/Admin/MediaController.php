<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContentItem;
use App\Models\Redirect;
use App\Models\SiteSetting;
use App\Services\MediaLibraryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class MediaController extends Controller
{
    public const KINDS = ['' => 'Todos los archivos', 'imagenes' => 'Imágenes', 'documentos' => 'Documentos PDF'];

    public function index(Request $request): View
    {
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $kind = array_key_exists((string) $request->query('tipo'), self::KINDS) ? (string) $request->query('tipo') : '';

        $query = Media::query()->where('collection_name', 'site-library')->latest('id');

        if ($search !== '') {
            $term = '%'.addcslashes($search, '%_\\').'%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('file_name', 'like', $term));
        }

        match ($kind) {
            'imagenes' => $query->where('mime_type', 'like', 'image/%'),
            'documentos' => $query->where('mime_type', 'application/pdf'),
            default => null,
        };

        $media = $query->paginate(24)->withQueryString();
        $selected = $request->integer('sel')
            ? Media::query()->where('collection_name', 'site-library')->find($request->integer('sel'))
            : null;

        return view('admin.media.index', [
            'media' => $media,
            'selected' => $selected ?? $media->first(),
            'search' => $search,
            'kind' => $kind,
            'total' => Media::query()->where('collection_name', 'site-library')->count(),
        ]);
    }

    public function store(Request $request, MediaLibraryService $library): RedirectResponse|JsonResponse
    {
        $file = $request->file('file');
        $isImage = $file && str_starts_with((string) $file->getMimeType(), 'image/');

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
            'title' => ['nullable', 'string', 'max:180'],
            'alt_text' => [$isImage ? 'required' : 'nullable', 'string', 'max:255'],
        ]);

        $asset = $library->store($file, $request->user(), $validated['title'] ?? null, $validated['alt_text'] ?? null);

        activity('media')->causedBy($request->user())->log('Subió un archivo multimedia.');

        // Carga con barra de progreso desde la biblioteca.
        if ($request->expectsJson()) {
            session()->flash('status', 'Archivo cargado en la biblioteca multimedia.');

            return response()->json([
                'message' => 'Archivo cargado en la biblioteca multimedia.',
                'redirect' => route('admin.media.index', ['sel' => $asset->id]),
            ], 201);
        }

        return back()->with('status', 'Archivo cargado en la biblioteca multimedia.')
            ->with('active_media_tab', 'upload');
    }

    public function update(Request $request, Media $media): RedirectResponse
    {
        abort_unless($media->collection_name === 'site-library', 404);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'alt_text' => ['nullable', 'string', 'max:255'],
        ]);

        $properties = $media->custom_properties ?? [];
        $properties['title'] = $validated['title'];
        $properties['alt_text'] = $validated['alt_text'] ?? null;
        $media->name = $validated['title'];
        $media->custom_properties = $properties;
        $media->save();

        activity('media')->causedBy($request->user())->log('Actualizó los metadatos de un archivo multimedia.');

        return back()->with('status', 'Descripción guardada.')
            ->with('active_media_tab', 'library');
    }

    public function destroy(Request $request, Media $media): RedirectResponse
    {
        abort_unless($media->collection_name === 'site-library', 404);

        $path = $media->custom_properties['path'] ?? null;
        $settings = SiteSetting::current();

        if ($path && in_array($path, [$settings->logo_path, $settings->favicon_path], true)) {
            return back()->withErrors(['media' => 'Este archivo está siendo utilizado por la identidad institucional.'])
                ->with('active_media_tab', 'library');
        }

        $isUsedByContent = $path && ContentItem::withTrashed()->where('image_path', $path)
            ->orWhere('document_path', $path)
            ->orWhere('meta->qr_path', $path)
            ->exists();
        $isUsedByRedirect = $path && Redirect::query()->where('qr_path', $path)->exists();

        if ($isUsedByContent || $isUsedByRedirect) {
            return back()->withErrors(['media' => 'Este archivo está siendo utilizado por contenido publicado o un enlace activo.'])
                ->with('active_media_tab', 'library');
        }

        $media->delete();

        if ($path) {
            Storage::disk('public')->delete($path);
        }

        activity('media')->causedBy($request->user())->log('Eliminó un archivo multimedia no utilizado.');

        return back()->with('status', 'Archivo eliminado.')
            ->with('active_media_tab', $request->input('active_tab') === 'library' ? 'library' : 'upload');
    }
}
