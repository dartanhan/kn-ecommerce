<x-layouts.app title="Meus Pedidos — KN Cosméticos">
    <div class="kn-container py-8">
        <x-store.breadcrumb :items="['Minha Conta' => route('account.profile'), 'Meus Pedidos' => '']" />

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 py-6 border-b border-[#E6DED6]">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-[#B0894D]">Histórico</span>
                <h1 class="font-display text-3xl font-semibold text-[#1C1412] mt-1">
                    Meus Pedidos
                </h1>
            </div>
            <a href="{{ route('account.profile') }}" class="px-4 py-2 bg-[#F7F3EE] hover:bg-[#EFE8E1] border border-[#E6DED6] rounded-lg text-xs font-semibold text-[#1C1412] transition-colors">
                &larr; Meus Dados & Endereço
            </a>
        </div>

        <div class="mt-8 space-y-4">
            @forelse ($orders as $order)
                <div class="bg-white rounded-xl border border-[#E6DED6] p-6 kn-card-shadow flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        @php
                            $statusKey = strtolower((string) $order->status);
                            $statusLabel = match ($statusKey) {
                                'pago' => 'Pago',
                                'aguardando_pagamento' => 'Aguardando Pagamento',
                                'cancelada', 'cancelado' => 'Cancelado',
                                default => ucfirst(str_replace('_', ' ', $statusKey)),
                            };
                            $statusBadge = match ($statusKey) {
                                'pago' => 'bg-[#EAF2ED] text-[#2F6B4F]',
                                'aguardando_pagamento' => 'bg-[#FFF8EB] text-[#9A6B16]',
                                'cancelada', 'cancelado' => 'bg-[#FDF2F2] text-[#A33B3B]',
                                default => 'bg-[#F7F3EE] text-[#6B5F5A]',
                            };
                        @endphp
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <span class="font-mono font-bold text-[#7A1F3D]">{{ $order->code }}</span>
                            <span class="text-xs px-2.5 py-0.5 rounded-full font-semibold {{ $statusBadge }}">
                                {{ $statusLabel }}
                            </span>
                            @if ($order->dispatched_at)
                                <span class="text-xs px-2.5 py-0.5 rounded-full bg-[#EAF2ED] text-[#2F6B4F] font-semibold">
                                    Pronto / Despachado
                                </span>
                            @endif
                        </div>
                        <div class="text-xs text-[#6B5F5A] mt-1">
                            {{ $order->created_at?->format('d/m/Y H:i') }} • {{ $order->items->count() }} {{ $order->items->count() === 1 ? 'item' : 'itens' }}
                        </div>
                    </div>
                    <div class="flex items-center gap-4">
                        <div class="text-right">
                            <div class="text-xs text-[#6B5F5A]">Total</div>
                            <div class="font-bold text-[#1C1412]">R$ {{ number_format($order->total, 2, ',', '.') }}</div>
                        </div>
                        <a href="{{ route('order.tracking', ['code' => $order->code]) }}" class="px-4 py-2 bg-[#7A1F3D] hover:bg-[#5E1730] text-white text-xs font-semibold rounded-lg transition-colors">
                            Acompanhar
                        </a>
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-xl border border-[#E6DED6] p-12 text-center">
                    <p class="text-sm text-[#6B5F5A] mb-4">Você ainda não realizou nenhum pedido.</p>
                    <a href="{{ route('catalog.index') }}" class="inline-block px-6 py-2.5 bg-[#7A1F3D] text-white text-xs font-semibold rounded-lg">
                        Explorar Catálogo
                    </a>
                </div>
            @endforelse
        </div>

        @if ($orders->hasPages())
            <div class="mt-6">
                {{ $orders->onEachSide(1)->links() }}
            </div>
        @endif
    </div>
</x-layouts.app>
