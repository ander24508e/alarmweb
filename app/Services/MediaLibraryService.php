<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class MediaLibraryService
{
    public function store(UploadedFile $file, User $user, ?string $title = null, ?string $altText = null): Media
    {
        $mime = $file->getMimeType() ?? '';

        if (str_starts_with($mime, 'image/')) {
            $dimensions = @getimagesize($file->getRealPath());

            if (! $dimensions || $dimensions[0] > 5000 || $dimensions[1] > 5000) {
                throw ValidationException::withMessages([
                    'file' => 'La imagen debe poder leerse y no superar 5000 × 5000 píxeles.',
                ]);
            }
        }

        $path = $file->store('media', 'public');

        try {
            return Media::query()->create([
                'model_type' => $user->getMorphClass(),
                'model_id' => $user->getKey(),
                'uuid' => (string) Str::uuid(),
                'collection_name' => 'site-library',
                'name' => Str::limit(trim($title ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)), 255, ''),
                'file_name' => basename($path),
                'mime_type' => $mime,
                'disk' => 'public',
                'conversions_disk' => 'public',
                'size' => $file->getSize(),
                'manipulations' => [],
                'custom_properties' => [
                    'path' => $path,
                    'alt_text' => $altText,
                    'title' => $title,
                ],
                'generated_conversions' => [],
                'responsive_images' => [],
            ]);
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($path);

            throw $exception;
        }
    }
}
