<?php

namespace Tests\Feature;

use App\Models\ErpSyncLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminSyncLogsAndScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_sync_logs_panel(): void
    {
        $customer = User::factory()->create(['is_admin' => false]);

        $this->actingAs($customer)
            ->get('/admin/sincronizacoes')
            ->assertForbidden();
    }

    public function test_admin_can_view_sync_logs_and_trigger_manual_sync(): void
    {
        config([
            'services.erp.url' => 'http://erp.test',
            'services.erp.token' => 'test-token',
        ]);

        Http::fake([
            'http://erp.test/api/v1/ecommerce/categorias' => Http::response([
                'data' => [
                    ['id' => 1, 'pai_id' => null, 'nivel' => 'categoria', 'nome' => 'Esmaltes', 'slug' => 'esmalte-gel', 'ordem' => 1],
                ],
            ]),
        ]);

        $admin = User::factory()->create(['is_admin' => true]);

        ErpSyncLog::create([
            'entity' => 'stock',
            'direction' => 'erp_to_ecom',
            'status' => 'failed',
            'records_processed' => 0,
            'records_failed' => 1,
            'message' => 'Erro simulado de conexão',
            'started_at' => now(),
            'finished_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get('/admin/sincronizacoes')
            ->assertOk()
            ->assertSee('Erro simulado de conexão');

        $this->actingAs($admin)
            ->post('/admin/sincronizacoes/executar', ['target' => 'categories'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('erp_sync_logs', [
            'entity' => 'categories',
            'status' => 'success',
        ]);
    }

    public function test_sync_logs_keep_cyclic_retention_limits(): void
    {
        for ($i = 1; $i <= 35; $i++) {
            ErpSyncLog::create([
                'entity' => 'stock',
                'direction' => 'erp_to_ecom',
                'status' => 'success',
                'records_processed' => $i,
                'records_failed' => 0,
                'message' => "Sucesso #{$i}",
                'started_at' => now(),
                'finished_at' => now(),
            ]);
        }

        for ($i = 1; $i <= 55; $i++) {
            ErpSyncLog::create([
                'entity' => 'stock',
                'direction' => 'erp_to_ecom',
                'status' => $i % 2 === 0 ? 'failed' : 'partial',
                'records_processed' => 0,
                'records_failed' => $i,
                'message' => "Falha #{$i}",
                'started_at' => now(),
                'finished_at' => now(),
            ]);
        }

        $this->assertSame(ErpSyncLog::MAX_SUCCESS_LOGS, ErpSyncLog::where('status', 'success')->count());
        $this->assertSame(ErpSyncLog::MAX_ISSUE_LOGS, ErpSyncLog::where('status', '!=', 'success')->count());
        $this->assertDatabaseMissing('erp_sync_logs', ['message' => 'Sucesso #1']);
        $this->assertDatabaseHas('erp_sync_logs', ['message' => 'Sucesso #35']);
        $this->assertDatabaseMissing('erp_sync_logs', ['message' => 'Falha #1']);
        $this->assertDatabaseHas('erp_sync_logs', ['message' => 'Falha #55']);
    }
}
