<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class CatalogService
{
    private const DEFAULT_IMAGE = '/images/products/builder-gel.jpg';

    public static function getCategories(): array
    {
        return Category::query()
            ->where('is_active', true)
            ->withCount(['products' => fn (Builder $q) => $q->where('is_active', true)->where('stock', '>', 0)])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (Category $category) => self::formatCategory($category))
            ->all();
    }

    public static function getCategoryBySlug(string $slug): ?array
    {
        $category = Category::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->withCount(['products' => fn (Builder $q) => $q->where('is_active', true)->where('stock', '>', 0)])
            ->first();

        return $category ? self::formatCategory($category) : null;
    }

    public static function getProducts(array $filters = []): array
    {
        return self::buildProductsQuery($filters)
            ->get()
            ->map(fn (Product $product) => self::formatProduct($product))
            ->all();
    }

    public static function getPaginatedProducts(array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        return self::buildProductsQuery($filters)
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (Product $product) => self::formatProduct($product));
    }

    private static function buildProductsQuery(array $filters = []): Builder
    {
        $query = Product::query()
            ->where('is_active', true)
            ->with(['category', 'variants', 'images']);

        if (! empty($filters['category'])) {
            $categorySlug = (string) $filters['category'];
            $query->whereHas('category', fn (Builder $q) => $q->where('slug', $categorySlug));
        }

        if (($filters['availability'] ?? null) === 'out_of_stock') {
            $query->where('stock', '<=', 0);
        } else {
            // Por padrão, exibe na vitrine apenas produtos com estoque disponível
            $query->where('stock', '>', 0);
        }

        if (! empty($filters['query'])) {
            $term = mb_strtolower(trim((string) $filters['query']));
            $like = '%' . addcslashes($term, '%_\\') . '%';

            $query->where(function (Builder $q) use ($like) {
                $q->whereRaw('LOWER(name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(sku) LIKE ?', [$like])
                    ->orWhereHas('category', fn (Builder $cq) => $cq->whereRaw('LOWER(name) LIKE ?', [$like]));
            });
        }

        if (isset($filters['min_price']) && is_numeric($filters['min_price'])) {
            $query->where('price', '>=', (float) $filters['min_price']);
        }

        if (isset($filters['max_price']) && is_numeric($filters['max_price'])) {
            $query->where('price', '<=', (float) $filters['max_price']);
        }

        $sort = $filters['sort'] ?? 'relevance';
        match ($sort) {
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'newest' => $query->orderByDesc('is_new')->orderByDesc('id'),
            default => $query->orderByDesc('featured')->orderBy('id'),
        };

        return $query;
    }

    public static function getProductById(int $id): ?array
    {
        $product = Product::query()
            ->where('is_active', true)
            ->with(['category', 'variants', 'images'])
            ->find($id);

        return $product ? self::formatProduct($product) : null;
    }

    public static function getFeaturedProducts(int $limit = 4): array
    {
        return Product::query()
            ->where('is_active', true)
            ->where('featured', true)
            ->where('stock', '>', 0)
            ->with(['category', 'variants', 'images'])
            ->orderBy('id')
            ->limit($limit)
            ->get()
            ->map(fn (Product $product) => self::formatProduct($product))
            ->all();
    }

    public static function getNewArrivals(int $limit = 4): array
    {
        return Product::query()
            ->where('is_active', true)
            ->where('is_new', true)
            ->where('stock', '>', 0)
            ->with(['category', 'variants', 'images'])
            ->orderBy('id')
            ->limit($limit)
            ->get()
            ->map(fn (Product $product) => self::formatProduct($product))
            ->all();
    }

    public static function getRelatedProducts(int $currentId, string $categorySlug, int $limit = 4): array
    {
        $sameCategory = Product::query()
            ->where('is_active', true)
            ->where('id', '!=', $currentId)
            ->whereHas('category', fn (Builder $q) => $q->where('slug', $categorySlug))
            ->with(['category', 'variants', 'images'])
            ->orderBy('id')
            ->limit($limit)
            ->get();

        if ($sameCategory->count() < $limit) {
            $remaining = $limit - $sameCategory->count();
            $excludeIds = $sameCategory->pluck('id')->push($currentId)->all();

            $others = Product::query()
                ->where('is_active', true)
                ->whereNotIn('id', $excludeIds)
                ->with(['category', 'variants', 'images'])
                ->orderBy('id')
                ->limit($remaining)
                ->get();

            $sameCategory = $sameCategory->concat($others);
        }

        return $sameCategory
            ->map(fn (Product $product) => self::formatProduct($product))
            ->all();
    }

    public static function getMockCart(): array
    {
        return MockCatalogService::getMockCart();
    }

    public static function getMockOrder(): array
    {
        return MockCatalogService::getMockOrder();
    }

    private static function formatCategory(Category $category): array
    {
        return [
            'id' => $category->id,
            'slug' => $category->slug,
            'name' => $category->name,
            'short_name' => $category->short_name ?? $category->name,
            'description' => $category->description ?? '',
            'product_count' => (int) ($category->products_count ?? 0),
            'featured' => (bool) $category->featured,
            'image' => $category->image ?? self::DEFAULT_IMAGE,
        ];
    }

    private static function formatProduct(Product $product): array
    {
        $gallery = $product->images->pluck('path')->filter()->values()->all();
        $fallbackImage = $product->category?->image ?? self::DEFAULT_IMAGE;
        $primaryImage = $gallery[0] ?? $fallbackImage;

        if (empty($gallery)) {
            $gallery = [$primaryImage];
        }

        return [
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'category_slug' => $product->category?->slug ?? '',
            'category_name' => $product->category?->name ?? 'Catálogo',
            'subcategory' => $product->subcategory ?? '',
            'price' => (float) $product->price,
            'stock' => (int) $product->stock,
            'sku' => $product->sku,
            'image' => $primaryImage,
            'gallery' => $gallery,
            'description' => $product->description ?? '',
            'specifications' => $product->specifications ?? [],
            'variants' => $product->variants->map(fn ($v) => [
                'id' => $v->id,
                'name' => $v->name,
                'sku' => $v->sku,
                'stock' => (int) $v->stock,
                'available' => (bool) ($v->is_active && $v->stock > 0),
            ])->values()->all(),
            'featured' => (bool) $product->featured,
            'is_new' => (bool) $product->is_new,
        ];
    }
}
