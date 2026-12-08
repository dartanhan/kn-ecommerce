<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Services\CatalogService;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Estes testes usam o seeder de demonstração (sem vínculo com o ERP).
        config(['catalog.erp_only' => false]);
    }

    public function test_catalog_seeder_preserves_curated_categories_and_locks(): void
    {
        $this->seed(CatalogSeeder::class);

        $this->assertDatabaseCount('categories', 5);
        $this->assertDatabaseCount('products', 8);

        $product = Product::where('sku', 'GEL-BLD-01')->firstOrFail();
        $this->assertTrue($product->lock_image);
        $this->assertTrue($product->lock_copy);
        $this->assertCount(3, $product->variants);
        $this->assertCount(3, $product->images);
    }

    public function test_catalog_service_filters_and_category_image_fallback(): void
    {
        $this->seed(CatalogSeeder::class);

        $category = Category::where('slug', 'equipamentos')->firstOrFail();
        $noImageProduct = Product::create([
            'category_id' => $category->id,
            'name' => 'Lixadeira Elétrica Bivolt',
            'slug' => 'lixadeira-eletrica-bivolt',
            'sku' => 'LIX-001',
            'price' => 199.90,
            'stock' => 5,
            'is_active' => true,
        ]);

        $formatted = CatalogService::getProductById($noImageProduct->id);
        $this->assertNotNull($formatted);
        $this->assertSame(config('catalog.placeholder_image'), $formatted['image']);

        $search = CatalogService::getProducts(['query' => 'Lixadeira']);
        $this->assertCount(1, $search);
        $this->assertSame('LIX-001', $search[0]['sku']);

        $wildcardSearch = CatalogService::getProducts(['query' => '%']);
        $this->assertCount(0, $wildcardSearch);
    }

    public function test_storefront_pages_render_from_database_catalog(): void
    {
        $this->seed(CatalogSeeder::class);

        $this->get('/')->assertOk()->assertSee('Builder Gel');
        $this->get('/produtos')->assertOk()->assertSee('Esmaltação em Gel')->assertDontSee('TOP-DMD-06');
        $this->get('/c/esmalte-gel')->assertOk()->assertSee('Rouge Éclat');
        $this->get('/produto/1')->assertOk()->assertSee('GEL-BLD-01');
        $this->get('/busca?q=Builder')->assertOk()->assertSee('Builder Gel');

        $paginator = CatalogService::getPaginatedProducts([], 3);
        $this->assertCount(3, $paginator->items());
        $this->assertSame(7, $paginator->total());

        $uncategorized = Product::create([
            'category_id' => null,
            'name' => 'Produto Sem Categoria ERP',
            'slug' => 'produto-sem-categoria-erp',
            'sku' => 'ERP-NOCAT-1',
            'price' => 59.90,
            'stock' => 4,
            'is_active' => true,
        ]);

        $this->get('/produto/' . $uncategorized->id)->assertOk()->assertSee('ERP-NOCAT-1');
    }
}
