<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class RoleUserSeeder extends Seeder
{
    /**
     * Default demo accounts. Passwords are hashed by the User model cast.
     */
    public function run(): void
    {
        $accounts = [
            [
                'name' => 'Sellio Admin',
                'email' => 'admin@sellio.test',
                'password' => 'Admin@12345',
                'role' => User::ROLE_ADMIN,
                'phone' => '+212 600 000 001',
                'max_discount_percent' => 100,
                'is_active' => true,
            ],
            [
                'name' => 'Demo Cashier',
                'email' => 'cashier@sellio.test',
                'password' => 'Cashier@12345',
                'role' => User::ROLE_CASHIER,
                'phone' => '+212 600 000 002',
                'max_discount_percent' => 10,
                'is_active' => true,
            ],
            [
                'name' => 'Demo Client',
                'email' => 'client@sellio.test',
                'password' => 'Client@12345',
                'role' => User::ROLE_CLIENT,
                'phone' => '+212 600 000 003',
                'max_discount_percent' => 0,
                'is_active' => true,
            ],
        ];

        foreach ($accounts as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                $account + ['email_verified_at' => now()]
            );
        }
    }
}
