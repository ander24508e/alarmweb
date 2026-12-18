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
        // La única cuenta administrativa se crea mediante `php artisan admin:create`.
        $this->call(SiteSettingsSeeder::class);
        $this->call(DemoContentSeeder::class);
    }
}
