<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ErpIsSourceOfTruthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.erp.url' => 'http://erp.test',
            'services.erp.token' => 'test-token',
            'catalog.erp_only' => true,
        ]);
    }

    private function erpProduct(int $id, array $overrides = []): array
    {
        return array_merge([
            'id' => $id,
            'ativo' => true,
            'sku' => "SKU-{$id}",
            'gtin' => null,
            'nome' => "CABINE TESTE {$id}",
            'descricao' => 'Descrição do ERP',
            'valor_produto' => 100.0,
            'categoria' => ['id' => 900, 'nome' => 'MANICURE', 'slug' => 'manicure'],
            'subcategoria' => ['id' => 901, 'nome' => 'ELETRONICOS', 'slug' => 'eletronicos'],
            'variacoes' => [
                ['id' => $id * 10, 'sku' => "SKU-{$id}-V", 'preco_varejo' => 110.0, 'preco_atacado' => 90.0, 'estoque' => 2, 'ativo' => true],
            ],
            'imagens' => [],
            'updated_at' => now()->toIso8601String(),
        ], $overrides);
    }

    private array $erpPayload = [];

    private bool $erpFaked = false;

    private function fakeErp(array $products): void
    {
        $this->erpPayload = $products;

        // Registra o fake uma única vez; chamadas seguintes só trocam o payload retornado.
        if (! $this->erpFaked) {$this->erpFaked = true;
            Http::fake([
                'http://erp.test/api/v1/ecommerce/produtos*' => fn () => Http::response([
                    'data' => $this->erpPayload,
                    'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 50, 'total' => count($this->erpPayload)],
                ]),
            ]);
        }
    }

    public function test_only_active_in_stock_erp_products_reach_the_storefront(): void
    {
        $this->seed(CatalogSeeder::class); // produtos mock não podem aparecer

        $this->fakeErp([
            $this->erpProduct(1),
            $this->erpProduct(2, ['ativo' => false]),
            $this->erpProduct(3, ['variacoes' => [['id' => 30, 'sku' => 'SKU-3-V', 'preco_varejo' => 50, 'preco_atacado' => 0, 'estoque' => 0, 'ativo' => true]]]),
        ]);

        $this->artisan('erp:sync-products')->assertSuccessful();

        $this->get('/produtos')
            ->assertOk()
            ->assertSee('CABINE TESTE 1')
            ->assertDontSee('CABINE TESTE 2')
            ->assertDontSee('CABINE TESTE 3')
            ->assertDontSee('Builder Gel');

        $visible = Product::where('erp_produto_id', 1)->firstOrFail();
        $this->get('/produto/' . $visible->id)->assertOk();

        $noStock = Product::where('erp_produto_id', 3)->firstOrFail();
        $this->get('/produto/' . $noStock->id)->assertNotFound();
        $this->get('/produto/1')->assertNotFound(); // produto mock não é exibido
    }

    public function test_category_comes_from_erp_and_menu_has_no_mock_categories(): void
    {
        $this->seed(CatalogSeeder::class);
        $this->fakeErp([$this->erpProduct(1)]);

        $this->artisan('erp:sync-products')->assertSuccessful();

        $category = Category::where('slug', 'manicure')->firstOrFail();
        $this->assertSame($category->id, Product::where('erp_produto_id', 1)->first()->category_id);
        $this->assertSame('ELETRONICOS', Product::where('erp_produto_id', 1)->first()->subcategory);

        $this->get('/')->assertOk()->assertSee('Manicure')->assertDontSee('Cabines &amp; Equipamentos', false);
    }

    public function test_gallery_uses_only_erp_images_and_never_mock_or_remote_images(): void
    {
        $this->seed(CatalogSeeder::class);

        // Produto mock com mesmo SKU, que já tinha galeria de demonstração (cabine + gel).
        $mock = Product::where('sku', 'CAB-UV-48W')->first();
        $this->assertNotNull($mock);
        $this->assertGreaterThan(0, $mock->images()->count());
        $mock->update(['lock_image' => false]);

        $this->fakeErp([$this->erpProduct(7, ['sku' => 'CAB-UV-48W', 'imagens' => [
            ['id' => 70, 'produto_variacao_id' => null, 'url' => 'http://erp-nginx/storage/p/cabine.jpg', 'ordem' => 0, 'is_principal' => true],
        ]])]);
        Http::fake(['http://erp-nginx/*' => Http::response('', 404)]);

        $this->artisan('erp:sync-products')->assertSuccessful();

        $product = Product::where('erp_produto_id', 7)->firstOrFail();
        $this->assertSame($mock->id, $product->id);
        $this->assertSame(1, $product->images()->count()); // mock removido, só a foto do ERP
        $this->assertNull($product->images()->whereNull('erp_imagem_id')->first());

        // Foto remota (ainda não baixada) não vai para o navegador: placeholder.
        $page = $this->get('/produto/' . $product->id)->assertOk();
        $page->assertDontSee('/images/products/builder-gel.jpg');
        $page->assertDontSee('http://erp-nginx');
        $page->assertSee(config('catalog.placeholder_image'));
    }

    public function test_specifications_exist_only_when_erp_provides_them(): void
    {
        $this->fakeErp([
            $this->erpProduct(1, ['especificacoes' => [
                ['chave' => 'Potência', 'valor' => '48W', 'ordem' => 2],
                ['chave' => 'Alimentação', 'valor' => 'Bivolt', 'ordem' => 1],
                ['chave' => 'Vazio', 'valor' => '', 'ordem' => 3],
            ]]),
            $this->erpProduct(2),
        ]);

        $this->artisan('erp:sync-products')->assertSuccessful();

        $with = Product::where('erp_produto_id', 1)->firstOrFail();
        $this->assertSame(['Alimentação' => 'Bivolt', 'Potência' => '48W'], $with->specifications);
        $this->get('/produto/' . $with->id)->assertSee('Especificações Técnicas');

        $without = Product::where('erp_produto_id', 2)->firstOrFail();
        $this->assertEmpty($without->specifications);
        $this->get('/produto/' . $without->id)->assertDontSee('Especificações Técnicas');
    }

    public function test_price_is_lowest_available_variant_and_inactive_variants_are_ignored(): void
    {
        $this->fakeErp([$this->erpProduct(1, ['variacoes' => [
            ['id' => 10, 'sku' => 'A', 'preco_varejo' => 80, 'preco_atacado' => 0, 'estoque' => 0, 'ativo' => true],   // sem estoque
            ['id' => 11, 'sku' => 'B', 'preco_varejo' => 120, 'preco_atacado' => 0, 'estoque' => 3, 'ativo' => true],
            ['id' => 12, 'sku' => 'C', 'preco_varejo' => 99, 'preco_atacado' => 0, 'estoque' => 9, 'ativo' => false], // inativa
            ['id' => 13, 'sku' => 'D', 'preco_varejo' => 130, 'preco_atacado' => 0, 'estoque' => 2, 'ativo' => true],
        ]])]);

        $this->artisan('erp:sync-products')->assertSuccessful();

        $product = Product::where('erp_produto_id', 1)->firstOrFail();
        $this->assertSame(120.0, $product->price);
        $this->assertSame(5, $product->stock); // 3 + 2 (ignora inativa e zerada)
    }

    public function test_full_sync_deactivates_products_that_left_the_erp(): void
    {
        $this->fakeErp([$this->erpProduct(1), $this->erpProduct(2)]);
        $this->artisan('erp:sync-products')->assertSuccessful();
        $this->assertSame(2, Product::where('is_active', true)->count());

        $this->fakeErp([$this->erpProduct(1)]);
        $this->artisan('erp:sync-products')->assertSuccessful();

        $this->assertTrue(Product::where('erp_produto_id', 1)->first()->is_active);
        $this->assertFalse(Product::where('erp_produto_id', 2)->first()->is_active);
    }

    public function test_inactive_flag_from_erp_deactivates_existing_product_on_incremental_sync(): void
    {
        $this->fakeErp([$this->erpProduct(1)]);
        $this->artisan('erp:sync-products')->assertSuccessful();

        $this->fakeErp([$this->erpProduct(1, ['ativo' => false])]);
        $this->artisan('erp:sync-products', ['--since' => now()->subDay()->toIso8601String()])->assertSuccessful();

        $product = Product::where('erp_produto_id', 1)->firstOrFail();
        $this->assertFalse($product->is_active);
        $this->get('/produtos')->assertDontSee('CABINE TESTE 1');
    }

    public function test_categories_are_sorted_alphabetically(): void
    {
        $this->fakeErp([
            $this->erpProduct(1, ['categoria' => ['id' => 1, 'nome' => 'Sobrancelhas', 'slug' => 'sobrancelhas']]),
            $this->erpProduct(2, ['categoria' => ['id' => 2, 'nome' => 'Acessórios', 'slug' => 'acessorios']]),
            $this->erpProduct(3, ['categoria' => ['id' => 3, 'nome' => 'Boca', 'slug' => 'boca']]),
        ]);

        $this->artisan('erp:sync-products')->assertSuccessful();

        $names = array_column(\App\Services\CatalogService::getCategories(), 'name');
        $this->assertSame(['Acessórios', 'Boca', 'Sobrancelhas'], $names);
    }

    public function test_subcategories_are_listed_and_filter_catalog_and_category_pages(): void
    {
        $this->fakeErp([
            $this->erpProduct(1, [
                'nome' => 'CABINE LED UV',
                'categoria' => ['id' => 1, 'nome' => 'Manicure', 'slug' => 'manicure'],
                'subcategoria' => ['id' => 10, 'nome' => 'ELETRONICOS', 'slug' => 'eletronicos'],
            ]),
            $this->erpProduct(2, [
                'nome' => 'ESMALTE GEL NUDE',
                'categoria' => ['id' => 1, 'nome' => 'Manicure', 'slug' => 'manicure'],
                'subcategoria' => ['id' => 11, 'nome' => 'ESMALTES', 'slug' => 'esmaltes'],
            ]),
            $this->erpProduct(3, [
                'nome' => 'PINCA OURO',
                'categoria' => ['id' => 2, 'nome' => 'Cilios', 'slug' => 'cilios'],
                'subcategoria' => ['id' => 12, 'nome' => 'PINCAS', 'slug' => 'pincas'],
            ]),
        ]);

        $this->artisan('erp:sync-products')->assertSuccessful();

        $manicureSubs = \App\Services\CatalogService::getSubcategories('manicure');
        $this->assertSame(['Eletronicos', 'Esmaltes'], array_column($manicureSubs, 'label'));

        $this->get('/produtos?subcategoria=ESMALTES')
            ->assertOk()
            ->assertSee('ESMALTE GEL NUDE')
            ->assertDontSee('CABINE LED UV')
            ->assertDontSee('PINCA OURO');

        $this->get('/c/manicure?subcategoria=ELETRONICOS')
            ->assertOk()
            ->assertSee('CABINE LED UV')
            ->assertDontSee('ESMALTE GEL NUDE');
    }

    public function test_category_drilldown_tree_has_subcategories_and_families(): void
    {
        $manicure = ['id' => 1, 'nome' => 'Manicure', 'slug' => 'manicure'];
        $this->fakeErp([
            $this->erpProduct(1, [
                'nome' => 'CABINE SUN ONE',
                'categoria' => $manicure,
                'subcategoria' => ['id' => 10, 'nome' => 'ELETRONICOS', 'slug' => 'eletronicos'],
                'familia' => ['id' => 20, 'nome' => 'CABINE', 'slug' => 'cabine'],
            ]),
            $this->erpProduct(2, [
                'nome' => 'CABINE Q8',
                'categoria' => $manicure,
                'subcategoria' => ['id' => 10, 'nome' => 'ELETRONICOS', 'slug' => 'eletronicos'],
                'familia' => ['id' => 20, 'nome' => 'CABINE', 'slug' => 'cabine'],
            ]),
            $this->erpProduct(3, [
                'nome' => 'LIXADEIRA ELETRICA',
                'categoria' => $manicure,
                'subcategoria' => ['id' => 10, 'nome' => 'ELETRONICOS', 'slug' => 'eletronicos'],
                'familia' => ['id' => 21, 'nome' => 'LIXADEIRA', 'slug' => 'lixadeira'],
            ]),
            $this->erpProduct(4, [
                'nome' => 'ESMALTE GEL NUDE',
                'categoria' => $manicure,
                'subcategoria' => ['id' => 11, 'nome' => 'ESMALTES', 'slug' => 'esmaltes'],
                'familia' => null,
            ]),
        ]);

        $this->artisan('erp:sync-products')->assertSuccessful();

        $tree = \App\Services\CatalogService::getCategoryTree();
        $this->assertCount(1, $tree);
        $this->assertSame(4, $tree[0]['product_count']);
        $this->assertSame(['Eletronicos', 'Esmaltes'], array_column($tree[0]['subcategories'], 'label'));

        $eletronicos = $tree[0]['subcategories'][0];
        $this->assertSame(3, $eletronicos['product_count']);
        $this->assertSame(['Cabine', 'Lixadeira'], array_column($eletronicos['families'], 'label'));
        $this->assertSame(2, $eletronicos['families'][0]['product_count']);
        $this->assertSame([], $tree[0]['subcategories'][1]['families']);

        // Navegacao em niveis: so expande o nível ativo
        $this->get('/produtos')->assertOk()->assertSee('Manicure')->assertDontSee('Lixadeira');
        $this->get('/produtos?categoria=manicure')->assertOk()->assertSee('Eletronicos')->assertDontSee('Lixadeira');
        $this->get('/produtos?categoria=manicure&subcategoria=ELETRONICOS')->assertOk()->assertSee('Lixadeira');

        $this->get('/produtos?categoria=manicure&subcategoria=ELETRONICOS&familia=LIXADEIRA')
            ->assertOk()
            ->assertSee('LIXADEIRA ELETRICA')
            ->assertDontSee('CABINE SUN ONE')
            ->assertDontSee('ESMALTE GEL NUDE');
    }
}
