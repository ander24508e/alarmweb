<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('institution_name');
            $table->string('short_name', 40);
            $table->string('tagline', 180);
            $table->string('phone', 40)->nullable();
            $table->string('whatsapp', 40)->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('office_hours')->nullable();
            $table->string('location_url', 2048)->nullable();
            $table->string('preregistration_url', 2048)->nullable();
            $table->string('logo_path')->nullable();
            $table->string('favicon_path')->nullable();
            $table->string('logo_alt', 180)->default('CSCM-SD');
            $table->string('hero_title', 180);
            $table->text('hero_description');
            $table->string('hero_cta_label', 80);
            $table->string('hero_cta_url', 2048)->default('/servicios');
            $table->string('font_family', 40)->default('system');
            $table->json('colors');
            $table->json('social_links')->nullable();
            $table->boolean('contact_is_verified')->default(false);
            $table->string('seo_title', 180)->nullable();
            $table->string('seo_description', 320)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
        });

        Schema::create('page_sections', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('title', 160);
            $table->boolean('is_visible')->default(true);
            $table->unsignedSmallInteger('position')->default(0)->index();
            $table->json('settings')->nullable();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_sections');
        Schema::dropIfExists('site_settings');
    }
};
