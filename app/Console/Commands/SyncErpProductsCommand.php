<?php

namespace App\Console\Commands;

use App\Jobs\DownloadErpProductImageJob;
use App\Models\Category;
use App\Models\CategoryErpMapping;
use App\Models\ErpSyncLog;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Services\Erp\ErpClient;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class SyncErpProductsCommand extends Command
{
    protected $signature = 'erp:sync-products {--since= : Data ISO8601 para sincronização incremental} {--source=manual : Origem da execução (manual ou cron)}';

    protected $description = 'Sincroniza produtos, variações e imagens do KN ERP respeitando lock_image e lock_copy.';

    public function handle(ErpClient $erpClient): int
    {
        $startedAt = now();
        $processed = 0;
        $failed = 0;
        $since = $this->option('since') ? (string) $this->option('since') : null;

        try {
            $page = 1;
            $lastPage = 1;

            do {
                $response = $erpClient->getProducts($page, 50, $since);
                $items = $response['data'] ?? [];
                $lastPage = (int) ($response['meta']['last_page'] ?? 1);

                foreach ($items as $erpProduct) {
                    try {
                        $this->syncSingleProduct($erpProduct);
                        $processed++;
                    } catch (Throwable $e) {
                        $failed++;
                        $this->warn("Falha no produto ERP #{$erpProduct['id']}: {$e->getMessage()}");
                    }
                }

                $page++;
            } while ($page <= $lastPage);

            ErpSyncLog::create([
                'entity' => 'products',
                'direction' => 'erp_to_ecom',
                'status' => $failed > 0 ? 'partial' : 'success',
                'records_processed' => $processed,
                'records_failed' => $failed,
                'message' => "Produtos sincronizados: {$processed}, falhas: {$failed}.",
                'context' => ['source' => (string) $this->option('source')],
                'started_at' => $startedAt,
                'finished_at' => now(),
            ]);

            $this->info("Sincronização de produtos concluída ({$processed} processados, {$failed} falhas).");
            return $failed > 0 ? self::FAILURE : self::SUCCESS;
        } catch (Throwable $e) {
            ErpSyncLog::create([
                'entity' => 'products',
                'direction' => 'erp_to_ecom',
                'status' => 'failed',
                'records_processed' => $processed,
                'records_failed' => $failed + 1,
                'message' => $e->getMessage(),
                'context' => ['source' => (string) $this->option('source')],
                'started_at' => $startedAt,
                'finished_at' => now(),
            ]);

            $this->error('Erro ao sincronizar produtos: ' . $e->getMessage());
            return self::FAILURE;
        }
    }

    private function syncSingleProduct(array $erpProduct): void
    {
        DB::transaction(function () use ($erpProduct) {
            $erpId = (int) $erpProduct['id'];
            $sku = (string) ($erpProduct['sku'] ?: "ERP-{$erpId}");
            $nome = (string) ($erpProduct['nome'] ?? "Produto {$erpId}");

            $existing = Product::where('erp_produto_id', $erpId)
                ->orWhere('sku', $sku)
                ->first();

            $categoryId = $this->resolveCategoryId($erpProduct['categoria'] ?? null, $existing?->category_id);

            $variacoes = $erpProduct['variacoes'] ?? [];
            $totalStock = ! empty($variacoes)
                ? (int) collect($variacoes)->sum(fn ($v) => max(0, (int) ($v['estoque'] ?? 0)))
                : 0;

            $firstPrice = ! empty($variacoes)
                ? (float) ($variacoes[0]['preco_varejo'] ?? $erpProduct['valor_produto'] ?? 0)
                : (float) ($erpProduct['valor_produto'] ?? 0);

            $payload = [
                'erp_produto_id' => $erpId,
                'category_id' => $categoryId,
                'sku' => $sku,
                'gtin' => $erpProduct['gtin'] ?? null,
                'subcategory' => $erpProduct['subcategoria']['nome'] ?? ($existing?->subcategory),
                'price' => $firstPrice,
                'stock' => $totalStock,
                'is_active' => true,
                'erp_updated_at' => $erpProduct['updated_at'] ?? now(),
            ];

            if (! $existing || ! $existing->lock_copy) {
                $payload['name'] = $nome;
                $payload['description'] = $erpProduct['descricao'] ?? null;
            }

            if (! $existing) {
                $payload['slug'] = $this->uniqueSlug($nome, $erpId);
                $product = Product::create($payload);
            } else {
                $existing->update($payload);
                $product = $existing;
            }

            foreach ($variacoes as $v) {
                $vId = (int) $v['id'];
                $vSku = (string) ($v['sku'] ?: "{$sku}-{$vId}");

                $existingVariant = ProductVariant::where('erp_variacao_id', $vId)
                    ->orWhere('sku', $vSku)
                    ->first();

                $variantPayload = [
                    'product_id' => $product->id,
                    'erp_variacao_id' => $vId,
                    'name' => $existingVariant?->name ?: $vSku,
                    'sku' => $vSku,
                    'gtin' => $v['gtin'] ?? null,
                    'price' => (float) ($v['preco_varejo'] ?? $firstPrice),
                    'wholesale_price' => (float) ($v['preco_atacado'] ?? 0),
                    'stock' => max(0, (int) ($v['estoque'] ?? 0)),
                    'is_active' => (bool) ($v['ativo'] ?? true),
                    'erp_updated_at' => now(),
                ];

                if ($existingVariant) {
                    $existingVariant->update($variantPayload);
                } else {
                    ProductVariant::create($variantPayload);
                }
            }

            if (! $product->lock_image) {
                foreach ($erpProduct['imagens'] ?? [] as $img) {
                    $imgId = (int) ($img['id'] ?? 0);
                    $url = (string) ($img['url'] ?? '');
                    if ($imgId <= 0 || $url === '') {
                        continue;
                    }

                    $record = ProductImage::updateOrCreate(
                        ['erp_imagem_id' => $imgId],
                        [
                            'product_id' => $product->id,
                            'source_url' => $url,
                            'path' => $url,
                            'is_primary' => (bool) ($img['is_principal'] ?? false),
                            'sort_order' => (int) ($img['ordem'] ?? 0),
                        ]
                    );

                    DownloadErpProductImageJob::dispatch($record->id);
                }
            }
        });
    }

    private function resolveCategoryId(?array $erpCategory, ?int $fallbackCategoryId): ?int
    {
        if (! $erpCategory) {
            return $fallbackCategoryId;
        }

        $mapping = CategoryErpMapping::where('erp_taxonomia_no_id', (int) $erpCategory['id'])->first();
        if ($mapping) {
            return $mapping->category_id;
        }

        if (! empty($erpCategory['slug'])) {
            $category = Category::where('slug', $erpCategory['slug'])->first();
            if ($category) {
                return $category->id;
            }
        }

        return $fallbackCategoryId;
    }

    private function uniqueSlug(string $name, int $erpId): string
    {
        $base = Str::slug($name) ?: "produto-{$erpId}";
        $slug = $base;
        $suffix = 1;

        while (Product::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$erpId}" . ($suffix > 1 ? "-{$suffix}" : '');
            $suffix++;
        }

        return $slug;
    }
}
