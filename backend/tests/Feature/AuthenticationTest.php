<?php

namespace Tests\Feature;

use App\Models\Role;
use Tests\SellioTestCase;

class AuthenticationTest extends SellioTestCase
{
    public function test_login_and_register_pages_are_accessible(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('data-open-login="1"', false)
            ->assertSee('Connectez-vous à votre compte');

        $this->get('/register')->assertOk()->assertSee('Créer un compte client');
    }

    public function test_each_role_is_redirected_to_its_own_dashboard(): void
    {
        $dashboards = [
            Role::ADMIN => 'admin.dashboard',
            Role::CASHIER => 'cashier.dashboard',
            Role::STOCK_MANAGER => 'stock.dashboard',
            Role::CLIENT => 'client.dashboard',
        ];

        foreach ($dashboards as $slug => $route) {
            $user = $slug === Role::CLIENT
                ? $this->clientUser()
                : $this->userWithRole($slug);

            $this->post('/login', ['email' => $user->email, 'password' => 'password'])
                ->assertRedirect(route($route));

            $this->assertAuthenticatedAs($user);
            $this->post('/logout')->assertRedirect(route('welcome'));
            $this->assertGuest();
        }
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        $user = $this->userWithRole(Role::ADMIN);

        $this->post('/login', ['email' => $user->email, 'password' => 'mauvais-mot-de-passe'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_inactive_account_cannot_login(): void
    {
        $user = $this->userWithRole(Role::ADMIN, ['is_active' => false]);

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/cashier/pos')->assertRedirect('/login');
        $this->get('/client')->assertRedirect('/login');
    }

    public function test_visitor_can_register_as_client(): void
    {
        $this->post('/register', [
            'name' => 'Nouveau Client',
            'email' => 'nouveau.client@example.test',
            'phone' => '0600000099',
            'password' => 'motdepasse123',
            'password_confirmation' => 'motdepasse123',
        ])->assertRedirect(route('client.dashboard'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'nouveau.client@example.test']);
        $this->assertDatabaseHas('clients', ['email' => 'nouveau.client@example.test']);
    }
}
