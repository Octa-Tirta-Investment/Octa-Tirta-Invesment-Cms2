<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Urutan penting: halaman dulu, baru menu.
     */
    public function run(): void
    {
        $this->call([
            SuperAdminSeeder::class,
            SettingSeeder::class,
            PartnerSeeder::class,
            PersonSeeder::class,
            ServiceSeeder::class,
            PortfolioSeeder::class,
            PostSeeder::class,
            PageSeeder::class,
            MenuItemSeeder::class,
        ]);
    }
}
