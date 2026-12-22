<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Logique catalogue partagée entre l'admin et le gestionnaire de stock
 * afin d'éviter toute duplication de contrôleur.
 */
trait ManagesCatalog
{
    protected function productRules(?Product $product = null): array
    {
        return [
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'sku' => ['required', 'string', 'max:100', Rule::unique('products', 'sku')->ignore($product)],
            'barcode' => ['nullable', 'string', 'max:100', Rule::unique('products', 'barcode')->ignore($product)],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'stock_quantity' => ['required', 'integer', 'min:0'],
            'alert_threshold' => ['required', 'integer', 'min:0'],
            'is_active' => ['boolean'],
        ];
    }

    protected function saveProduct(array $data, ?Product $product = null): Product
    {
        $data['cost'] = $data['cost'] ?? 0;
        $data['is_active'] = (bool) ($data['is_active'] ?? false);

        if ($product) {
            $product->update($data);

            return $product->refresh();
        }

        return Product::create($data);
    }

    protected function categoryRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ];
    }

    protected function categorySlugAvailable(string $name, ?Category $category = null): bool
    {
        $slug = Str::slug($name);

        return ! Category::where('slug', $slug)
            ->when($category, fn ($query) => $query->whereKeyNot($category->id))
            ->exists();
    }

    protected function saveCategory(array $data, ?Category $category = null): Category
    {
        $data['slug'] = Str::slug($data['name']);
        $data['is_active'] = (bool) ($data['is_active'] ?? false);

        if ($category) {
            $category->update($data);

            return $category->refresh();
        }

        return Category::create($data);
    }
}
