<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            SettingSeeder::class,
            MaterialSeeder::class,
            ProjectSeeder::class,
            ProductSeeder::class,
            FilamentSeeder::class,
            PrinterSeeder::class,
        ]);
    }
}
