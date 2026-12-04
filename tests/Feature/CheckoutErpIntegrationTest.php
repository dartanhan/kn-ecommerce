<?php

namespace Tests\Feature;

use App\Jobs\SyncOrderToErpJob;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class CheckoutErpIntegrationTest extends TestCase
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

    private function seedErpLinkedProduct(int $stock = 10): array
    {
        $category = Category::create([
            'slug' => 'cilios',
            'name' => 'Cílios',
            'short_name' => 'Cílios',
            'is_active' => true,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'erp_produto_id' => 1,
            'name' => 'Pinça Titânio',
            'slug' => 'pinca-titanio',
            'sku' => 'PIN-001',
            'price' => 79.90,
            'stock' => $stock,
            'is_active' => true,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'erp_variacao_id' => 1,
            'name' => 'Curva',
            'sku' => 'PIN-001-CURVA',
            'price' => 79.90,
            'stock' => $stock,
            'is_active' => true,
        ]);

        return [$product, $variant];
    }

    private function checkoutPayload(): array
    {
        return [
            'customer_email' => 'cliente@teste.com.br',
            'customer_name' => 'Cliente Teste',
            'customer_document' => '123.456.789-00',
            'customer_phone' => '11999999999',
            'cep' => '01418-100',
            'rua' => 'Alameda Santos',
            'numero' => '1200',
            'complemento' => 'Apto 82',
            'bairro' => 'Cerqueira César',
            'cidade' => 'São Paulo',
            'uf' => 'SP',
            'payment_method' => 'pix',
        ];
    }

    public function test_checkout_validates_erp_stock_creates_order_and_syncs_sale(): void
    {
        [$product, $variant] = $this->seedErpLinkedProduct(10);

        Http::fake([
            'http://erp.test/api/v1/ecommerce/estoque*' => Http::response([
                'data' => [
                    ['sku' => 'PIN-001-CURVA', 'estoque' => 10],
                ],
            ]),
            'http://erp.test/api/v1/ecommerce/vendas' => Http::response([
                'already_exists' => false,
                'data' => [
                    'venda_id' => 42,
                    'codigo' => 'EC-TESTE42',
                    'status' => 'finalizada',
                    'total' => 159.80,
                ],
            ], 201),
        ]);

        $this->post('/carrinho/adicionar', [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantidade' => 2,
        ])->assertRedirect('/carrinho');

        $response = $this->post('/checkout', $this->checkoutPayload());
        $order = Order::firstOrFail();

        $response->assertRedirect('/pedido/concluido?code=' . $order->code);
        $this->assertSame('synced', $order->erp_sync_status);
        $this->assertSame(42, $order->erp_venda_id);
        $this->assertSame('EC-TESTE42', $order->erp_codigo);
        $this->assertSame(8, $variant->fresh()->stock);
        $this->assertSame(8, $product->fresh()->stock);
    }

    public function test_checkout_blocks_when_erp_reports_insufficient_stock(): void
    {
        [$product, $variant] = $this->seedErpLinkedProduct(10);

        Http::fake([
            'http://erp.test/api/v1/ecommerce/estoque*' => Http::response([
                'data' => [
                    ['sku' => 'PIN-001-CURVA', 'estoque' => 1],
                ],
            ]),
        ]);

        $this->post('/carrinho/adicionar', [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantidade' => 2,
        ]);

        $this->post('/checkout', $this->checkoutPayload())
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_checkout_queues_retry_job_when_erp_is_temporarily_unavailable(): void
    {
        Queue::fake();
        [$product, $variant] = $this->seedErpLinkedProduct(10);

        Http::fake([
            'http://erp.test/api/v1/ecommerce/estoque*' => Http::response([
                'data' => [
                    ['sku' => 'PIN-001-CURVA', 'estoque' => 10],
                ],
            ]),
            'http://erp.test/api/v1/ecommerce/vendas' => Http::response(['message' => 'Erro interno'], 500),
        ]);

        $this->post('/carrinho/adicionar', [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantidade' => 1,
        ]);

        $this->post('/checkout', $this->checkoutPayload())->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertSame('pending', $order->erp_sync_status);
        Queue::assertPushed(SyncOrderToErpJob::class);
    }
}
