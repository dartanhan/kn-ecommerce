<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\CatalogService;
use App\Services\Erp\ErpClient;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class OrderController extends Controller
{
    public function completed(Request $request)
    {
        $order = $this->resolveOrder($request);
        return view('pages.order-completed', compact('order'));
    }

    public function tracking(Request $request)
    {
        $order = $this->resolveOrder($request);
        return view('pages.order-tracking', compact('order'));
    }

    public function status(string $code): JsonResponse
    {
        $model = Order::where('code', $code)->firstOrFail();
        $this->syncStatusFromErp($model);

        return response()->json([
            'code' => $model->code,
            'status' => $model->status,
            'paid' => $model->status === 'pago',
            'payment_url' => $model->payment_url,
        ]);
    }

    private function resolveOrder(Request $request): array
    {
        $code = (string) ($request->query('code') ?: session('last_order_code', ''));

        $model = $code !== ''
            ? Order::with('items.product.images')->where('code', $code)->first()
            : Order::with('items.product.images')->latest('id')->first();

        if (! $model) {
            return CatalogService::getMockOrder();
        }

        $this->syncStatusFromErp($model);

        $addr = $model->shipping_address ?? [];

        return [
            'code' => $model->code,
            'codigo_origem' => $model->codigo_origem,
            'erp_codigo' => $model->erp_codigo,
            'erp_sync_status' => $model->erp_sync_status,
            'created_at' => $model->created_at?->format('d/m/Y \à\s H:i') ?? '',
            'customer' => [
                'name' => $model->customer_name,
                'email' => $model->customer_email,
                'phone' => $model->customer_phone ?? '',
                'address' => trim(($addr['rua'] ?? '') . ', ' . ($addr['numero'] ?? '') . (! empty($addr['observacoes'] ?? $addr['complemento'] ?? '') ? ' - ' . ($addr['observacoes'] ?? $addr['complemento']) : '')),
                'neighborhood' => $addr['bairro'] ?? '',
                'city' => $addr['cidade'] ?? '',
                'state' => $addr['uf'] ?? '',
                'zip' => $addr['cep'] ?? '',
            ],
            'items' => $model->items->map(fn ($item) => [
                'name' => $item->product_name,
                'variant' => $item->variant_name ?? 'Padrão',
                'price' => (float) $item->unit_price,
                'quantity' => (int) $item->quantity,
                'subtotal' => (float) $item->subtotal,
                'image' => $item->product?->images->first()?->path ?? '/images/products/builder-gel.jpg',
            ])->values()->all(),
            'subtotal' => (float) $model->subtotal,
            'shipping' => (float) $model->shipping_cost,
            'total' => (float) $model->total,
            'payment_method' => $model->payment_method === 'PIX' ? 'PIX (Confirmação Imediata)' : 'Cartão de Crédito',
            'payment_provider' => $model->payment_provider ?? 'infinitepay',
            'payment_provider_label' => ($model->payment_provider ?? 'infinitepay') === 'mercadopago' ? 'MercadoPago' : 'InfinitePay',
            'payment_url' => $model->payment_url,
            'delivery_type' => $model->delivery_type,
            'status' => $model->status,
            'steps' => [
                ['label' => 'Pedido Recebido', 'completed' => true, 'date' => $model->created_at?->format('d/m H:i') ?? ''],
                ['label' => 'Pagamento Confirmado', 'completed' => $model->status === 'pago', 'date' => $model->paid_at?->format('d/m H:i') ?? ''],
                ['label' => 'Integrado ao ERP', 'completed' => $model->erp_sync_status === 'synced', 'date' => $model->erp_codigo ? "ERP {$model->erp_codigo}" : 'Em fila'],
                [
                    'label' => in_array($model->delivery_type, ['RETIRADA', 'MOTO UBER'], true) ? 'Pronto para Retirada' : 'Pronto para Envio',
                    'completed' => $model->dispatched_at !== null,
                    'date' => $model->dispatched_at ? $model->dispatched_at->format('d/m H:i') : 'Em separação',
                ],
            ],
        ];
    }

    private function syncStatusFromErp(Order $model): void
    {
        $needsSync = $model->status === 'aguardando_pagamento' || $model->dispatched_at === null;
        if (! $needsSync || $model->erp_sync_status !== 'synced' || empty($model->codigo_origem)) {
            return;
        }

        try {
            $resp = app(ErpClient::class)->getSale($model->codigo_origem);
            if ($resp->successful()) {
                $erpData = $resp->json('data', []);
                $isPaid = (bool) ($erpData['paid'] ?? false);
                $updates = [];
                if ($isPaid && $model->status !== 'pago') {
                    $updates['status'] = 'pago';
                    $updates['paid_at'] = $model->paid_at ?? now();
                }
                if (! empty($erpData['pagamento_url']) && $model->payment_url !== $erpData['pagamento_url']) {
                    $updates['payment_url'] = $erpData['pagamento_url'];
                }
                if (! empty($erpData['despachado_em']) && $model->dispatched_at === null) {
                    $updates['dispatched_at'] = Carbon::parse($erpData['despachado_em']);
                }
                if (! empty($updates)) {
                    $model->update($updates);
                    $model->refresh();
                }
            }
        } catch (Throwable) {
            // Mantém estado local caso o ERP oscile na consulta.
        }
    }
}
