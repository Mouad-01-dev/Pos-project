<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application database with demo-ready data.
     *
     * Run with: php artisan migrate:fresh --seed
     */
    public function run(): void
    {
        $this->call([
            RoleUserSeeder::class,
            SettingSeeder::class,
            CatalogSeeder::class,
            CustomerSeeder::class,
            LoyaltyRewardSeeder::class,
            ClientSpaceSeeder::class,
        ]);
    }
}
