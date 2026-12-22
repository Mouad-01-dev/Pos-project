<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Role;
use App\Models\Sale;
use App\Services\SaleService;
use Illuminate\Support\Facades\Hash;
use Tests\SellioTestCase;

class ClientIsolationTest extends SellioTestCase
{
    private function makeSale(int $clientId, string $invoiceNumber): Sale
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'price' => 1000,
            'stock_quantity' => 50,
            'is_active' => true,
        ]);
        $cashier = $this->userWithRole(Role::CASHIER);

        $sale = app(SaleService::class)->checkout([
            'items' => [['product_id' => $product->id, 'quantity' => 1, 'discount' => 0]],
            'client_id' => $clientId,
            'payment_method' => 'cash',
        ], $cashier);

        $sale->update(['invoice_number' => $invoiceNumber]);

        return $sale->refresh();
    }

    public function test_client_sees_only_own_purchases(): void
    {
        $client = $this->clientUser();
        $other = $this->clientUser();
        $own = $this->makeSale($client->client->id, 'SL-CLIENT-000001');
        $foreign = $this->makeSale($other->client->id, 'SL-AUTRE-000002');

        $response = $this->actingAs($client)->get(route('client.purchases.index'))->assertOk();

        $response->assertSee('SL-CLIENT-000001');
        $response->assertDontSee('SL-AUTRE-000002');
        $this->assertSame(1, Sale::where('client_id', $client->client->id)->count());
        $this->assertSame($foreign->client_id, $other->client->id);
    }

    public function test_client_can_view_own_purchase_and_invoice(): void
    {
        $client = $this->clientUser();
        $sale = $this->makeSale($client->client->id, 'SL-MOI-000003');

        $this->actingAs($client)->get(route('client.purchases.show', $sale))
            ->assertOk()
            ->assertSee($sale->invoice_number);

        $this->actingAs($client)->get(route('client.purchases.invoice', $sale))
            ->assertOk()
            ->assertSee('FACTURE');
    }

    public function test_client_cannot_access_another_clients_purchase_or_invoice(): void
    {
        $client = $this->clientUser();
        $other = $this->clientUser();
        $foreign = $this->makeSale($other->client->id, 'SL-ETRANGER-000004');

        $this->actingAs($client)->get(route('client.purchases.show', $foreign))->assertForbidden();
        $this->actingAs($client)->get(route('client.purchases.invoice', $foreign))->assertForbidden();
    }

    public function test_client_can_update_profile_and_password(): void
    {
        $client = $this->clientUser();

        $this->actingAs($client)->put(route('client.profile.update'), [
            'name' => 'Nom mis à jour',
            'email' => 'profile.updated@example.test',
            'phone' => '0611111111',
            'address' => 'Nouvelle adresse',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['id' => $client->id, 'name' => 'Nom mis à jour']);
        $this->assertDatabaseHas('clients', ['user_id' => $client->id, 'address' => 'Nouvelle adresse']);

        $this->actingAs($client)->put(route('client.profile.password'), [
            'current_password' => 'password',
            'password' => 'nouveaumotdepasse',
            'password_confirmation' => 'nouveaumotdepasse',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('nouveaumotdepasse', $client->fresh()->password));
    }

    public function test_wrong_current_password_is_rejected(): void
    {
        $client = $this->clientUser();

        $this->actingAs($client)->put(route('client.profile.password'), [
            'current_password' => 'incorrect',
            'password' => 'nouveaumotdepasse',
            'password_confirmation' => 'nouveaumotdepasse',
        ])->assertSessionHasErrors('current_password');
    }
}
