<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['Admin SELLIO', 'admin@sellio.test', 'admin12345', Role::ADMIN, '0600000001'],
            ['Caissier Principal', 'cashier@sellio.test', 'cashier123', Role::CASHIER, '0600000002'],
            ['Gestionnaire Stock', 'stock@sellio.test', 'stock12345', Role::STOCK_MANAGER, '0600000003'],
        ];

        foreach ($accounts as [$name, $email, $password, $slug, $phone]) {
            $role = Role::where('slug', $slug)->firstOrFail();

            User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => $password,
                    'role_id' => $role->id,
                    'phone' => $phone,
                    'is_active' => true,
                ]
            );
        }

        $clientRole = Role::where('slug', Role::CLIENT)->firstOrFail();

        User::factory()->count(6)->create(['role_id' => $clientRole->id])->each(function (User $user) {
            Client::create([
                'user_id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'address' => fake()->address(),
            ]);
        });
    }
}
