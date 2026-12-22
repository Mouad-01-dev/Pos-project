<?php

namespace Tests\Feature;

use App\Models\Role;
use Tests\SellioTestCase;

class RoleAccessTest extends SellioTestCase
{
    private const ROUTES = [
        Role::ADMIN => ['admin.dashboard', 'admin.products.index', 'admin.users.index', 'admin.stock.index', 'admin.sales.index', 'admin.settings', 'admin.logs'],
        Role::CASHIER => ['cashier.dashboard', 'cashier.pos', 'cashier.sales.index'],
        Role::STOCK_MANAGER => ['stock.dashboard', 'stock.products.index', 'stock.categories.index', 'stock.movements.index', 'stock.alerts.index', 'stock.demand'],
        Role::CLIENT => ['client.dashboard', 'client.catalog.index', 'client.purchases.index', 'client.profile.edit'],
    ];

    public function test_each_role_can_access_its_own_pages(): void
    {
        foreach (self::ROUTES as $slug => $routes) {
            $user = $slug === Role::CLIENT ? $this->clientUser() : $this->userWithRole($slug);

            foreach ($routes as $route) {
                $this->actingAs($user)
                    ->get(route($route))
                    ->assertOk();
            }
        }
    }

    public function test_each_role_is_forbidden_from_other_actors_pages(): void
    {
        foreach (self::ROUTES as $slug => $routes) {
            $user = $slug === Role::CLIENT ? $this->clientUser() : $this->userWithRole($slug);

            foreach (self::ROUTES as $otherSlug => $otherRoutes) {
                if ($otherSlug === $slug) {
                    continue;
                }

                foreach ($otherRoutes as $route) {
                    $this->actingAs($user)
                        ->get(route($route))
                        ->assertForbidden();
                }
            }
        }
    }

    public function test_json_endpoints_are_also_protected(): void
    {
        $client = $this->clientUser();
        $cashier = $this->userWithRole(Role::CASHIER);

        $this->actingAs($client)->get(route('admin.chart'))->assertForbidden();
        $this->actingAs($cashier)->get(route('admin.chart'))->assertForbidden();
        $this->actingAs($client)->get(route('cashier.pos.search'))->assertForbidden();
    }

    public function test_inactive_user_is_logged_out_and_redirected(): void
    {
        $user = $this->userWithRole(Role::ADMIN, ['is_active' => false]);

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
