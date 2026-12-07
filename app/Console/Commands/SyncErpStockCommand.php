<?php

namespace App\Console\Commands;

use App\Models\ErpSyncLog;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Erp\ErpClient;
use Illuminate\Console\Command;
use Throwable;

class SyncErpStockCommand extends Command
{
    protected $signature = 'erp:sync-stock {--source=manual : Origem da execução (manual ou cron)}';

    protected $description = 'Atualiza estoque e preços das variações sincronizadas com o KN ERP.';

    public function handle(ErpClient $erpClient): int
    {
        $startedAt = now();
        $processed = 0;

        try {
            $skus = ProductVariant::query()
                ->whereNotNull('erp_variacao_id')
                ->pluck('sku')
                ->filter()
                ->values()
                ->all();

            if (empty($skus)) {
                ErpSyncLog::create([
                    'entity' => 'stock',
                    'direction' => 'erp_to_ecom',
                    'status' => 'success',
                    'records_processed' => 0,
                    'records_failed' => 0,
                    'message' => 'Nenhuma variação vinculada ao ERP ainda. Sincronize os Produtos primeiro.',
                    'context' => ['source' => (string) $this->option('source')],
                    'started_at' => $startedAt,
                    'finished_at' => now(),
                ]);

                $this->info('Nenhuma variação vinculada ao ERP para atualizar.');
                return self::SUCCESS;
            }

            $touchedProductIds = [];

            foreach (array_chunk($skus, 50) as $chunk) {
                $rows = $erpClient->getStock($chunk);

                foreach ($rows as $row) {
                    $variant = ProductVariant::where('sku', $row['sku'])->first();
                    if (! $variant) {
                        continue;
                    }

                    $variant->update([
                        'stock' => max(0, (int) ($row['estoque'] ?? 0)),
                        'price' => (float) ($row['preco_varejo'] ?? $variant->price ?? 0),
                        'wholesale_price' => (float) ($row['preco_atacado'] ?? $variant->wholesale_price ?? 0),
                        'is_active' => (bool) ($row['ativo'] ?? true),
                        'erp_updated_at' => $row['updated_at'] ?? now(),
                    ]);

                    $touchedProductIds[$variant->product_id] = true;
                    $processed++;
                }
            }

            foreach (array_keys($touchedProductIds) as $productId) {
                $sum = (int) ProductVariant::where('product_id', $productId)
                    ->where('is_active', true)
                    ->sum('stock');

                Product::where('id', $productId)->update(['stock' => $sum]);
            }

            ErpSyncLog::create([
                'entity' => 'stock',
                'direction' => 'erp_to_ecom',
                'status' => 'success',
                'records_processed' => $processed,
                'records_failed' => 0,
                'message' => "Estoque atualizado para {$processed} variações.",
                'context' => ['source' => (string) $this->option('source')],
                'started_at' => $startedAt,
                'finished_at' => now(),
            ]);

            $this->info("Estoque atualizado ({$processed} variações).");
            return self::SUCCESS;
        } catch (Throwable $e) {
            ErpSyncLog::create([
                'entity' => 'stock',
                'direction' => 'erp_to_ecom',
                'status' => 'failed',
                'records_processed' => $processed,
                'records_failed' => 1,
                'message' => $e->getMessage(),
                'context' => ['source' => (string) $this->option('source')],
                'started_at' => $startedAt,
                'finished_at' => now(),
            ]);

            $this->error('Erro ao sincronizar estoque: ' . $e->getMessage());
            return self::FAILURE;
        }
    }
}
