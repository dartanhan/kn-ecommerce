<?php

namespace App\Jobs;

use App\Models\ErpSyncLog;
use App\Models\Order;
use App\Services\Erp\ErpClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class SyncOrderToErpJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public array $backoff = [30, 120, 300, 900];

    public function __construct(public readonly int $orderId)
    {
    }

    public function handle(ErpClient $erpClient): void
    {
        $order = Order::with('items')->find($this->orderId);
        if (! $order || $order->erp_sync_status === 'synced') {
            return;
        }

        $addr = $order->shipping_address ?? [];
        $payload = [
            'codigo_origem' => $order->codigo_origem,
            'tipo_entrega' => $order->delivery_type,
            'valor_entrega' => (float) $order->shipping_cost,
            'pagamento_metodo' => strtoupper($order->payment_method),
            'operadora_financeira' => $order->payment_provider ?: 'infinitepay',
            'gerar_link_pagamento' => true,
            'desconto' => (float) $order->discount,
            'cliente' => [
                'nome' => $order->customer_name,
                'cpf_cnpj' => $order->customer_document,
                'email' => $order->customer_email,
                'telefone' => $order->customer_phone,
                'cep' => $addr['cep'] ?? null,
                'endereco' => $addr['rua'] ?? null,
                'numero' => $addr['numero'] ?? null,
                'bairro' => $addr['bairro'] ?? null,
                'cidade' => $addr['cidade'] ?? null,
                'estado' => $addr['uf'] ?? null,
                'observacoes' => $addr['observacoes'] ?? ($addr['complemento'] ?? null),
            ],
            'itens' => $order->items->map(fn ($item) => [
                'sku' => $item->sku,
                'quantidade' => $item->quantity,
                'preco_unitario' => (float) $item->unit_price,
                'tipo_preco' => 'varejo',
            ])->values()->all(),
        ];

        $response = $erpClient->createSale($payload);

        if ($response->successful()) {
            $data = $response->json('data', []);
            $order->update([
                'erp_venda_id' => $data['venda_id'] ?? null,
                'erp_codigo' => $data['codigo'] ?? null,
                'erp_sync_status' => 'synced',
                'payment_url' => $data['pagamento_url'] ?? $order->payment_url,
            ]);

            ErpSyncLog::create([
                'entity' => 'order',
                'direction' => 'ecom_to_erp',
                'status' => 'success',
                'records_processed' => 1,
                'records_failed' => 0,
                'message' => "Pedido {$order->codigo_origem} sincronizado em fila com o ERP.",
                'started_at' => now(),
                'finished_at' => now(),
            ]);

            return;
        }

        if ($response->status() === 409) {
            $order->update(['erp_sync_status' => 'conflict']);
            return;
        }

        $response->throw();
    }

    public function failed(Throwable $e): void
    {
        ErpSyncLog::create([
            'entity' => 'order',
            'direction' => 'ecom_to_erp',
            'status' => 'failed',
            'records_processed' => 0,
            'records_failed' => 1,
            'message' => "Falha ao sincronizar pedido #{$this->orderId}: {$e->getMessage()}",
            'started_at' => now(),
            'finished_at' => now(),
        ]);
    }
}
