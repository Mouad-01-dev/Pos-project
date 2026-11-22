<?php

namespace Database\Seeders;

use App\Models\LoyaltyReward;
use Illuminate\Database\Seeder;

class LoyaltyRewardSeeder extends Seeder
{
    public function run(): void
    {
        $rewards = [
            ['name' => '5% off next purchase', 'points_required' => 100, 'reward_type' => 'discount', 'reward_value' => 5],
            ['name' => '10% off next purchase', 'points_required' => 250, 'reward_type' => 'discount', 'reward_value' => 10],
            ['name' => 'Free coffee', 'points_required' => 400, 'reward_type' => 'free_product', 'reward_value' => null],
        ];

        foreach ($rewards as $reward) {
            LoyaltyReward::updateOrCreate(
                ['name' => $reward['name']],
                $reward + ['description' => 'Redeem with loyalty points at checkout.', 'is_active' => true]
            );
        }
    }
}
