<?php

namespace Tests;

use App\Models\Client;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

abstract class SellioTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    protected function userWithRole(string $slug, array $attributes = []): User
    {
        $role = Role::where('slug', $slug)->firstOrFail();

        return User::factory()->create(array_merge(['role_id' => $role->id], $attributes));
    }

    protected function clientUser(array $attributes = []): User
    {
        $user = $this->userWithRole(Role::CLIENT, $attributes);

        Client::create([
            'user_id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
        ]);

        return $user->load('client');
    }
}
