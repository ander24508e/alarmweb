<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentType;
use App\Http\Controllers\Controller;
use App\Models\ContentItem;
use App\Services\MediaLibraryService;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ContentAdminController extends Controller
{
    public function index(Request $request, string $type): View
    {
        $contentType = $this->contentType($type);
        $query = ContentItem::query()->ofType($contentType)->withTrashed()->latest('updated_at');

        match ($request->query('filter')) {
            'published' => $query->where('status', 'published')->whereNull('deleted_at'),
            'draft' => $query->where('status', 'draft')->whereNull('deleted_at'),
            'deleted' => $query->onlyTrashed(),
            default => $query->whereNull('deleted_at'),
        };

        return view('admin.content.index', [
            'contentType' => $contentType,
            'items' => $query->paginate(15)->withQueryString(),
            'filter' => $request->query('filter', 'all'),
        ]);
    }

    public function create(string $type): View
    {
        return view('admin.content.form', [
            'contentType' => $this->contentType($type),
            'item' => new ContentItem(['status' => 'draft']),
            'editing' => false,
        ]);
    }

    public function store(Request $request, string $type, MediaLibraryService $media): RedirectResponse
    {
        $contentType = $this->contentType($type);
        $validated = $this->validateContent($request, $contentType);
        $item = new ContentItem($this->attributes($validated, $request, $contentType));
        $item->type = $contentType->value;
        $item->created_by = $request->user()->id;
        $item->updated_by = $request->user()->id;

        $this->attachFiles($request, $validated, $item, $media, $contentType);
        $item->save();

        $this->logChange($request, 'Creó contenido institucional.', $item, ['type', 'title', 'slug', 'status']);

        return to_route('admin.content.index', ['type' => $type])->with('status', 'Contenido guardado.');
    }

    public function edit(string $type, int $id): View
    {
        $contentType = $this->contentType($type);
        $item = ContentItem::query()->ofType($contentType)->findOrFail($id);

        return view('admin.content.form', [
            'contentType' => $contentType,
            'item' => $item,
            'editing' => true,
        ]);
    }

    public function update(Request $request, string $type, int $id, MediaLibraryService $media): RedirectResponse
    {
        $contentType = $this->contentType($type);
        $item = ContentItem::query()->ofType($contentType)->findOrFail($id);
        $validated = $this->validateContent($request, $contentType, $item);
        $item->fill($this->attributes($validated, $request, $contentType));
        $item->updated_by = $request->user()->id;

        $this->attachFiles($request, $validated, $item, $media, $contentType);
        $item->save();

        $this->logChange($request, 'Actualizó contenido institucional.', $item, ['type', 'title', 'slug', 'status']);

        return to_route('admin.content.index', ['type' => $type])->with('status', 'Cambios guardados.');
    }

    public function destroy(Request $request, string $type, int $id): RedirectResponse
    {
        $item = ContentItem::query()->ofType($this->contentType($type))->findOrFail($id);
        $item->delete();
        $this->logChange($request, 'Envió contenido a la papelera.', $item, ['type', 'title', 'slug']);

        return back()->with('status', 'Contenido enviado a la papelera. Puedes restaurarlo desde la pestaña Papelera.');
    }

    public function restore(Request $request, string $type, int $id): RedirectResponse
    {
        $item = ContentItem::query()->ofType($this->contentType($type))->onlyTrashed()->findOrFail($id);
        $item->restore();
        $item->updated_by = $request->user()->id;
        $item->save();
        $this->logChange($request, 'Restauró contenido institucional.', $item, ['type', 'title', 'slug']);

        return back()->with('status', 'Contenido restaurado.');
    }

    private function contentType(string $type): ContentType
    {
        $contentType = ContentType::tryFrom($type);
        abort_unless($contentType, 404);

        return $contentType;
    }

    private function validateContent(Request $request, ContentType $type, ?ContentItem $item = null): array
    {
        $slugUnique = Rule::unique('content_items', 'slug')
            ->where(fn (QueryBuilder $query) => $query->where('type', $type->value));

        if ($item) {
            $slugUnique->ignore($item->id);
        }

        $rules = [
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['required', 'string', 'max:200', 'alpha_dash:ascii', $slugUnique],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'body' => ['nullable', 'string', 'max:30000'],
            'category' => ['nullable', 'string', 'max:120'],
            'status' => ['required', Rule::in(array_keys($type->statuses()))],
            'published_at' => ['nullable', 'date'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'location' => ['nullable', 'string', 'max:180'],
            'address' => ['nullable', 'string', 'max:255'],
            'audience' => ['nullable', 'string', 'max:180'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'registration_url' => ['nullable', 'url', 'starts_with:https://', 'max:2048'],
            'whatsapp_url' => ['nullable', 'url', 'starts_with:https://', 'max:2048'],
            'external_url' => ['nullable', 'url', 'starts_with:https://', 'max:2048'],
            'seo_title' => ['nullable', 'string', 'max:180'],
            'seo_description' => ['nullable', 'string', 'max:320'],
            'image_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'image_alt' => [$request->hasFile('image_file') ? 'required' : 'nullable', 'string', 'max:255'],
            'document_file' => [$type === ContentType::Documents && ! $item?->document_path ? 'required' : 'nullable', 'file', 'mimes:pdf', 'max:10240'],
            'is_featured' => ['nullable', 'boolean'],
            'is_demo' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];

        if ($type === ContentType::Services) {
            $rules['title'][] = Rule::in(['Alarmas comunitarias']);
            $rules['slug'][] = Rule::in(['alarmas-comunitarias']);
        }

        if ($type === ContentType::Pages && $request->input('slug') === 'alerta-global') {
            $rules['android_url'] = ['nullable', 'url', 'starts_with:https://', 'max:2048'];
            $rules['ios_url'] = ['nullable', 'url', 'starts_with:https://', 'max:2048'];
            $rules['qr_file'] = ['nullable', 'file', 'mimes:png', 'max:2048'];
        }

        return $request->validate($rules);
    }

    private function attributes(array $validated, Request $request, ContentType $type): array
    {
        return [
            'title' => $validated['title'],
            'slug' => Str::slug($validated['slug']),
            'excerpt' => $validated['excerpt'] ?? null,
            'body' => $validated['body'] ?? null,
            'category' => $validated['category'] ?? null,
            'status' => $validated['status'],
            'published_at' => $validated['published_at'] ?? ($validated['status'] === 'published' ? now() : null),
            'starts_at' => $type === ContentType::Trainings ? ($validated['starts_at'] ?? null) : null,
            'ends_at' => $type === ContentType::Trainings ? ($validated['ends_at'] ?? null) : null,
            'location' => $type === ContentType::Trainings ? ($validated['location'] ?? null) : null,
            'address' => $type === ContentType::Trainings ? ($validated['address'] ?? null) : null,
            'audience' => $type === ContentType::Trainings ? ($validated['audience'] ?? null) : null,
            'capacity' => $type === ContentType::Trainings ? ($validated['capacity'] ?? null) : null,
            'registration_url' => $type === ContentType::Trainings ? ($validated['registration_url'] ?? null) : null,
            'whatsapp_url' => $type === ContentType::Trainings ? ($validated['whatsapp_url'] ?? null) : null,
            'external_url' => $validated['external_url'] ?? null,
            'seo_title' => $validated['seo_title'] ?? null,
            'seo_description' => $validated['seo_description'] ?? null,
            'is_featured' => $request->boolean('is_featured'),
            'is_demo' => $request->boolean('is_demo'),
            'sort_order' => $validated['sort_order'] ?? 0,
        ];
    }

    private function attachFiles(Request $request, array $validated, ContentItem $item, MediaLibraryService $media, ContentType $type): void
    {
        if ($request->hasFile('image_file')) {
            $asset = $media->store($request->file('image_file'), $request->user(), $validated['title'], $validated['image_alt']);
            $item->image_path = $asset->custom_properties['path'];
            $item->image_alt = $validated['image_alt'];
        } elseif (array_key_exists('image_alt', $validated)) {
            $item->image_alt = $validated['image_alt'];
        }

        if ($request->hasFile('document_file')) {
            $asset = $media->store($request->file('document_file'), $request->user(), $validated['title']);
            $item->document_path = $asset->custom_properties['path'];
        }

        if ($type === ContentType::Pages) {
            $meta = $item->meta ?? [];
            if ($item->slug === 'alerta-global') {
                $meta['android_url'] = $validated['android_url'] ?? null;
                $meta['ios_url'] = $validated['ios_url'] ?? null;

                if ($request->hasFile('qr_file')) {
                    $asset = $media->store($request->file('qr_file'), $request->user(), 'QR Alerta Global', 'Código QR oficial de Alerta Global');
                    $meta['qr_path'] = $asset->custom_properties['path'];
                }
            } elseif (($meta['qr_path'] ?? null) || isset($meta['android_url']) || isset($meta['ios_url'])) {
                unset($meta['qr_path'], $meta['android_url'], $meta['ios_url']);
            }

            $item->meta = $meta;
        }
    }

    private function logChange(Request $request, string $message, ContentItem $item, array $fields): void
    {
        activity('content')->causedBy($request->user())->withProperties([
            'item_id' => $item->id,
            'type' => $item->type,
            'title' => $item->title,
            'fields' => $fields,
        ])->log($message);
    }
}
