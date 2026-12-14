<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Catálogo da vitrine. O ERP é a fonte da verdade: só entram produtos ativos e com estoque
 * (ver Product::scopeStorefront), com categoria, preço, imagens e quantidades vindos do ERP.
 */
class CatalogService
{
    private static function placeholder(): string
    {
        return (string) config('catalog.placeholder_image');
    }

    public static function getCategories(): array
    {
        return Category::query()
            ->where('is_active', true)
            ->withCount(['products' => fn (Builder $q) => $q->storefront()])
            ->orderBy('name')
            ->get()
            ->filter(fn (Category $category) => $category->products_count > 0)
            ->map(fn (Category $category) => self::formatCategory($category))
            ->sortBy(fn (array $category) => Str::ascii(mb_strtolower($category['name'])))
            ->values()
            ->all();
    }

    /**
     * Subcategorias reais do ERP (filtradas pela categoria selecionada, quando houver),
     * ordenadas alfabeticamente com contagem apenas dos produtos disponíveis na vitrine.
     *
     * @return array<int, array{value:string,label:string,product_count:int}>
     */
    public static function getSubcategories(?string $categorySlug = null): array
    {
        $query = Product::query()
            ->storefront()
            ->whereNotNull('subcategory')
            ->where('subcategory', '!=', '');

        if (! empty($categorySlug)) {
            $query->whereHas('category', fn (Builder $q) => $q->where('slug', $categorySlug));
        }

        return $query
            ->selectRaw('subcategory, COUNT(*) as product_count')
            ->groupBy('subcategory')
            ->get()
            ->map(function ($row) {
                $raw = trim((string) $row->subcategory);

                return [
                    'value' => $raw,
                    'label' => Str::title(mb_strtolower($raw)),
                    'product_count' => (int) $row->product_count,
                ];
            })
            ->sortBy(fn (array $item) => Str::ascii(mb_strtolower($item['label'])))
            ->values()
            ->all();
    }

    /**
     * Árvore de navegação (drill-down): Categoria > Subcategoria > Família, com contagens reais
     * de produtos disponíveis na vitrine, tudo em ordem alfabética.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getCategoryTree(): array
    {
        $rows = Product::query()
            ->storefront()
            ->whereNotNull('category_id')
            ->selectRaw('category_id, subcategory, family, COUNT(*) as product_count')
            ->groupBy('category_id', 'subcategory', 'family')
            ->get();

        $label = fn (string $raw) => Str::title(mb_strtolower($raw));
        $sortKey = fn (string $text) => Str::ascii(mb_strtolower($text));

        $byCategory = [];
        foreach ($rows as $row) {
            $sub = trim((string) $row->subcategory);
            $fam = trim((string) $row->family);
            if ($sub === '') {
                continue;
            }

            $subKey = mb_strtolower($sub);
            $bucket = &$byCategory[$row->category_id][$subKey];
            $bucket ??= ['value' => $sub, 'label' => $label($sub), 'product_count' => 0, 'families' => []];
            $bucket['product_count'] += (int) $row->product_count;

            if ($fam !== '') {
                $famKey = mb_strtolower($fam);
                $f = &$bucket['families'][$famKey];
                $f ??= ['value' => $fam, 'label' => $label($fam), 'product_count' => 0];
                $f['product_count'] += (int) $row->product_count;
                unset($f);
            }
            unset($bucket);
        }

        return array_map(function (array $category) use ($byCategory, $sortKey) {
            $subs = array_values($byCategory[$category['id']] ?? []);
            foreach ($subs as &$sub) {
                $families = array_values($sub['families']);
                usort($families, fn ($a, $b) => $sortKey($a['label']) <=> $sortKey($b['label']));
                $sub['families'] = $families;
            }
            unset($sub);
            usort($subs, fn ($a, $b) => $sortKey($a['label']) <=> $sortKey($b['label']));

            $category['subcategories'] = $subs;

            return $category;
        }, self::getCategories());
    }

    public static function getCategoryBySlug(string $slug): ?array
    {
        $category = Category::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->withCount(['products' => fn (Builder $q) => $q->storefront()])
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
            ->appends(request()->except('partial'))
            ->through(fn (Product $product) => self::formatProduct($product));
    }

    private static function buildProductsQuery(array $filters = []): Builder
    {
        $query = Product::query()
            ->storefront()
            ->with(['category', 'variants', 'images']);

        if (! empty($filters['category'])) {
            $categorySlug = (string) $filters['category'];
            $query->whereHas('category', fn (Builder $q) => $q->where('slug', $categorySlug));
        }

        if (! empty($filters['subcategory'])) {
            $subcategory = mb_strtolower(trim((string) $filters['subcategory']));
            $query->whereRaw('LOWER(subcategory) = ?', [$subcategory]);
        }

        if (! empty($filters['family'])) {
            $family = mb_strtolower(trim((string) $filters['family']));
            $query->whereRaw('LOWER(family) = ?', [$family]);
        }

        if (! empty($filters['query'])) {
            $term = mb_strtolower(trim((string) $filters['query']));
            $like = '%' . addcslashes($term, '%_\\') . '%';

            $query->where(function (Builder $q) use ($like) {
                $q->whereRaw('LOWER(name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(sku) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(subcategory) LIKE ?', [$like])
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
            default => $query->orderByDesc('featured')->orderBy('name'),
        };

        return $query;
    }

    public static function getProductById(int $id): ?array
    {
        $product = Product::query()
            ->storefront()
            ->with(['category', 'variants', 'images'])
            ->find($id);

        return $product ? self::formatProduct($product) : null;
    }

    public static function getFeaturedProducts(int $limit = 4): array
    {
        $products = Product::query()
            ->storefront()
            ->where('featured', true)
            ->with(['category', 'variants', 'images'])
            ->orderBy('id')
            ->limit($limit)
            ->get();

        // Sem destaques marcados, mostra os primeiros produtos disponíveis do ERP.
        if ($products->isEmpty()) {
            $products = Product::query()
                ->storefront()
                ->with(['category', 'variants', 'images'])
                ->orderBy('name')
                ->limit($limit)
                ->get();
        }

        return $products->map(fn (Product $product) => self::formatProduct($product))->all();
    }

    public static function getNewArrivals(int $limit = 4): array
    {
        $products = Product::query()
            ->storefront()
            ->where('is_new', true)
            ->with(['category', 'variants', 'images'])
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        if ($products->isEmpty()) {
            $products = Product::query()
                ->storefront()
                ->with(['category', 'variants', 'images'])
                ->orderByDesc('id')
                ->limit($limit)
                ->get();
        }

        return $products->map(fn (Product $product) => self::formatProduct($product))->all();
    }

    public static function getRelatedProducts(int $currentId, string $categorySlug, int $limit = 4): array
    {
        $sameCategory = Product::query()
            ->storefront()
            ->where('id', '!=', $currentId)
            ->whereHas('category', fn (Builder $q) => $q->where('slug', $categorySlug))
            ->with(['category', 'variants', 'images'])
            ->orderBy('id')
            ->limit($limit)
            ->get();

        if ($sameCategory->count() < $limit) {
            $excludeIds = $sameCategory->pluck('id')->push($currentId)->all();

            $others = Product::query()
                ->storefront()
                ->whereNotIn('id', $excludeIds)
                ->with(['category', 'variants', 'images'])
                ->orderBy('id')
                ->limit($limit - $sameCategory->count())
                ->get();

            $sameCategory = $sameCategory->concat($others);
        }

        return $sameCategory->map(fn (Product $product) => self::formatProduct($product))->all();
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
        // Capa da categoria = foto real de um produto disponível dela (ERP), nunca foto de outra linha.
        $cover = Product::query()
            ->storefront()
            ->where('category_id', $category->id)
            ->with('images')
            ->orderByDesc('featured')
            ->orderBy('id')
            ->get()
            ->map(fn (Product $p) => self::galleryOf($p)[0] ?? null)
            ->filter()
            ->first();

        $fallback = config('catalog.erp_only') ? self::placeholder() : ($category->image ?? self::placeholder());

        return [
            'id' => $category->id,
            'slug' => $category->slug,
            'name' => $category->name,
            'short_name' => $category->short_name ?? $category->name,
            'description' => $category->description ?? '',
            'product_count' => (int) ($category->products_count ?? 0),
            'featured' => (bool) $category->featured,
            'image' => $cover ?? $fallback,
        ];
    }

    /** Somente imagens já armazenadas localmente (URL do ERP pode ser interna/inacessível ao navegador). */
    private static function galleryOf(Product $product): array
    {
        return $product->images
            ->pluck('path')
            ->filter(fn ($path) => is_string($path) && $path !== '' && ! preg_match('#^https?://#i', $path))
            ->unique()
            ->values()
            ->all();
    }

    /** Menor preço entre as variações ativas com estoque (preço de entrada "a partir de"). */
    private static function resolvePrice(Product $product): float
    {
        $available = $product->variants->filter(fn ($v) => $v->is_active && $v->stock > 0 && $v->price > 0);

        if ($available->isNotEmpty()) {
            return (float) $available->min('price');
        }

        return (float) $product->price;
    }

    private static function formatProduct(Product $product): array
    {
        $gallery = self::galleryOf($product);
        $primaryImage = $gallery[0] ?? self::placeholder();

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
            'price' => self::resolvePrice($product),
            'stock' => (int) $product->stock,
            'sku' => $product->sku,
            'image' => $primaryImage,
            'gallery' => $gallery,
            'description' => $product->description ?? '',
            // Especificações só existem se cadastradas no ERP; nada é inventado pela vitrine.
            'specifications' => $product->specifications ?: [],
            'variants' => $product->variants
                ->where('is_active', true)
                ->map(fn ($v) => [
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
