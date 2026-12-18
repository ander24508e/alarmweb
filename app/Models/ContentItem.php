<?php

namespace App\Models;

use App\Enums\ContentType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ContentItem extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'type', 'title', 'slug', 'excerpt', 'body', 'category', 'image_path', 'image_alt',
        'document_path', 'status', 'published_at', 'starts_at', 'ends_at', 'location',
        'address', 'audience', 'capacity', 'registration_url', 'whatsapp_url', 'external_url',
        'seo_title', 'seo_description', 'is_featured', 'is_demo', 'sort_order', 'meta',
        'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_featured' => 'boolean',
            'is_demo' => 'boolean',
            'meta' => 'array',
        ];
    }

    public function scopeOfType(Builder $query, ContentType|string $type): Builder
    {
        return $query->where('type', $type instanceof ContentType ? $type->value : $type);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->where(fn (Builder $query) => $query->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }
}
