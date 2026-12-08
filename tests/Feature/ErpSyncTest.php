<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ErpSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.erp.url' => 'http://erp.test',
            'services.erp.token' => 'test-token',
        ]);
    }

    public function test_sync_categories_and_products_respects_locks(): void
    {
        $this->seed(CatalogSeeder::class);

        Http::fake([
            'http://erp.test/api/v1/ecommerce/categorias' => Http::response([
                'data' => [
                    ['id' => 10, 'pai_id' => null, 'nivel' => 'categoria', 'nome' => 'Esmaltação em Gel', 'slug' => 'esmalte-gel', 'ordem' => 1],
                ],
            ]),
            'http://erp.test/api/v1/ecommerce/produtos*' => Http::response([
                'data' => [
                    [
                        'id' => 50,
                        'sku' => 'ESM-RGE-02',
                        'gtin' => '7890000000012',
                        'nome' => 'Nome Cru do ERP',
                        'descricao' => 'Descrição crua do ERP',
                        'valor_produto' => 45.00,
                        'categoria' => ['id' => 10, 'nome' => 'Esmaltação em Gel', 'slug' => 'esmalte-gel'],
                        'subcategoria' => ['id' => 11, 'nome' => 'Esmaltes', 'slug' => 'esmaltes'],
                        'variacoes' => [
                            ['id' => 501, 'sku' => 'ESM-RGE-02-BX', 'preco_varejo' => 49.90, 'preco_atacado' => 35.00, 'estoque' => 33, 'ativo' => true],
                        ],
                        'imagens' => [],
                        'updated_at' => now()->toIso8601String(),
                    ],
                ],
                'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 50, 'total' => 1],
            ]),
            'http://erp.test/api/v1/ecommerce/estoque*' => Http::response([
                'data' => [
                    ['variacao_id' => 501, 'sku' => 'ESM-RGE-02-BX', 'estoque' => 27, 'preco_varejo' => 49.90, 'preco_atacado' => 35.00, 'ativo' => true],
                ],
            ]),
        ]);

        $this->artisan('erp:sync-categories')->assertSuccessful();
        $this->assertDatabaseHas('category_erp_mappings', ['erp_taxonomia_no_id' => 10]);

        $this->artisan('erp:sync-products')->assertSuccessful();

        $lockedProduct = Product::where('sku', 'ESM-RGE-02')->firstOrFail();
        // lock_copy = true preserva o nome editorial da loja, mas atualiza preço e estoque do ERP
        $this->assertSame('Esmalte em Gel Coleção Rouge Éclat 15ml', $lockedProduct->name);
        $this->assertSame(49.90, $lockedProduct->price);
        $this->assertSame(33, $lockedProduct->stock);

        $this->artisan('erp:sync-stock')->assertSuccessful();
        // variações de demonstração que não existem no ERP são desativadas: só vale o estoque do ERP
        $this->assertSame(27, $lockedProduct->fresh()->stock);
        $this->assertSame(27, ProductVariant::where('sku', 'ESM-RGE-02-BX')->firstOrFail()->stock);
    }
}
