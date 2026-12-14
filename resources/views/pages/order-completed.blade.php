<x-layouts.app title="Pedido Concluído — KN Cosméticos">
    <div class="kn-container py-12">
        <div class="max-w-2xl mx-auto bg-white rounded-xl border border-[#E6DED6] p-8 sm:p-12 kn-card-shadow text-center">
            @php
                $isPaid = ($order['status'] ?? '') === 'pago';
                $paymentUrl = $order['payment_url'] ?? null;
                $providerLabel = $order['payment_provider_label'] ?? 'InfinitePay';
            @endphp

            <!-- Icon -->
            <div class="w-20 h-20 {{ $isPaid ? 'bg-[#EAF2ED] text-[#2F6B4F]' : 'bg-[#FFF8EB] text-[#B0894D]' }} rounded-full flex items-center justify-center mx-auto mb-6 shadow-sm">
                <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    @if ($isPaid)
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    @else
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    @endif
                </svg>
            </div>

            <span class="text-xs font-bold uppercase tracking-wider text-[#B0894D]">
                {{ $isPaid ? 'Pagamento Confirmado!' : 'Pedido Reservado — Falta só o Pagamento' }}
            </span>
            <h1 class="font-display text-3xl sm:text-4xl font-semibold text-[#1C1412] mt-2 mb-3">
                {{ $isPaid ? 'Pedido Confirmado com Sucesso' : 'Conclua o Pagamento do Pedido' }}
            </h1>
            <p class="text-xs sm:text-sm text-[#6B5F5A] max-w-md mx-auto leading-relaxed mb-6">
                Enviamos os detalhes para <strong class="text-[#1C1412]">{{ $order['customer']['email'] }}</strong>.
                @if (! $isPaid)
                    Valor dos produtos: <strong class="text-[#1C1412]">R$ {{ number_format((float) $order['total'], 2, ',', '.') }}</strong> (entrega combinada à parte).
                @endif
            </p>

            <!-- Order Info Pill -->
            <div class="inline-flex items-center gap-4 bg-[#F7F3EE] border border-[#E6DED6] px-5 py-2.5 rounded-lg text-sm mb-6">
                <span class="text-[#6B5F5A]">Número do Pedido:</span>
                <span class="font-mono font-bold text-[#7A1F3D] text-base">{{ $order['code'] }}</span>
            </div>

            @if (! $isPaid && $paymentUrl)
                <div class="mb-8 space-y-3">
                    <a href="{{ $paymentUrl }}" target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-8 py-4 bg-[#2F6B4F] hover:bg-[#24533D] text-white font-bold text-sm rounded-lg shadow-md transition-colors">
                        <span>Pagar Agora com {{ $providerLabel }}</span>
                        <span>&rarr;</span>
                    </a>
                    <div>
                        <a href="{{ route('order.completed', ['code' => $order['code']]) }}"
                           class="inline-block text-xs font-semibold text-[#7A1F3D] hover:underline">
                            Já paguei — Atualizar status do pedido
                        </a>
                    </div>
                </div>
            @elseif (! $isPaid)
                <div class="mb-8 p-4 rounded-lg bg-[#FFF8EB] border border-[#F2D9A6] text-xs text-[#7D5A1C]">
                    Seu pedido foi registrado! Nossa equipe enviará o link de pagamento pelo WhatsApp em instantes.
                </div>
            @endif

            <!-- Steps Summary -->
            <div class="border-t border-b border-[#E6DED6] py-6 text-left space-y-3 mb-8">
                <h4 class="text-xs font-bold uppercase tracking-wider text-[#B0894D]">Próximos Passos:</h4>
                <div class="flex items-start gap-3 text-xs text-[#6B5F5A]">
                    <span class="w-5 h-5 rounded-full bg-[#F7F3EE] text-[#7A1F3D] flex items-center justify-center font-bold flex-shrink-0">1</span>
                    <span>{{ $isPaid ? 'Pagamento confirmado!' : "Clique em \"Pagar Agora com {$providerLabel}\" para pagar via PIX ou Cartão." }}</span>
                </div>
                <div class="flex items-start gap-3 text-xs text-[#6B5F5A]">
                    <span class="w-5 h-5 rounded-full bg-[#F7F3EE] text-[#7A1F3D] flex items-center justify-center font-bold flex-shrink-0">2</span>
                    <span>Assim que o pagamento for aprovado, nossa equipe separa seu pedido e combina a entrega (Motoboy / Uber Moto / Retirada) pelo WhatsApp.</span>
                </div>
            </div>

            <!-- Actions -->
            <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
                <a href="{{ route('order.tracking', ['code' => $order['code']]) }}"
                   class="w-full sm:w-auto px-8 py-3 bg-[#7A1F3D] hover:bg-[#5E1730] text-white font-semibold text-sm rounded-lg shadow transition-colors">
                    Acompanhar Status do Pedido
                </a>
                <a href="{{ route('catalog.index') }}"
                   class="w-full sm:w-auto px-6 py-3 bg-transparent hover:bg-[#F7F3EE] text-[#1C1412] border border-[#E6DED6] font-semibold text-sm rounded-lg transition-colors">
                    Voltar ao Catálogo
                </a>
            </div>
        </div>
    </div>

    @if (! $isPaid && ! empty($order['code']))
        <script>
            (function () {
                var statusUrl = @json(route('order.status', ['code' => $order['code']]));
                var checking = false;

                function checkPaymentStatus() {
                    if (checking) return;
                    checking = true;

                    fetch(statusUrl, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        cache: 'no-store'
                    })
                    .then(function (r) { return r.ok ? r.json() : null; })
                    .then(function (data) {
                        if (data && data.paid) {
                            window.location.reload();
                        }
                    })
                    .catch(function () {})
                    .finally(function () { checking = false; });
                }

                setInterval(checkPaymentStatus, 4000);
                window.addEventListener('focus', checkPaymentStatus);
                document.addEventListener('visibilitychange', function () {
                    if (document.visibilityState === 'visible') {
                        checkPaymentStatus();
                    }
                });
            })();
        </script>
    @endif
</x-layouts.app>
