<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\CategoryErpMapping;
use App\Models\ErpSyncLog;
use App\Services\Erp\ErpClient;
use Illuminate\Console\Command;
use Throwable;

class SyncErpCategoriesCommand extends Command
{
    protected $signature = 'erp:sync-categories {--source=manual : Origem da execução (manual ou cron)}';

    protected $description = 'Sincroniza categorias do KN ERP e atualiza os mapeamentos de vitrine.';

    public function handle(ErpClient $erpClient): int
    {
        $startedAt = now();
        $processed = 0;

        try {
            $erpCategories = $erpClient->getCategories();
            $slugToId = Category::pluck('id', 'slug')->all();

            foreach ($erpCategories as $node) {
                $erpId = (int) ($node['id'] ?? 0);
                if ($erpId <= 0) {
                    continue;
                }

                $mapping = CategoryErpMapping::where('erp_taxonomia_no_id', $erpId)->first();
                $slug = (string) ($node['slug'] ?? '');
                $categoryId = $mapping?->category_id ?? ($slug !== '' ? ($slugToId[$slug] ?? null) : null);

                if ($categoryId) {
                    CategoryErpMapping::updateOrCreate(
                        ['erp_taxonomia_no_id' => $erpId],
                        [
                            'category_id' => $categoryId,
                            'erp_nome' => $node['nome'] ?? null,
                            'erp_nivel' => $node['nivel'] ?? null,
                        ]
                    );
                }

                $processed++;
            }

            ErpSyncLog::create([
                'entity' => 'categories',
                'direction' => 'erp_to_ecom',
                'status' => 'success',
                'records_processed' => $processed,
                'records_failed' => 0,
                'message' => "Sincronizadas {$processed} categorias do ERP.",
                'context' => ['source' => (string) $this->option('source')],
                'started_at' => $startedAt,
                'finished_at' => now(),
            ]);

            $this->info("Sincronização de categorias concluída ({$processed} registros processados).");
            return self::SUCCESS;
        } catch (Throwable $e) {
            ErpSyncLog::create([
                'entity' => 'categories',
                'direction' => 'erp_to_ecom',
                'status' => 'failed',
                'records_processed' => $processed,
                'records_failed' => 1,
                'message' => $e->getMessage(),
                'context' => ['source' => (string) $this->option('source')],
                'started_at' => $startedAt,
                'finished_at' => now(),
            ]);

            $this->error('Erro ao sincronizar categorias: ' . $e->getMessage());
            return self::FAILURE;
        }
    }
}
