<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Role;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\StockMovement;
use Tests\SellioTestCase;

class PointOfSaleTest extends SellioTestCase
{
    private function product(array $attributes = []): Product
    {
        $category = Category::factory()->create();

        return Product::factory()->create(array_merge([
            'category_id' => $category->id,
            'price' => 2500,
            'cost' => 1200,
            'stock_quantity' => 20,
            'is_active' => true,
        ], $attributes));
    }

    private function payload(Product $product, int $quantity = 2): array
    {
        return [
            'items' => [[
                'product_id' => $product->id,
                'quantity' => $quantity,
                'discount' => 0,
                'price' => 1,
            ]],
            'payment_method' => 'cash',
            'discount' => 0,
        ];
    }

    public function test_pos_search_returns_json_catalog(): void
    {
        $product = $this->product(['name' => 'Eau minérale 1L']);
        $cashier = $this->userWithRole(Role::CASHIER);

        $this->actingAs($cashier)->getJson(route('cashier.pos.search', ['q' => 'Eau']))
            ->assertOk()
            ->assertJsonFragment(['id' => $product->id, 'name' => 'Eau minérale 1L']);

        $this->actingAs($cashier)->getJson(route('cashier.pos.search', ['q' => 'introuvable']))
            ->assertOk()
            ->assertJsonCount(0);
    }

    public function test_checkout_creates_sale_details_payment_and_movement(): void
    {
        $product = $this->product();
        $cashier = $this->userWithRole(Role::CASHIER);
        $client = $this->clientUser();

        $response = $this->actingAs($cashier)->postJson(route('cashier.pos.checkout'), [
            'items' => [['product_id' => $product->id, 'quantity' => 2, 'discount' => 0]],
            'client_id' => $client->client->id,
            'payment_method' => 'card',
        ]);

        $response->assertCreated()->assertJsonPath('sale.total', '5000.00');

        $sale = Sale::firstOrFail();
        $this->assertDatabaseHas('sale_details', [
            'sale_id' => $sale->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 2500,
            'subtotal' => 5000,
        ]);
        $this->assertDatabaseHas('payments', ['sale_id' => $sale->id, 'method' => 'card', 'amount' => 5000, 'status' => 'paid']);
        $this->assertDatabaseHas('stock_movements', ['product_id' => $product->id, 'type' => 'out', 'quantity' => 2]);
        $this->assertSame(18, $product->fresh()->stock_quantity);
        $this->assertSame(1, ActivityLog::where('action', 'sale.create')->count());
    }

    public function test_server_price_is_used_instead_of_browser_price(): void
    {
        $product = $this->product(['price' => 2500]);
        $cashier = $this->userWithRole(Role::CASHIER);

        $this->actingAs($cashier)->postJson(route('cashier.pos.checkout'), $this->payload($product))
            ->assertCreated();

        $this->assertSame(2500.0, (float) SaleDetail::firstOrFail()->unit_price);
    }

    public function test_insufficient_stock_is_rejected_without_creating_a_sale(): void
    {
        $product = $this->product(['stock_quantity' => 1]);
        $cashier = $this->userWithRole(Role::CASHIER);

        $this->actingAs($cashier)->postJson(route('cashier.pos.checkout'), $this->payload($product, 5))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items');

        $this->assertSame(0, Sale::count());
        $this->assertSame(0, SaleDetail::count());
        $this->assertSame(0, StockMovement::count());
        $this->assertSame(1, $product->fresh()->stock_quantity);
    }

    public function test_empty_cart_and_invalid_client_are_rejected(): void
    {
        $product = $this->product();
        $cashier = $this->userWithRole(Role::CASHIER);

        $this->actingAs($cashier)->postJson(route('cashier.pos.checkout'), [
            'items' => [],
            'payment_method' => 'cash',
        ])->assertUnprocessable()->assertJsonValidationErrors('items');

        $this->actingAs($cashier)->postJson(route('cashier.pos.checkout'), [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'client_id' => 999999,
            'payment_method' => 'cash',
        ])->assertUnprocessable()->assertJsonValidationErrors('client_id');
    }

    public function test_receipt_and_invoice_are_available_to_cashier(): void
    {
        $product = $this->product();
        $cashier = $this->userWithRole(Role::CASHIER);

        $this->actingAs($cashier)->postJson(route('cashier.pos.checkout'), $this->payload($product))->assertCreated();

        $sale = Sale::firstOrFail();

        $this->actingAs($cashier)->get(route('cashier.sales.show', $sale))->assertOk();
        $this->actingAs($cashier)->get(route('cashier.sales.receipt', $sale))->assertOk()->assertSee($sale->invoice_number);
        $this->actingAs($cashier)->get(route('cashier.sales.invoice', $sale))->assertOk();
    }

    public function test_discount_is_applied_and_capped(): void
    {
        $product = $this->product();
        $cashier = $this->userWithRole(Role::CASHIER);

        $this->actingAs($cashier)->postJson(route('cashier.pos.checkout'), [
            'items' => [['product_id' => $product->id, 'quantity' => 2, 'discount' => 500]],
            'discount' => 1000,
            'payment_method' => 'mobile',
        ])->assertCreated()->assertJsonPath('sale.total', '3500.00');

        $this->assertSame('3500.00', (string) Sale::firstOrFail()->total);
        $this->assertSame(1, Payment::where('method', 'mobile')->count());
    }
}
