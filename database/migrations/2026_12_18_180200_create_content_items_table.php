<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_items', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 30);
            $table->string('title', 180);
            $table->string('slug', 200);
            $table->text('excerpt')->nullable();
            $table->longText('body')->nullable();
            $table->string('category', 120)->nullable();
            $table->string('image_path')->nullable();
            $table->string('image_alt', 255)->nullable();
            $table->string('document_path')->nullable();
            $table->string('status', 30)->default('draft');
            $table->timestampTz('published_at')->nullable();
            $table->timestampTz('starts_at')->nullable();
            $table->timestampTz('ends_at')->nullable();
            $table->string('location', 180)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('audience', 180)->nullable();
            $table->unsignedSmallInteger('capacity')->nullable();
            $table->string('registration_url', 2048)->nullable();
            $table->string('whatsapp_url', 2048)->nullable();
            $table->string('external_url', 2048)->nullable();
            $table->string('seo_title', 180)->nullable();
            $table->string('seo_description', 320)->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_demo')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->json('meta')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->unique(['type', 'slug']);
            $table->index(['type', 'status', 'published_at']);
            $table->index(['type', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_items');
    }
};
