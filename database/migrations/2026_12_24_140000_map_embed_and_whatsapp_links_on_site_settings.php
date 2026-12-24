<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Configuración de contacto:
 *  - map_embed_url: dirección del mapa incrustado de Google Maps (reemplaza
 *    al enlace de ubicación).
 *  - Se elimina el enlace de prerregistro.
 *  - WhatsApp admite enlaces de grupos y canales (hasta 255 caracteres).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->string('map_embed_url', 2048)->nullable()->after('office_hours');
        });

        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn(['location_url', 'preregistration_url']);
        });

        Schema::table('site_settings', function (Blueprint $table) {
            $table->string('whatsapp', 255)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->string('location_url', 2048)->nullable();
            $table->string('preregistration_url', 2048)->nullable();
        });

        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn('map_embed_url');
        });
    }
};
