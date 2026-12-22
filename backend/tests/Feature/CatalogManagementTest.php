<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Role;
use App\Models\Sale;
use App\Models\SaleDetail;
use Tests\SellioTestCase;

class CatalogManagementTest extends SellioTestCase
{
    private function payload(int $categoryId, string $sku = 'SKU-TEST-001'): array
    {
        return [
            'category_id' => $categoryId,
            'name' => 'Produit de test',
            'sku' => $sku,
            'barcode' => '1234567890123',
            'description' => 'Description du produit de test',
            'price' => 1500,
            'cost' => 900,
            'stock_quantity' => 25,
            'alert_threshold' => 5,
            'is_active' => 1,
        ];
    }

    public function test_admin_can_create_update_and_delete_a_category(): void
    {
        $admin = $this->userWithRole(Role::ADMIN);

        $this->actingAs($admin)->post(route('admin.categories.store'), [
            'name' => 'Boissons froides',
            'description' => 'Jus et sodas',
            'is_active' => 1,
        ])->assertRedirect(route('admin.categories.index'));

        $category = Category::where('slug', 'boissons-froides')->firstOrFail();
        $this->assertDatabaseHas('categories', ['id' => $category->id, 'is_active' => 1]);

        $this->actingAs($admin)->put(route('admin.categories.update', $category), [
            'name' => 'Boissons fraîches',
            'description' => 'Jus, sodas et eaux',
            'is_active' => 1,
        ])->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'slug' => 'boissons-fraiches']);

        $this->actingAs($admin)->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_duplicate_category_slug_is_rejected(): void
    {
        Category::create(['name' => 'Snacks', 'slug' => 'snacks', 'is_active' => true]);
        $admin = $this->userWithRole(Role::ADMIN);

        $this->actingAs($admin)->post(route('admin.categories.store'), [
            'name' => 'Snacks',
            'is_active' => 1,
        ])->assertSessionHasErrors('name');

        $this->assertSame(1, Category::where('slug', 'snacks')->count());
    }

    public function test_admin_can_create_update_and_delete_a_product(): void
    {
        $category = Category::factory()->create();
        $admin = $this->userWithRole(Role::ADMIN);

        $this->actingAs($admin)->post(route('admin.products.store'), $this->payload($category->id))
            ->assertRedirect(route('admin.products.index'));

        $product = Product::where('sku', 'SKU-TEST-001')->firstOrFail();
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Produit de test',
            'stock_quantity' => 25,
            'is_active' => 1,
        ]);

        $this->actingAs($admin)->put(route('admin.products.update', $product), array_merge($this->payload($category->id, 'SKU-TEST-002'), [
            'name' => 'Produit modifié',
            'price' => 2000,
        ]))->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('products', ['id' => $product->id, 'sku' => 'SKU-TEST-002', 'price' => 2000]);

        $this->actingAs($admin)->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_product_validation_blocks_invalid_data(): void
    {
        $admin = $this->userWithRole(Role::ADMIN);

        $this->actingAs($admin)->post(route('admin.products.store'), [
            'name' => 'Sans catégorie',
        ])->assertSessionHasErrors(['category_id', 'sku', 'price', 'stock_quantity', 'alert_threshold']);

        $this->assertSame(0, Product::count());
    }

    public function test_product_with_sales_cannot_be_deleted(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);
        $sale = Sale::create([
            'invoice_number' => 'SL-TEST-000001',
            'user_id' => $this->userWithRole(Role::CASHIER)->id,
            'subtotal' => 100,
            'discount' => 0,
            'total' => 100,
            'status' => 'completed',
            'sold_at' => now(),
        ]);
        SaleDetail::create([
            'sale_id' => $sale->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 100,
            'discount' => 0,
            'subtotal' => 100,
        ]);

        $this->actingAs($this->userWithRole(Role::ADMIN))
            ->delete(route('admin.products.destroy', $product))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_stock_manager_can_also_manage_catalog(): void
    {
        $manager = $this->userWithRole(Role::STOCK_MANAGER);
        $category = Category::factory()->create();

        $this->actingAs($manager)->post(route('stock.products.store'), $this->payload($category->id, 'SKU-STOCK-001'))
            ->assertRedirect(route('stock.products.index'));

        $this->assertDatabaseHas('products', ['sku' => 'SKU-STOCK-001']);
    }
}
