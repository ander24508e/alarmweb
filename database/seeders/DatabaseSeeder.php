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
        // Cuenta administrativa fija: datos en config/admin.php.
        $this->call(AdminUserSeeder::class);
        $this->call(SiteSettingsSeeder::class);
        $this->call(DemoContentSeeder::class);
    }
}
