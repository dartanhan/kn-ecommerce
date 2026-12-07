<x-layouts.app title="Gestão de Clientes — KN Cosméticos">
    <div class="kn-container py-8">
        <x-store.breadcrumb :items="['Administração' => '', 'Clientes' => '']" />

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 py-6 border-b border-[#E6DED6]">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-[#B0894D]">Painel Administrativo</span>
                <h1 class="font-display text-3xl font-semibold text-[#1C1412] mt-1">
                    Clientes Cadastrados
                </h1>
            </div>
            <a href="{{ route('home') }}" class="px-4 py-2 bg-[#F7F3EE] hover:bg-[#EFE8E1] border border-[#E6DED6] rounded-lg text-xs font-semibold text-[#1C1412] transition-colors">
                &larr; Voltar para a Loja
            </a>
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mt-6">
            <div class="bg-white rounded-xl border border-[#E6DED6] p-4 kn-card-shadow">
                <div class="text-[11px] font-bold uppercase tracking-wider text-[#6B5F5A]">Total</div>
                <div class="font-display text-2xl font-bold text-[#1C1412] mt-1">{{ $stats['total'] }}</div>
            </div>
            <div class="bg-white rounded-xl border border-[#E6DED6] p-4 kn-card-shadow">
                <div class="text-[11px] font-bold uppercase tracking-wider text-[#2F6B4F]">Ativos</div>
                <div class="font-display text-2xl font-bold text-[#2F6B4F] mt-1">{{ $stats['active'] }}</div>
            </div>
            <div class="bg-white rounded-xl border border-[#E6DED6] p-4 kn-card-shadow">
                <div class="text-[11px] font-bold uppercase tracking-wider text-[#A33B3B]">Bloqueados</div>
                <div class="font-display text-2xl font-bold text-[#A33B3B] mt-1">{{ $stats['blocked'] }}</div>
            </div>
            <div class="bg-white rounded-xl border border-[#E6DED6] p-4 kn-card-shadow">
                <div class="text-[11px] font-bold uppercase tracking-wider text-[#B0894D]">E-mail Pendente</div>
                <div class="font-display text-2xl font-bold text-[#B0894D] mt-1">{{ $stats['unverified'] }}</div>
            </div>
        </div>

        @if (session('success'))
            <div class="mt-6 bg-[#EAF2ED] border border-[#B7D7C4] text-[#2F6B4F] rounded-lg p-4 text-xs font-medium">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="mt-6 bg-[#FDF2F2] border border-[#F5C2C2] text-[#A33B3B] rounded-lg p-4 text-xs font-medium">
                {{ session('error') }}
            </div>
        @endif

        @if (! empty($emailFailures) && $emailFailures->isNotEmpty())
            <div class="mt-6 bg-amber-50 border border-amber-200 text-amber-900 rounded-xl p-4 text-xs space-y-1.5">
                <div class="font-bold flex items-center gap-2">
                    <span>⚠️ Últimas falhas de envio de e-mail registradas</span>
                </div>
                @foreach ($emailFailures as $log)
                    <div class="text-[11px] text-amber-800">
                        <strong>{{ $log->created_at?->format('d/m H:i') }}:</strong> {{ \Illuminate\Support\Str::limit($log->message, 160) }}
                    </div>
                @endforeach
            </div>
        @endif

        <!-- Search -->
        <form method="GET" action="{{ route('admin.customers.index') }}" data-no-loading="1" onsubmit="event.preventDefault(); window.knLoadCustomersPanel(this.action + '?' + new URLSearchParams(new FormData(this)).toString());" class="mt-6 bg-white rounded-xl border border-[#E6DED6] p-4 flex flex-col sm:flex-row gap-3 items-stretch sm:items-center">
            <input type="hidden" name="status" id="customers-status-input" value="{{ $status }}">
            <input type="text" name="q" value="{{ $search }}" placeholder="Buscar por nome, e-mail ou telefone..."
                   class="flex-1 bg-[#F7F3EE] border border-[#E6DED6] rounded-lg px-3.5 py-2 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#7A1F3D]">
            @if ($search !== '')
                <a href="{{ route('admin.customers.index', ['status' => $status]) }}"
                   onclick="event.preventDefault(); window.knLoadCustomersPanel(this.href);"
                   class="px-4 py-2 border border-[#E6DED6] hover:bg-[#F7F3EE] text-xs font-semibold text-[#6B5F5A] rounded-lg flex items-center justify-center transition-colors">
                    Limpar
                </a>
            @endif
            <button type="submit" class="px-5 py-2 bg-[#7A1F3D] hover:bg-[#5E1730] text-white text-xs font-semibold rounded-lg transition-colors">
                Buscar
            </button>
        </form>

        <div id="customers-panel" class="transition-opacity duration-150">
        <!-- Status Tabs (ERP Style) -->
        @php
            $tabs = [
                ['key' => 'all', 'label' => 'Todos os Clientes', 'count' => $stats['total'], 'dot' => null, 'badge' => 'bg-[#F7F3EE] text-[#1C1412]'],
                ['key' => 'active', 'label' => 'Ativos', 'count' => $stats['active'], 'dot' => 'bg-emerald-500', 'badge' => 'bg-emerald-50 text-emerald-700'],
                ['key' => 'blocked', 'label' => 'Bloqueados', 'count' => $stats['blocked'], 'dot' => 'bg-red-500', 'badge' => 'bg-red-50 text-red-700'],
                ['key' => 'unverified', 'label' => 'E-mail Pendente', 'count' => $stats['unverified'], 'dot' => 'bg-amber-500', 'badge' => 'bg-amber-50 text-amber-700'],
            ];
        @endphp
        <div class="mt-6 flex flex-wrap items-end gap-1 relative z-10">
            @foreach ($tabs as $tab)
                @php $isActive = $status === $tab['key']; @endphp
                <a href="{{ route('admin.customers.index', array_filter(['status' => $tab['key'], 'q' => $search])) }}"
                   onclick="event.preventDefault(); window.knLoadCustomersPanel(this.href, '{{ $tab['key'] }}');"
                   class="inline-flex items-center gap-2 px-5 py-2.5 text-xs sm:text-sm font-semibold whitespace-nowrap transition-colors {{ $isActive ? 'bg-white text-[#1C1412] border border-b-0 border-[#E6DED6] rounded-t-xl -mb-px pb-3 relative z-20' : 'text-[#6B5F5A] hover:text-[#1C1412] pb-2.5' }}">
                    @if ($tab['dot'])
                        <span class="w-2 h-2 rounded-full {{ $tab['dot'] }}"></span>
                    @endif
                    <span>{{ $tab['label'] }}</span>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $tab['badge'] }}">{{ $tab['count'] }}</span>
                </a>
            @endforeach
        </div>

        <!-- Customers Table -->
        <div class="bg-white {{ $status === 'all' ? 'rounded-b-xl rounded-tr-xl' : 'rounded-xl' }} border border-[#E6DED6] overflow-hidden kn-card-shadow">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-white border-b border-[#E6DED6] text-[11px] font-bold uppercase tracking-wider text-[#6B5F5A]">
                            <th class="px-5 py-3.5">Cliente / Identificação</th>
                            <th class="px-5 py-3.5">Documento</th>
                            <th class="px-5 py-3.5">Contato / Localidade</th>
                            <th class="px-5 py-3.5">Data Cadastro</th>
                            <th class="px-5 py-3.5 text-center">Pedidos</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F7F3EE] text-xs">
                        @forelse ($customers as $customer)
                            <tr class="hover:bg-[#F7F3EE]/40 transition-colors">
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 shrink-0 rounded-xl bg-[#F7F3EE] text-[#7A1F3D] font-bold text-sm flex items-center justify-center border border-[#E6DED6]">
                                            {{ mb_strtoupper(mb_substr($customer->name, 0, 1)) }}
                                        </div>
                                        <div class="min-w-0">
                                            <div class="font-semibold text-[#1C1412] flex items-center gap-2">
                                                <span>{{ $customer->name }}</span>
                                                @if ($customer->is_admin)
                                                    <span class="px-2 py-0.5 rounded bg-[#1C1412] text-[#F7F3EE] text-[10px] font-bold">Admin</span>
                                                @endif
                                            </div>
                                            <div class="text-[11px] text-[#6B5F5A] truncate">{{ $customer->email }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-4 font-medium text-[#1C1412] whitespace-nowrap">
                                    {{ $customer->document ?? '—' }}
                                </td>
                                <td class="px-5 py-4">
                                    <div class="font-semibold text-[#1C1412]">{{ $customer->phone ?? '—' }}</div>
                                    <div class="text-[11px] text-[#6B5F5A]">
                                        {{ $customer->address_city && $customer->address_state ? "{$customer->address_city} / {$customer->address_state}" : 'Localidade não informada' }}
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-1.5 font-medium text-[#1C1412]">
                                        <svg class="w-3.5 h-3.5 text-[#6B5F5A] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                        </svg>
                                        <span>{{ $customer->created_at?->format('d/m/Y') }}</span>
                                    </div>
                                    <div class="text-[11px] text-[#6B5F5A] pl-5">{{ $customer->created_at?->diffForHumans() }}</div>
                                </td>
                                <td class="px-5 py-4 text-center font-bold text-[#1C1412]">
                                    {{ $customer->orders_count }}
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex flex-col items-start gap-1">
                                        @if ($customer->is_blocked)
                                            <span class="inline-flex px-2.5 py-0.5 rounded-full bg-red-50 text-red-700 font-bold text-[10px] uppercase">Bloqueado</span>
                                        @else
                                            <span class="inline-flex px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold text-[10px] uppercase">Ativo</span>
                                        @endif
                                        @if (! $customer->email_verified_at)
                                            <span class="inline-flex px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 font-semibold text-[10px]">E-mail pendente</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    @php
                                        $customerPayload = [
                                            'name' => $customer->name,
                                            'email' => $customer->email,
                                            'phone' => $customer->phone ?? 'Não informado',
                                            'document' => $customer->document ?? 'Não informado',
                                            'is_admin' => (bool) $customer->is_admin,
                                            'is_blocked' => (bool) $customer->is_blocked,
                                            'verified_at' => $customer->email_verified_at?->format('d/m/Y H:i') ?? 'Pendente',
                                            'created_at' => $customer->created_at?->format('d/m/Y H:i') ?? '',
                                            'address' => [
                                                'zip' => $customer->address_zip,
                                                'street' => $customer->address_street,
                                                'number' => $customer->address_number,
                                                'complement' => $customer->address_complement,
                                                'neighborhood' => $customer->address_neighborhood,
                                                'city' => $customer->address_city,
                                                'state' => $customer->address_state,
                                            ],
                                            'orders' => $customer->orders->map(fn ($o) => [
                                                'code' => $o->code,
                                                'status' => ucfirst($o->status),
                                                'total' => number_format($o->total, 2, ',', '.'),
                                                'date' => $o->created_at?->format('d/m/Y H:i') ?? '',
                                                'url' => route('order.tracking', ['code' => $o->code]),
                                            ])->values()->all(),
                                        ];
                                    @endphp
                                    <div class="flex items-center justify-end gap-2">
                                        <button type="button"
                                                onclick='window.knOpenCustomerModal(@json($customerPayload))'
                                                title="Ver dados do cliente"
                                                aria-label="Ver dados do cliente"
                                                class="w-9 h-9 rounded-xl bg-blue-50 hover:bg-blue-600 border border-blue-200 hover:border-blue-600 text-blue-600 hover:text-white flex items-center justify-center transition-colors cursor-pointer">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                        </button>
                                        @if (! $customer->email_verified_at)
                                            <form method="POST" action="{{ route('admin.customers.verify', $customer) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                        title="Verificar e-mail manualmente"
                                                        aria-label="Verificar e-mail manualmente"
                                                        class="w-9 h-9 rounded-xl bg-[#EAF2ED] hover:bg-[#2F6B4F] border border-[#B7D7C4] hover:border-[#2F6B4F] text-[#2F6B4F] hover:text-white flex items-center justify-center transition-colors cursor-pointer">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                    </svg>
                                                </button>
                                            </form>
                                        @endif

                                        @if ($customer->id !== auth()->id())
                                            <form method="POST" action="{{ route('admin.customers.toggle-block', $customer) }}"
                                                  onsubmit="return window.knConfirmForm(this, {
                                                      title: '{{ $customer->is_blocked ? 'Desbloquear cliente' : 'Bloquear cliente' }}',
                                                      message: '{{ $customer->is_blocked ? 'Deseja liberar novamente o acesso de ' . addslashes($customer->name) . ' à loja?' : 'Tem certeza que deseja bloquear ' . addslashes($customer->name) . '? O cliente perderá o acesso à conta imediatamente.' }}',
                                                      confirmText: '{{ $customer->is_blocked ? 'Desbloquear' : 'Bloquear' }}',
                                                      confirmClass: '{{ $customer->is_blocked ? 'bg-[#2F6B4F] hover:bg-[#23523C]' : 'bg-[#B0894D] hover:bg-[#8E6D3B]' }}'
                                                  });">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                        title="{{ $customer->is_blocked ? 'Bloqueado — clique para desbloquear' : 'Ativo — clique para bloquear' }}"
                                                        aria-label="{{ $customer->is_blocked ? 'Desbloquear cliente' : 'Bloquear cliente' }}"
                                                        class="w-9 h-9 rounded-xl border flex items-center justify-center transition-colors cursor-pointer {{ $customer->is_blocked ? 'bg-[#FFF1EC] hover:bg-[#C05621] border-[#F5C2B7] hover:border-[#C05621] text-[#C05621] hover:text-white' : 'bg-[#EAF2ED] hover:bg-[#2F6B4F] border-[#B7D7C4] hover:border-[#2F6B4F] text-[#2F6B4F] hover:text-white' }}">
                                                    @if ($customer->is_blocked)
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                                                        </svg>
                                                    @else
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z"/>
                                                        </svg>
                                                    @endif
                                                </button>
                                            </form>

                                            @if (! $customer->is_admin)
                                                <form method="POST" action="{{ route('admin.customers.destroy', $customer) }}"
                                                      onsubmit="return window.knConfirmForm(this, { title: 'Excluir cliente', message: 'Tem certeza que deseja excluir {{ addslashes($customer->name) }} permanentemente?' });">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                            title="Excluir cliente"
                                                            aria-label="Excluir cliente"
                                                            class="w-9 h-9 rounded-xl bg-red-50 hover:bg-red-600 border border-red-200 hover:border-red-600 text-red-600 hover:text-white flex items-center justify-center transition-colors cursor-pointer">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                        </svg>
                                                    </button>
                                                </form>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-12 text-center text-[#6B5F5A]">
                                    Nenhum cliente encontrado com os filtros selecionados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div id="customers-pagination" class="px-5 py-3.5 border-t border-[#E6DED6] bg-[#F7F3EE]/40 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-[#6B5F5A]">
                <div class="flex items-center gap-3">
                    <span>
                        @if ($customers->total() > 0)
                            Mostrando <strong class="text-[#1C1412]">{{ $customers->firstItem() }}</strong> a <strong class="text-[#1C1412]">{{ $customers->lastItem() }}</strong> de <strong class="text-[#1C1412]">{{ $customers->total() }}</strong> {{ $customers->total() === 1 ? 'cliente' : 'clientes' }}
                        @else
                            Nenhum cliente encontrado
                        @endif
                    </span>
                    <label class="inline-flex items-center gap-1.5">
                        <span>Por página:</span>
                        <select onchange="window.knChangePerPage(this.value)"
                                class="bg-white border border-[#E6DED6] rounded-md px-2 py-1 text-xs font-semibold text-[#1C1412] focus:outline-none focus:ring-1 focus:ring-[#7A1F3D]">
                            @foreach ([10, 15, 25, 50] as $size)
                                <option value="{{ $size }}" @selected(($perPage ?? 15) === $size)>{{ $size }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>

                @if ($customers->hasPages())
                    <div onclick="const a = event.target.closest('a'); if (a) { event.preventDefault(); window.knLoadCustomersPanel(a.href); }">
                        {{ $customers->onEachSide(1)->links() }}
                    </div>
                @endif
            </div>
        </div>
        </div>
    </div>

    <script>
        window.knLoadCustomersPanel = async function (url, newStatus = null) {
            const panel = document.getElementById('customers-panel');
            if (!panel) return true;

            panel.style.opacity = '0.5';
            if (newStatus !== null) {
                const statusInput = document.getElementById('customers-status-input');
                if (statusInput) statusInput.value = newStatus;
            }

            try {
                const res = await fetch(url, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });
                if (!res.ok) {
                    window.location.href = url;
                    return false;
                }

                const html = await res.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const nextPanel = doc.getElementById('customers-panel');
                if (nextPanel) {
                    panel.innerHTML = nextPanel.innerHTML;
                    window.history.pushState({}, '', url);
                } else {
                    window.location.href = url;
                }
            } catch {
                window.location.href = url;
            } finally {
                panel.style.opacity = '1';
            }

            return false;
        };

        window.knChangePerPage = function (perPage) {
            const url = new URL(window.location.href);
            url.searchParams.set('per_page', perPage);
            url.searchParams.delete('page');
            window.knLoadCustomersPanel(url.toString());
        };
    </script>

    <!-- Modal Detalhes do Cliente -->
    <div id="kn-customer-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-[#1C1412]/60 backdrop-blur-xs p-4">
        <div class="bg-white rounded-2xl border border-[#E6DED6] shadow-2xl max-w-2xl w-full overflow-hidden">
            <div class="bg-[#1C1412] px-6 py-4 flex items-center justify-between border-b-2 border-[#B0894D]">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-widest text-[#B0894D]">Ficha do Cliente</span>
                    <h3 id="cm-name" class="font-display text-xl font-semibold text-[#F7F3EE]"></h3>
                </div>
                <button type="button" id="cm-close" class="text-[#F7F3EE]/80 hover:text-white p-1">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div class="p-6 space-y-5 max-h-[75vh] overflow-y-auto text-xs">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 bg-[#F7F3EE]/60 rounded-xl p-4 border border-[#E6DED6]">
                    <div><span class="text-[#6B5F5A] block">E-mail</span><strong id="cm-email" class="text-[#1C1412]"></strong></div>
                    <div><span class="text-[#6B5F5A] block">Telefone / WhatsApp</span><strong id="cm-phone" class="text-[#1C1412]"></strong></div>
                    <div><span class="text-[#6B5F5A] block">CPF / CNPJ</span><strong id="cm-document" class="text-[#1C1412]"></strong></div>
                    <div><span class="text-[#6B5F5A] block">Cadastro / Verificação</span><strong id="cm-meta" class="text-[#1C1412]"></strong></div>
                </div>

                <div class="bg-white rounded-xl p-4 border border-[#E6DED6]">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#B0894D] mb-2">Endereço de Entrega Padrão</div>
                    <div id="cm-address" class="text-[#1C1412] leading-relaxed"></div>
                </div>

                <div class="bg-white rounded-xl p-4 border border-[#E6DED6]">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#B0894D] mb-2">Últimos Pedidos</div>
                    <div id="cm-orders" class="space-y-2"></div>
                </div>
            </div>
        </div>
    </div>

    <script>
        window.knOpenCustomerModal = function (c) {
            const modal = document.getElementById('kn-customer-modal');
            document.getElementById('cm-name').textContent = c.name + (c.is_admin ? ' (Admin)' : '');
            document.getElementById('cm-email').textContent = c.email;
            document.getElementById('cm-phone').textContent = c.phone;
            document.getElementById('cm-document').textContent = c.document;
            document.getElementById('cm-meta').textContent = `${c.created_at} • E-mail: ${c.verified_at} • ${c.is_blocked ? 'Bloqueado' : 'Ativo'}`;

            const a = c.address || {};
            const addrEl = document.getElementById('cm-address');
            if (a.street || a.zip) {
                const line1 = [a.street, a.number, a.complement].filter(Boolean).join(', ');
                const line2 = [a.neighborhood, a.city && a.state ? `${a.city}/${a.state}` : (a.city || a.state), a.zip ? `CEP ${a.zip}` : ''].filter(Boolean).join(' • ');
                addrEl.innerHTML = `<div class="font-semibold"></div><div class="text-[#6B5F5A]"></div>`;
                addrEl.children[0].textContent = line1;
                addrEl.children[1].textContent = line2;
            } else {
                addrEl.textContent = 'Endereço de entrega ainda não cadastrado pelo cliente.';
            }

            const ordersEl = document.getElementById('cm-orders');
            ordersEl.innerHTML = '';
            if (c.orders && c.orders.length > 0) {
                c.orders.forEach(o => {
                    const row = document.createElement('div');
                    row.className = 'flex items-center justify-between py-1.5 border-b border-[#F7F3EE] last:border-0';
                    row.innerHTML = `<div><span class="font-mono font-bold text-[#7A1F3D]"></span> <span class="text-[#6B5F5A]"></span></div><div class="flex items-center gap-3"><strong class="text-[#1C1412]"></strong><a class="text-[#7A1F3D] font-semibold hover:underline">Ver</a></div>`;
                    row.querySelector('.font-mono').textContent = o.code;
                    row.querySelector('.text-\\[\\#6B5F5A\\]').textContent = `• ${o.date} (${o.status})`;
                    row.querySelector('strong').textContent = `R$ ${o.total}`;
                    row.querySelector('a').href = o.url;
                    ordersEl.appendChild(row);
                });
            } else {
                ordersEl.textContent = 'Nenhum pedido realizado ainda.';
            }

            modal.classList.remove('hidden');
            modal.classList.add('flex');

            const close = () => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            };
            document.getElementById('cm-close').onclick = close;
            modal.onclick = (e) => { if (e.target === modal) close(); };
        };
    </script>
</x-layouts.app>
