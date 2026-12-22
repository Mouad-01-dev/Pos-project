<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesCatalog;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class StockProductController extends Controller
{
    use ManagesCatalog;

    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
        ]);

        $query = Product::with('category');

        if (! empty($filters['q'])) {
            $term = '%'.$filters['q'].'%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('sku', 'like', $term));
        }

        if (! empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        $products = $query->orderBy('name')->paginate(15)->withQueryString();
        $categories = Category::orderBy('name')->get();

        return view('stock.products.index', compact('products', 'categories'));
    }

    public function create()
    {
        $product = new Product;
        $categories = Category::active()->orderBy('name')->get();

        return view('stock.products.form', compact('product', 'categories'));
    }

    public function store(Request $request)
    {
        $product = $this->saveProduct($request->validate($this->productRules()));
        ActivityLog::record('product.create', 'stock', 'Produit ajouté : '.$product->name);

        return redirect()->route('stock.products.index')->with('success', 'Produit ajouté avec succès.');
    }

    public function edit(Product $product)
    {
        $categories = Category::active()->orderBy('name')->get();

        return view('stock.products.form', compact('product', 'categories'));
    }

    public function update(Request $request, Product $product)
    {
        $this->saveProduct($request->validate($this->productRules($product)), $product);
        ActivityLog::record('product.update', 'stock', 'Produit modifié : '.$product->name);

        return redirect()->route('stock.products.index')->with('success', 'Produit mis à jour.');
    }

    public function destroy(Product $product)
    {
        if ($product->saleDetails()->exists() || $product->stockMovements()->exists()) {
            return back()->with('error', 'Ce produit possède un historique et ne peut pas être supprimé.');
        }

        $name = $product->name;
        $product->delete();
        ActivityLog::record('product.delete', 'stock', 'Produit supprimé : '.$name);

        return redirect()->route('stock.products.index')->with('success', 'Produit supprimé.');
    }

    public function categories()
    {
        $categories = Category::withCount('products')->latest()->paginate(15);

        return view('stock.categories.index', compact('categories'));
    }

    public function categoryStore(Request $request)
    {
        $data = $request->validate($this->categoryRules());

        if (! $this->categorySlugAvailable($data['name'])) {
            return back()->withErrors(['name' => 'Cette catégorie existe déjà.'])->withInput();
        }

        $category = $this->saveCategory($data);
        ActivityLog::record('category.create', 'stock', 'Catégorie créée : '.$category->name);

        return redirect()->route('stock.categories.index')->with('success', 'Catégorie créée.');
    }

    public function categoryUpdate(Request $request, Category $category)
    {
        $data = $request->validate($this->categoryRules());

        if (! $this->categorySlugAvailable($data['name'], $category)) {
            return back()->withErrors(['name' => 'Cette catégorie existe déjà.'])->withInput();
        }

        $this->saveCategory($data, $category);
        ActivityLog::record('category.update', 'stock', 'Catégorie modifiée : '.$category->name);

        return redirect()->route('stock.categories.index')->with('success', 'Catégorie mise à jour.');
    }

    public function categoryDestroy(Category $category)
    {
        if ($category->products()->exists()) {
            return back()->with('error', 'Cette catégorie contient des produits.');
        }

        $name = $category->name;
        $category->delete();
        ActivityLog::record('category.delete', 'stock', 'Catégorie supprimée : '.$name);

        return redirect()->route('stock.categories.index')->with('success', 'Catégorie supprimée.');
    }
}
