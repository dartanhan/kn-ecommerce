<x-layouts.app title="Sincronizações ERP — KN Cosméticos">
    <div class="kn-container py-8">
        <x-store.breadcrumb :items="['Administração' => '', 'Sincronizações ERP' => '']" />

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 py-6 border-b border-[#E6DED6]">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-[#B0894D]">Monitoramento da Integração</span>
                <h1 class="font-display text-3xl font-semibold text-[#1C1412] mt-1">
                    Sincronizações ERP &amp; Sistema
                </h1>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.customers.index') }}" class="px-4 py-2 bg-[#F7F3EE] hover:bg-[#EFE8E1] border border-[#E6DED6] rounded-lg text-xs font-semibold text-[#1C1412] transition-colors">
                    Clientes Cadastrados
                </a>
                <a href="{{ route('home') }}" class="px-4 py-2 border border-[#E6DED6] hover:bg-[#F7F3EE] rounded-lg text-xs font-semibold text-[#6B5F5A] transition-colors">
                    &larr; Loja
                </a>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mt-6">
            <div class="bg-white rounded-xl border border-[#E6DED6] p-4 kn-card-shadow">
                <div class="text-[11px] font-bold uppercase tracking-wider text-[#6B5F5A]">Execuções</div>
                <div class="font-display text-2xl font-bold text-[#1C1412] mt-1">{{ $stats['total'] }}</div>
            </div>
            <div class="bg-white rounded-xl border border-[#E6DED6] p-4 kn-card-shadow">
                <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Sucessos</div>
                <div class="font-display text-2xl font-bold text-emerald-700 mt-1">{{ $stats['success'] }}</div>
            </div>
            <div class="bg-white rounded-xl border border-[#E6DED6] p-4 kn-card-shadow">
                <div class="text-[11px] font-bold uppercase tracking-wider text-red-600">Falhas</div>
                <div class="font-display text-2xl font-bold text-red-600 mt-1">{{ $stats['failed'] }}</div>
            </div>
            <div class="bg-white rounded-xl border border-[#E6DED6] p-4 kn-card-shadow">
                <div class="text-[11px] font-bold uppercase tracking-wider text-[#B0894D]">Última Execução</div>
                <div class="text-sm font-bold text-[#1C1412] mt-2">
                    {{ $stats['last_sync']?->created_at?->diffForHumans() ?? 'Nenhuma ainda' }}
                </div>
            </div>
        </div>

        <!-- Manual Sync Triggers + Entity Filter -->
        <div class="mt-6 bg-white rounded-xl border border-[#E6DED6] p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-bold text-[#6B5F5A] mr-1">Disparar agora:</span>
                <form method="POST" action="{{ route('admin.sync-logs.run') }}">
                    @csrf
                    <input type="hidden" name="target" value="stock">
                    <button type="submit" data-loading-text="Sincronizando..." class="px-3.5 py-2 rounded-lg bg-[#7A1F3D] hover:bg-[#5E1730] text-white text-xs font-semibold transition-colors">
                        Sincronizar Estoque
                    </button>
                </form>
                <form method="POST" action="{{ route('admin.sync-logs.run') }}">
                    @csrf
                    <input type="hidden" name="target" value="products">
                    <button type="submit" data-loading-text="Sincronizando..." class="px-3.5 py-2 rounded-lg bg-[#F7F3EE] hover:bg-[#EFE8E1] border border-[#E6DED6] text-[#1C1412] text-xs font-semibold transition-colors">
                        Sincronizar Produtos
                    </button>
                </form>
                <form method="POST" action="{{ route('admin.sync-logs.run') }}">
                    @csrf
                    <input type="hidden" name="target" value="categories">
                    <button type="submit" data-loading-text="Sincronizando..." class="px-3.5 py-2 rounded-lg bg-[#F7F3EE] hover:bg-[#EFE8E1] border border-[#E6DED6] text-[#1C1412] text-xs font-semibold transition-colors">
                        Sincronizar Categorias
                    </button>
                </form>
            </div>

            <div class="flex items-center gap-2">
                <span class="text-xs font-semibold text-[#6B5F5A]">Tipo:</span>
                <select id="sync-entity-filter"
                        onchange="window.knFilterSyncEntity(this.value)"
                        class="bg-[#F7F3EE] border border-[#E6DED6] rounded-lg px-3 py-1.5 text-xs font-semibold text-[#1C1412] focus:outline-none focus:ring-2 focus:ring-[#7A1F3D]">
                    <option value="all" @selected($entity === 'all')>Todos os tipos</option>
                    <option value="stock" @selected($entity === 'stock')>Estoque</option>
                    <option value="products" @selected($entity === 'products')>Produtos</option>
                    <option value="categories" @selected($entity === 'categories')>Categorias</option>
                    <option value="order" @selected($entity === 'order')>Pedidos (Vendas)</option>
                    <option value="email" @selected($entity === 'email')>E-mails</option>
                </select>
            </div>
        </div>

        <div id="sync-panel" class="transition-opacity duration-150">
            @php
                $tabs = [
                    ['key' => 'all', 'label' => 'Todas', 'count' => $stats['total'], 'dot' => null, 'badge' => 'bg-[#F7F3EE] text-[#1C1412]'],
                    ['key' => 'success', 'label' => 'Sucesso', 'count' => $stats['success'], 'dot' => 'bg-emerald-500', 'badge' => 'bg-emerald-50 text-emerald-700'],
                    ['key' => 'failed', 'label' => 'Falhas', 'count' => $stats['failed'], 'dot' => 'bg-red-500', 'badge' => 'bg-red-50 text-red-700'],
                    ['key' => 'partial', 'label' => 'Parciais', 'count' => $stats['partial'], 'dot' => 'bg-amber-500', 'badge' => 'bg-amber-50 text-amber-700'],
                ];
            @endphp

            <div class="mt-6 flex flex-wrap items-end gap-1 relative z-10">
                @foreach ($tabs as $tab)
                    @php $isActive = $status === $tab['key']; @endphp
                    <a href="{{ route('admin.sync-logs.index', array_filter(['status' => $tab['key'], 'entity' => $entity !== 'all' ? $entity : null])) }}"
                       onclick="event.preventDefault(); window.knLoadSyncPanel(this.href);"
                       class="inline-flex items-center gap-2 px-5 py-2.5 text-xs sm:text-sm font-semibold whitespace-nowrap transition-colors {{ $isActive ? 'bg-white text-[#1C1412] border border-b-0 border-[#E6DED6] rounded-t-xl -mb-px pb-3 relative z-20' : 'text-[#6B5F5A] hover:text-[#1C1412] pb-2.5' }}">
                        @if ($tab['dot'])
                            <span class="w-2 h-2 rounded-full {{ $tab['dot'] }}"></span>
                        @endif
                        <span>{{ $tab['label'] }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $tab['badge'] }}">{{ $tab['count'] }}</span>
                    </a>
                @endforeach
            </div>

            <div class="bg-white {{ $status === 'all' ? 'rounded-b-xl rounded-tr-xl' : 'rounded-xl' }} border border-[#E6DED6] overflow-hidden kn-card-shadow">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-white border-b border-[#E6DED6] text-[11px] font-bold uppercase tracking-wider text-[#6B5F5A]">
                                <th class="px-5 py-3.5">Entidade</th>
                                <th class="px-5 py-3.5">Direção</th>
                                <th class="px-5 py-3.5">Status</th>
                                <th class="px-5 py-3.5 text-center">Registros</th>
                                <th class="px-5 py-3.5">Detalhes</th>
                                <th class="px-5 py-3.5">Data / Hora</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F7F3EE] text-xs">
                            @forelse ($logs as $log)
                                @php
                                    $entityLabels = [
                                        'stock' => 'Estoque',
                                        'products' => 'Produtos',
                                        'categories' => 'Categorias',
                                        'order' => 'Pedido',
                                        'email' => 'E-mail',
                                    ];
                                    $directionLabels = [
                                        'erp_to_ecom' => 'ERP → Loja',
                                        'ecom_to_erp' => 'Loja → ERP',
                                        'system' => 'Sistema',
                                    ];
                                @endphp
                                <tr class="hover:bg-[#F7F3EE]/40 transition-colors">
                                    <td class="px-5 py-4 font-semibold text-[#1C1412] whitespace-nowrap">
                                        <div>{{ $entityLabels[$log->entity] ?? ucfirst($log->entity) }}</div>
                                        @php $source = $log->context['source'] ?? null; @endphp
                                        @if ($source === 'cron')
                                            <span class="inline-flex mt-1 px-2 py-0.5 rounded bg-blue-50 text-blue-700 text-[10px] font-bold">Automático (Cron)</span>
                                        @elseif ($source === 'manual')
                                            <span class="inline-flex mt-1 px-2 py-0.5 rounded bg-[#F7F3EE] text-[#6B5F5A] text-[10px] font-semibold">Manual</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-[#6B5F5A] whitespace-nowrap">
                                        {{ $directionLabels[$log->direction] ?? $log->direction }}
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap">
                                        @if ($log->status === 'success')
                                            <span class="inline-flex px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold text-[10px] uppercase">Sucesso</span>
                                        @elseif ($log->status === 'failed')
                                            <span class="inline-flex px-2.5 py-0.5 rounded-full bg-red-50 text-red-700 font-bold text-[10px] uppercase">Falha</span>
                                        @else
                                            <span class="inline-flex px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-700 font-bold text-[10px] uppercase">Parcial</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-center whitespace-nowrap">
                                        <span class="font-bold text-[#1C1412]">{{ $log->records_processed }}</span>
                                        @if ($log->records_failed > 0)
                                            <span class="text-red-600 font-semibold">/ {{ $log->records_failed }} erro(s)</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-[#6B5F5A] max-w-md">
                                        {{ $log->message ?? '—' }}
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap">
                                        <div class="font-medium text-[#1C1412]">{{ $log->created_at?->timezone('America/Sao_Paulo')->format('d/m/Y H:i:s') }}</div>
                                        <div class="text-[11px] text-[#6B5F5A]">{{ $log->created_at?->diffForHumans() }}</div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-12 text-center text-[#6B5F5A]">
                                        Nenhum registro de sincronização encontrado.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div id="sync-pagination" class="px-5 py-3.5 border-t border-[#E6DED6] bg-[#F7F3EE]/40 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-[#6B5F5A]">
                    <span>
                        @if ($logs->total() > 0)
                            Mostrando <strong class="text-[#1C1412]">{{ $logs->firstItem() }}</strong> a <strong class="text-[#1C1412]">{{ $logs->lastItem() }}</strong> de <strong class="text-[#1C1412]">{{ $logs->total() }}</strong> registros
                        @else
                            Nenhum registro encontrado
                        @endif
                    </span>
                    @if ($logs->hasPages())
                        <div onclick="const a = event.target.closest('a'); if (a) { event.preventDefault(); window.knLoadSyncPanel(a.href); }">
                            {{ $logs->onEachSide(1)->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <script>
        window.knLoadSyncPanel = async function (url) {
            const panel = document.getElementById('sync-panel');
            if (!panel) return;
            panel.style.opacity = '0.5';

            try {
                const res = await fetch(url, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });
                if (!res.ok) {
                    window.location.href = url;
                    return;
                }
                const html = await res.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const next = doc.getElementById('sync-panel');
                if (next) {
                    panel.innerHTML = next.innerHTML;
                    window.history.pushState({}, '', url);
                } else {
                    window.location.href = url;
                }
            } catch {
                window.location.href = url;
            } finally {
                panel.style.opacity = '1';
            }
        };

        window.knFilterSyncEntity = function (entity) {
            const url = new URL(window.location.href);
            if (entity === 'all') {
                url.searchParams.delete('entity');
            } else {
                url.searchParams.set('entity', entity);
            }
            url.searchParams.delete('page');
            window.knLoadSyncPanel(url.toString());
        };
    </script>
</x-layouts.app>
