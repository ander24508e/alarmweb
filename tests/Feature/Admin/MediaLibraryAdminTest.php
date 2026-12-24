<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Models\ContentItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

class MediaLibraryAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_media_library_requires_an_administrator(): void
    {
        $this->get('/admin/multimedia')->assertRedirect('/admin/login');

        $this->actingAs(User::factory()->create())
            ->get('/admin/multimedia')
            ->assertRedirect('/admin/login');
    }

    public function test_administrator_can_upload_an_image_with_alt_text(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/admin/multimedia', [
            'file' => UploadedFile::fake()->image('jornada.jpg', 1200, 800),
            'title' => 'Jornada de capacitación',
            'alt_text' => 'Vecinos participan en una capacitación comunitaria.',
        ])->assertSessionHasNoErrors();

        $asset = Media::query()->where('collection_name', 'site-library')->firstOrFail();
        $path = $asset->custom_properties['path'];

        Storage::disk('public')->assertExists($path);
        $this->assertSame($admin->id, $asset->model_id);
        $this->assertSame('Vecinos participan en una capacitación comunitaria.', $asset->custom_properties['alt_text']);
    }

    public function test_media_library_rejects_executable_files(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/admin/multimedia', [
            'file' => UploadedFile::fake()->create('payload.php', 10, 'application/x-php'),
            'title' => 'Archivo no permitido',
        ])->assertSessionHasErrors('file');

        $this->assertDatabaseCount('media', 0);
    }

    public function test_media_library_prevents_deleting_an_image_used_by_content(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();
        $path = 'media/used-image.png';
        Storage::disk('public')->put($path, 'image bytes');
        $media = Media::query()->create([
            'model_type' => $admin->getMorphClass(),
            'model_id' => $admin->id,
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'collection_name' => 'site-library',
            'name' => 'Imagen en uso',
            'file_name' => 'used-image.png',
            'mime_type' => 'image/png',
            'disk' => 'public',
            'conversions_disk' => 'public',
            'size' => 11,
            'manipulations' => [],
            'custom_properties' => ['path' => $path],
            'generated_conversions' => [],
            'responsive_images' => [],
        ]);
        ContentItem::query()->create([
            'type' => 'news',
            'title' => 'Noticia con imagen',
            'slug' => 'noticia-con-imagen',
            'image_path' => $path,
            'status' => 'draft',
        ]);

        $this->actingAs($admin)->delete('/admin/multimedia/'.$media->id)
            ->assertSessionHasErrors('media');

        $this->assertDatabaseHas('media', ['id' => $media->id]);
        Storage::disk('public')->assertExists($path);
    }
}
