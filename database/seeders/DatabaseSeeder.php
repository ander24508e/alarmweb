<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Permisos, roles y cuenta administradora fija.
        $this->call(RoleSeeder::class);
        $this->call(SiteSettingsSeeder::class);
        $this->call(DemoContentSeeder::class);
    }
}
