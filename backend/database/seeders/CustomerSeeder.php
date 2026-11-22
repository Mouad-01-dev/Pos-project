<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $client = User::where('email', 'client@sellio.test')->first();

        if ($client) {
            Customer::updateOrCreate(
                ['user_id' => $client->id],
                [
                    'name' => $client->name,
                    'email' => $client->email,
                    'phone' => $client->phone,
                    'loyalty_points' => 180,
                    'loyalty_tier' => 'silver',
                    'is_active' => true,
                ]
            );
        }

        foreach ([
            ['Walk-in Customer', 'walkin1@sellio.test', '+212 600 000 201', 45, 'bronze'],
            ['Karim Bennani', 'karim@example.com', '+212 600 000 202', 320, 'gold'],
            ['Salma Idrissi', 'salma@example.com', '+212 600 000 203', 90, 'bronze'],
        ] as [$name, $email, $phone, $points, $tier]) {
            Customer::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'phone' => $phone,
                    'loyalty_points' => $points,
                    'loyalty_tier' => $tier,
                    'is_active' => true,
                ]
            );
        }
    }
}
