<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Services\MockCatalogService;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $categoryMap = [];

        foreach (MockCatalogService::getCategories() as $index => $catData) {
            $category = Category::updateOrCreate(
                ['slug' => $catData['slug']],
                [
                    'name' => $catData['name'],
                    'short_name' => $catData['short_name'] ?? $catData['name'],
                    'description' => $catData['description'] ?? null,
                    'image' => $catData['image'] ?? null,
                    'featured' => (bool) ($catData['featured'] ?? false),
                    'sort_order' => $index + 1,
                    'is_active' => true,
                ]
            );

            $categoryMap[$category->slug] = $category->id;
        }

        foreach (MockCatalogService::getProducts() as $prodData) {
            $product = Product::updateOrCreate(
                ['slug' => $prodData['slug']],
                [
                    'category_id' => $categoryMap[$prodData['category_slug']] ?? null,
                    'name' => $prodData['name'],
                    'sku' => $prodData['sku'],
                    'subcategory' => $prodData['subcategory'] ?? null,
                    'price' => $prodData['price'],
                    'stock' => $prodData['stock'],
                    'description' => $prodData['description'] ?? null,
                    'specifications' => $prodData['specifications'] ?? null,
                    'featured' => (bool) ($prodData['featured'] ?? false),
                    'is_new' => (bool) ($prodData['is_new'] ?? false),
                    'is_active' => true,
                    'lock_image' => true,
                    'lock_copy' => true,
                ]
            );

            foreach ($prodData['variants'] ?? [] as $varData) {
                ProductVariant::updateOrCreate(
                    ['sku' => $varData['sku']],
                    [
                        'product_id' => $product->id,
                        'name' => $varData['name'],
                        'price' => $prodData['price'],
                        'stock' => (int) ($varData['stock'] ?? 0),
                        'is_active' => (bool) ($varData['available'] ?? true),
                    ]
                );
            }

            $gallery = $prodData['gallery'] ?? [$prodData['image']];
            foreach (array_values(array_unique(array_filter($gallery))) as $sortOrder => $imagePath) {
                ProductImage::firstOrCreate(
                    [
                        'product_id' => $product->id,
                        'path' => $imagePath,
                    ],
                    [
                        'is_primary' => $sortOrder === 0,
                        'sort_order' => $sortOrder,
                    ]
                );
            }
        }
    }
}
