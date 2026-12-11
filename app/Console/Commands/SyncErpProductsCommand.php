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

    protected $description = 'Sincroniza produtos, variações e imagens do KN ERP (ativo, estoque, preço, categoria e imagens do ERP).';

    /** @var array<int,bool> IDs do ERP vistos na execução (usado para desativar o que sumiu do ERP). */
    private array $seenErpIds = [];

    public function handle(ErpClient $erpClient): int
    {
        $startedAt = now();
        $processed = 0;
        $failed = 0;
        $deactivated = 0;
        $this->seenErpIds = [];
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
                        $this->seenErpIds[(int) $erpProduct['id']] = true;
                        $processed++;
                    } catch (Throwable $e) {
                        $failed++;
                        $this->warn("Falha no produto ERP #{$erpProduct['id']}: {$e->getMessage()}");
                    }
                }

                $page++;
            } while ($page <= $lastPage);

            // Sincronização completa: o que não veio do ERP (excluído/inativado) sai da vitrine.
            if ($since === null && $failed === 0 && ! empty($this->seenErpIds)) {
                $deactivated = Product::whereNotNull('erp_produto_id')
                    ->where('is_active', true)
                    ->whereNotIn('erp_produto_id', array_keys($this->seenErpIds))
                    ->update(['is_active' => false]);
            }

            ErpSyncLog::create([
                'entity' => 'products',
                'direction' => 'erp_to_ecom',
                'status' => $failed > 0 ? 'partial' : 'success',
                'records_processed' => $processed,
                'records_failed' => $failed,
                'message' => "Produtos sincronizados: {$processed}, falhas: {$failed}, desativados por ausência no ERP: {$deactivated}.",
                'context' => ['source' => (string) $this->option('source')],
                'started_at' => $startedAt,
                'finished_at' => now(),
            ]);

            $this->info("Sincronização de produtos concluída ({$processed} processados, {$failed} falhas, {$deactivated} desativados).");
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
            $erpActive = (bool) ($erpProduct['ativo'] ?? true);

            $existing = Product::where('erp_produto_id', $erpId)->first()
                ?? Product::whereNull('erp_produto_id')->where('sku', $sku)->first();

            // Produto inativo no ERP nunca entra na vitrine; se já existia, apenas é desativado.
            if (! $erpActive) {
                if ($existing) {
                    $existing->update(['erp_produto_id' => $erpId, 'is_active' => false, 'stock' => 0]);
                    ProductVariant::where('product_id', $existing->id)->update(['is_active' => false]);
                }
                return;
            }

            $categoryId = $this->resolveCategoryId($erpProduct['categoria'] ?? null, $existing?->category_id);

            $variacoes = collect($erpProduct['variacoes'] ?? [])
                ->filter(fn ($v) => (bool) ($v['ativo'] ?? true))
                ->values();

            $totalStock = (int) floor($variacoes->sum(fn ($v) => max(0, (float) ($v['estoque'] ?? 0))));

            // Preço de entrada = menor preço entre variações ativas com estoque (senão, entre as ativas).
            $pool = $variacoes->filter(fn ($v) => (float) ($v['estoque'] ?? 0) > 0);
            $pool = $pool->isNotEmpty() ? $pool : $variacoes;
            $firstPrice = $pool->isNotEmpty()
                ? (float) $pool->min(fn ($v) => (float) ($v['preco_varejo'] ?? $erpProduct['valor_produto'] ?? 0))
                : (float) ($erpProduct['valor_produto'] ?? 0);

            $payload = [
                'erp_produto_id' => $erpId,
                'category_id' => $categoryId,
                'sku' => $sku,
                'gtin' => $erpProduct['gtin'] ?? null,
                'subcategory' => $erpProduct['subcategoria']['nome'] ?? null,
                'family' => $erpProduct['familia']['nome'] ?? null,
                'price' => $firstPrice,
                'stock' => $totalStock,
                'is_active' => true,
                'erp_updated_at' => $erpProduct['updated_at'] ?? now(),
            ];

            // Especificações técnicas vêm exclusivamente do ERP (lista chave/valor), se o ERP as informar.
            if (array_key_exists('especificacoes', $erpProduct)) {
                $payload['specifications'] = $this->mapSpecifications($erpProduct['especificacoes']);
            } elseif (! $existing || ! $existing->erp_produto_id) {
                // Produto antes "mock": descarta especificações inventadas do design.
                $payload['specifications'] = null;
            }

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

            $this->syncVariants($product, $erpProduct, $firstPrice);

            if (! $product->lock_image) {
                $this->syncImages($product, $erpProduct['imagens'] ?? []);
            }
        });
    }

    private function syncVariants(Product $product, array $erpProduct, float $fallbackPrice): void
    {
        $seenVariantIds = [];

        foreach ($erpProduct['variacoes'] ?? [] as $v) {
            $vId = (int) $v['id'];
            $vSku = (string) ($v['sku'] ?: "{$product->sku}-{$vId}");
            $seenVariantIds[] = $vId;

            $existingVariant = ProductVariant::where('erp_variacao_id', $vId)->first()
                ?? ProductVariant::whereNull('erp_variacao_id')->where('sku', $vSku)->first();

            $variantPayload = [
                'product_id' => $product->id,
                'erp_variacao_id' => $vId,
                'name' => $existingVariant?->name ?: $vSku,
                'sku' => $vSku,
                'gtin' => $v['gtin'] ?? null,
                'price' => (float) ($v['preco_varejo'] ?? $fallbackPrice),
                'wholesale_price' => (float) ($v['preco_atacado'] ?? 0),
                'stock' => (int) floor(max(0, (float) ($v['estoque'] ?? 0))),
                'is_active' => (bool) ($v['ativo'] ?? true),
                'erp_updated_at' => now(),
            ];

            if ($existingVariant) {
                $existingVariant->update($variantPayload);
            } else {
                ProductVariant::create($variantPayload);
            }
        }

        // Variações que deixaram de existir/ativas no ERP não podem ser vendidas.
        ProductVariant::where('product_id', $product->id)
            ->where(fn ($q) => $q->whereNull('erp_variacao_id')->orWhereNotIn('erp_variacao_id', $seenVariantIds ?: [0]))
            ->update(['is_active' => false]);
    }

    private function syncImages(Product $product, array $erpImages): void
    {
        $keepIds = [];

        foreach ($erpImages as $img) {
            $imgId = (int) ($img['id'] ?? 0);
            $url = (string) ($img['url'] ?? '');
            if ($imgId <= 0 || $url === '') {
                continue;
            }

            $keepIds[] = $imgId;

            $record = ProductImage::firstOrNew(['erp_imagem_id' => $imgId]);
            $urlChanged = $record->source_url !== $url;

            $record->fill([
                'product_id' => $product->id,
                'source_url' => $url,
                'is_primary' => (bool) ($img['is_principal'] ?? false),
                'sort_order' => (int) ($img['ordem'] ?? 0),
            ]);
            if (! $record->exists) {
                $record->path = $url; // provisório até o download; a vitrine ignora URLs remotas
            }
            $record->save();

            if ($urlChanged || str_starts_with((string) $record->path, 'http')) {
                DownloadErpProductImageJob::dispatch($record->id);
            }
        }

        // O ERP manda: remove fotos que não existem mais lá e fotos de demonstração (mock).
        ProductImage::where('product_id', $product->id)
            ->where(fn ($q) => $q->whereNull('erp_imagem_id')->orWhereNotIn('erp_imagem_id', $keepIds ?: [0]))
            ->delete();
    }

    /** Converte lista [{chave, valor, ordem}] do ERP em mapa chave => valor (ordem preservada). */
    private function mapSpecifications(mixed $raw): ?array
    {
        if (! is_array($raw)) {
            return null;
        }

        $rows = collect($raw)
            ->filter(fn ($row) => is_array($row) && trim((string) ($row['chave'] ?? '')) !== '' && trim((string) ($row['valor'] ?? '')) !== '')
            ->sortBy(fn ($row) => (int) ($row['ordem'] ?? 0))
            ->mapWithKeys(fn ($row) => [trim((string) $row['chave']) => trim((string) $row['valor'])])
            ->all();

        return $rows ?: null;
    }

    /**
     * Classificação do ERP é a verdade: usa o mapeamento/slug existente e, se não houver,
     * cria a categoria da vitrine a partir da categoria do ERP.
     */
    private function resolveCategoryId(?array $erpCategory, ?int $fallbackCategoryId): ?int
    {
        if (! $erpCategory || empty($erpCategory['id'])) {
            return $fallbackCategoryId;
        }

        $mapping = CategoryErpMapping::where('erp_taxonomia_no_id', (int) $erpCategory['id'])->first();
        if ($mapping) {
            return $mapping->category_id;
        }

        return $this->createCategoryFromErp($erpCategory)?->id ?? $fallbackCategoryId;
    }

    public function createCategoryFromErp(array $erpCategory): ?Category
    {
        $name = trim((string) ($erpCategory['nome'] ?? ''));
        if ($name === '') {
            return null;
        }

        $slug = (string) ($erpCategory['slug'] ?? '') ?: Str::slug($name);
        $category = Category::where('slug', $slug)->first();

        if (! $category) {
            $category = Category::create([
                'slug' => $slug,
                'name' => Str::title(mb_strtolower($name)),
                'short_name' => Str::title(mb_strtolower($name)),
                'featured' => false,
                'sort_order' => (int) (Category::max('sort_order') ?? 0) + 1,
                'is_active' => true,
            ]);
        }

        CategoryErpMapping::updateOrCreate(
            ['erp_taxonomia_no_id' => (int) $erpCategory['id']],
            ['category_id' => $category->id, 'erp_nome' => $name, 'erp_nivel' => $erpCategory['nivel'] ?? null]
        );

        return $category;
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
