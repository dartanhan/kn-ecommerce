<?php

namespace App\Services;

use App\Jobs\SyncOrderToErpJob;
use App\Mail\OrderCreatedMail;
use App\Models\ErpSyncLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Erp\ErpClient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class OrderCheckoutService
{
    private const SHIPPING_FLAT_RATE = 18.50;

    public function __construct(
        private readonly ErpClient $erpClient,
        private readonly ShippingService $shippingService
    ) {
    }

    public function placeOrder(array $customerData, array $cart): Order
    {
        if (empty($cart['items'])) {
            throw new RuntimeException('Sua sacola está vazia.');
        }

        $resolvedItems = $this->resolveAndValidateItems($cart['items']);
        $this->validateRealtimeErpStock($resolvedItems);
        $deliveryType = (string) ($customerData['delivery_type'] ?? 'ENTREGA_ECOMMERCE');
        $shippingOption = $this->shippingService->resolveOption((string) ($customerData['cep'] ?? ''), $deliveryType);

        $order = DB::transaction(function () use ($customerData, $resolvedItems, $shippingOption) {
            $subtotal = 0.0;
            foreach ($resolvedItems as $item) {
                $subtotal += $item['subtotal'];
            }
            $subtotal = round($subtotal, 2);
            $shippingCost = round((float) $shippingOption['price'], 2);
            // Entrega é informativa/acertada à parte e não entra no total cobrado pelo gateway
            $total = $subtotal;
            $provider = strtolower((string) ($customerData['payment_provider'] ?? 'infinitepay'));
            if (! in_array($provider, ['infinitepay', 'mercadopago'], true)) {
                $provider = 'infinitepay';
            }

            $code = 'KN-' . strtoupper(Str::random(5));
            $codigoOrigem = 'ECOM-' . now()->format('Y') . '-' . strtoupper(Str::random(6));

            $order = Order::create([
                'user_id' => auth()->id(),
                'code' => $code,
                'codigo_origem' => $codigoOrigem,
                'status' => 'aguardando_pagamento',
                'erp_sync_status' => 'pending',
                'customer_name' => $customerData['customer_name'],
                'customer_email' => $customerData['customer_email'],
                'customer_phone' => $customerData['customer_phone'] ?? null,
                'customer_document' => $customerData['customer_document'] ?? null,
                'shipping_address' => [
                    'cep' => $customerData['cep'],
                    'rua' => $customerData['rua'],
                    'numero' => $customerData['numero'],
                    'observacoes' => $customerData['observacoes'] ?? ($customerData['complemento'] ?? ''),
                    'bairro' => $customerData['bairro'],
                    'cidade' => $customerData['cidade'],
                    'uf' => $customerData['uf'],
                ],
                'delivery_type' => $shippingOption['code'],
                'payment_method' => strtoupper($customerData['payment_method'] === 'card' ? 'CARTAO_CREDITO' : 'PIX'),
                'payment_provider' => $provider,
                'subtotal' => $subtotal,
                'discount' => 0,
                'shipping_cost' => $shippingCost,
                'total' => $total,
                'paid_at' => null,
            ]);

            foreach ($resolvedItems as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item['product']->id,
                    'product_variant_id' => $item['variant']?->id,
                    'sku' => $item['sku'],
                    'product_name' => $item['product']->name,
                    'variant_name' => $item['variant']?->name,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'subtotal' => $item['subtotal'],
                ]);
            }

            return $order->load('items');
        });

        $this->syncOrderToErp($order, $resolvedItems);
        $order->refresh()->load('items');

        try {
            Mail::to($order->customer_email)->send(new OrderCreatedMail($order));
        } catch (Throwable $eMail) {
            Log::warning("Falha ao enviar e-mail de resumo do pedido {$order->code}: " . $eMail->getMessage());
        }

        return $order;
    }

    private function resolveAndValidateItems(array $cartItems): array
    {
        $resolved = [];

        foreach ($cartItems as $cartItem) {
            $product = Product::where('is_active', true)->find($cartItem['product_id']);
            if (! $product) {
                throw new RuntimeException("Produto {$cartItem['name']} não está mais disponível.");
            }

            $variant = ! empty($cartItem['product_variant_id'])
                ? ProductVariant::where('product_id', $product->id)->find($cartItem['product_variant_id'])
                : null;

            $qty = max(1, (int) $cartItem['quantity']);
            $availableStock = $variant ? (int) $variant->stock : (int) $product->stock;
            if ($availableStock < $qty) {
                throw new RuntimeException("Estoque insuficiente para {$product->name} ({$cartItem['sku']}).");
            }

            $unitPrice = (float) ($variant?->price ?? $product->price);

            $resolved[] = [
                'product' => $product,
                'variant' => $variant,
                'sku' => $variant?->sku ?: $product->sku,
                'quantity' => $qty,
                'unit_price' => $unitPrice,
                'subtotal' => round($unitPrice * $qty, 2),
                'has_erp_link' => (bool) ($variant?->erp_variacao_id || $product->erp_produto_id),
            ];
        }

        return $resolved;
    }

    private function validateRealtimeErpStock(array $resolvedItems): void
    {
        $erpSkus = collect($resolvedItems)
            ->filter(fn ($i) => $i['has_erp_link'])
            ->pluck('sku')
            ->all();

        if (empty($erpSkus)) {
            return;
        }

        try {
            $erpStockRows = collect($this->erpClient->getStock($erpSkus))->keyBy('sku');
        } catch (Throwable) {
            return;
        }

        foreach ($resolvedItems as $item) {
            if (! $item['has_erp_link']) {
                continue;
            }

            $row = $erpStockRows->get($item['sku']);
            if ($row && (float) ($row['estoque'] ?? 0) < $item['quantity']) {
                throw new RuntimeException("Estoque atualizado no ERP insuficiente para {$item['product']->name} (disponível: {$row['estoque']}).");
            }
        }
    }

    private function syncOrderToErp(Order $order, array $resolvedItems): void
    {
        $erpItems = collect($resolvedItems)->filter(fn ($i) => $i['has_erp_link']);
        if ($erpItems->isEmpty()) {
            return;
        }

        $addr = $order->shipping_address ?? [];
        $payload = [
            'codigo_origem' => $order->codigo_origem,
            'tipo_entrega' => $order->delivery_type,
            'valor_entrega' => (float) $order->shipping_cost,
            'pagamento_metodo' => $order->payment_method,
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
            'itens' => $erpItems->map(fn ($item) => [
                'sku' => $item['sku'],
                'quantidade' => $item['quantity'],
                'preco_unitario' => $item['unit_price'],
                'tipo_preco' => 'varejo',
            ])->values()->all(),
        ];

        try {
            $response = $this->erpClient->createSale($payload);

            if ($response->successful()) {
                $data = $response->json('data', []);
                $erpStatus = strtolower((string) ($data['status'] ?? ''));
                $isPaid = in_array($erpStatus, ['pago', 'finalizada', 'concluida'], true);
                $order->update([
                    'erp_venda_id' => $data['venda_id'] ?? null,
                    'erp_codigo' => $data['codigo'] ?? null,
                    'erp_sync_status' => 'synced',
                    'payment_url' => $data['pagamento_url'] ?? $order->payment_url,
                    'status' => $isPaid ? 'pago' : $order->status,
                    'paid_at' => $isPaid ? ($order->paid_at ?? now()) : $order->paid_at,
                ]);

                $this->decrementLocalStock($resolvedItems);

                ErpSyncLog::create([
                    'entity' => 'order',
                    'direction' => 'ecom_to_erp',
                    'status' => 'success',
                    'records_processed' => 1,
                    'records_failed' => 0,
                    'message' => "Pedido {$order->codigo_origem} registrado no ERP ({$order->erp_codigo}).",
                    'started_at' => now(),
                    'finished_at' => now(),
                ]);

                return;
            }

            if ($response->status() === 409) {
                $order->update(['erp_sync_status' => 'conflict']);
                throw new RuntimeException('Estoque insuficiente no ERP ao finalizar o pedido.');
            }
        } catch (RuntimeException $e) {
            throw $e;
        } catch (Throwable) {
            // Falha temporária: enfileira reenvio idempotente sem perder o pedido
        }

        SyncOrderToErpJob::dispatch($order->id);
    }

    private function decrementLocalStock(array $resolvedItems): void
    {
        foreach ($resolvedItems as $item) {
            if ($item['variant']) {
                $item['variant']->decrement('stock', min($item['quantity'], $item['variant']->stock));
                $sum = (int) ProductVariant::where('product_id', $item['product']->id)
                    ->where('is_active', true)
                    ->sum('stock');
                $item['product']->update(['stock' => $sum]);
            } else {
                $item['product']->decrement('stock', min($item['quantity'], $item['product']->stock));
            }
        }
    }
}
