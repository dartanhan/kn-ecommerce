<x-layouts.app title="Meus Dados & Endereço — KN Cosméticos">
    <div class="kn-container py-8">
        <x-store.breadcrumb :items="['Minha Conta' => '']" />

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 py-6 border-b border-[#E6DED6]">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-[#B0894D]">Área do Cliente</span>
                <h1 class="font-display text-3xl font-semibold text-[#1C1412] mt-1">
                    Meus Dados & Endereço
                </h1>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('account.orders') }}" class="px-4 py-2 bg-[#F7F3EE] hover:bg-[#EFE8E1] border border-[#E6DED6] rounded-lg text-xs font-semibold text-[#1C1412] transition-colors">
                    Meus Pedidos
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="px-4 py-2 border border-[#E6DED6] hover:border-[#A33B3B] text-xs font-semibold text-[#6B5F5A] hover:text-[#A33B3B] rounded-lg transition-colors">
                        Sair
                    </button>
                </form>
            </div>
        </div>

        <div class="w-full mt-8">
            @if (session('success'))
                <div class="mb-6 bg-[#EAF2ED] border border-[#B7D7C4] text-[#2F6B4F] rounded-lg p-4 text-xs font-medium">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-6 flex items-start gap-2.5 bg-[#FDF2F2] border border-[#F5C2C2] text-[#A33B3B] rounded-lg p-4 text-xs leading-relaxed">
                    <svg class="w-4 h-4 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <div class="space-y-1">
                        <div class="font-bold">Verifique os dados informados:</div>
                        @foreach ($errors->all() as $err)
                            <div>{{ $err }}</div>
                        @endforeach
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('account.profile.update') }}" novalidate class="space-y-6">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-stretch">
                <div class="bg-white rounded-xl border border-[#E6DED6] p-6 kn-card-shadow h-full flex flex-col justify-between">
                    <div>
                        <h2 class="font-display font-semibold text-lg text-[#1C1412] mb-4">Informações Pessoais</h2>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-[#6B5F5A] mb-1">Nome e Sobrenome *</label>
                                <input type="text" name="name" value="{{ old('name', $user->name) }}"
                                       placeholder="Ex: Mariana Silveira"
                                       required
                                       class="w-full bg-[#F7F3EE] border border-[#E6DED6] rounded-md px-3.5 py-2 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#7A1F3D]">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-[#6B5F5A] mb-1">E-mail</label>
                                <input type="email" value="{{ $user->email }}" disabled class="w-full bg-[#EFE8E1] border border-[#E6DED6] rounded-md px-3.5 py-2 text-sm text-[#6B5F5A] cursor-not-allowed">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-[#6B5F5A] mb-1">Telefone / WhatsApp *</label>
                                <input type="tel" name="phone" value="{{ old('phone', $user->phone) }}" required class="w-full bg-[#F7F3EE] border border-[#E6DED6] rounded-md px-3.5 py-2 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#7A1F3D]">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-[#6B5F5A] mb-1">CPF / CNPJ *</label>
                                <input type="text" name="document" id="profile_document" value="{{ old('document', $user->document) }}"
                                       placeholder="000.000.000-00" maxlength="18" required
                                       class="w-full bg-[#F7F3EE] border border-[#E6DED6] rounded-md px-3.5 py-2 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#7A1F3D]">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-xl border border-[#E6DED6] p-6 kn-card-shadow h-full">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="font-display font-semibold text-lg text-[#1C1412]">Endereço de Entrega Padrão</h2>
                        <span id="cep_status" class="text-xs font-medium text-[#6B5F5A]"></span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-[#6B5F5A] mb-1">CEP *</label>
                            <input type="text" name="address_zip" id="address_zip" value="{{ old('address_zip', $user->address_zip) }}"
                                   placeholder="00000-000" maxlength="9" required
                                   class="w-full bg-[#F7F3EE] border border-[#E6DED6] rounded-md px-3.5 py-2 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#7A1F3D]">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-[#6B5F5A] mb-1">Logradouro / Rua *</label>
                            <input type="text" name="address_street" id="address_street" value="{{ old('address_street', $user->address_street) }}" required class="w-full bg-[#F7F3EE] border border-[#E6DED6] rounded-md px-3.5 py-2 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#7A1F3D]">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#6B5F5A] mb-1">Número *</label>
                            <input type="text" name="address_number" id="address_number" value="{{ old('address_number', $user->address_number) }}" required class="w-full bg-[#F7F3EE] border border-[#E6DED6] rounded-md px-3.5 py-2 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#7A1F3D]">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#6B5F5A] mb-1">Complemento</label>
                            <input type="text" name="address_complement" id="address_complement" value="{{ old('address_complement', $user->address_complement) }}" class="w-full bg-[#F7F3EE] border border-[#E6DED6] rounded-md px-3.5 py-2 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#7A1F3D]">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#6B5F5A] mb-1">Bairro *</label>
                            <input type="text" name="address_neighborhood" id="address_neighborhood" value="{{ old('address_neighborhood', $user->address_neighborhood) }}" required class="w-full bg-[#F7F3EE] border border-[#E6DED6] rounded-md px-3.5 py-2 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#7A1F3D]">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-[#6B5F5A] mb-1">Cidade *</label>
                            <input type="text" name="address_city" id="address_city" value="{{ old('address_city', $user->address_city) }}" required class="w-full bg-[#F7F3EE] border border-[#E6DED6] rounded-md px-3.5 py-2 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#7A1F3D]">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#6B5F5A] mb-1">UF *</label>
                            <input type="text" name="address_state" id="address_state" maxlength="2" value="{{ old('address_state', $user->address_state) }}" required class="w-full bg-[#F7F3EE] border border-[#E6DED6] rounded-md px-3.5 py-2 text-sm uppercase focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#7A1F3D]">
                        </div>
                    </div>
                </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="w-full sm:w-auto px-8 py-3 bg-[#7A1F3D] hover:bg-[#5E1730] text-white font-semibold text-sm rounded-lg shadow transition-colors">
                        Salvar Alterações
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function () {
            const docInput = document.getElementById('profile_document');
            if (docInput) {
                docInput.addEventListener('input', function () {
                    const digits = this.value.replace(/\D/g, '').slice(0, 14);
                    if (digits.length <= 11) {
                        this.value = digits
                            .replace(/(\d{3})(\d)/, '$1.$2')
                            .replace(/(\d{3})(\d)/, '$1.$2')
                            .replace(/(\d{3})(\d{1,2})$/, '$1-$2');
                    } else {
                        this.value = digits
                            .replace(/^(\d{2})(\d)/, '$1.$2')
                            .replace(/^(\d{2})\.(\d{3})(\d)/, '$1.$2.$3')
                            .replace(/\.(\d{3})(\d)/, '.$1/$2')
                            .replace(/(\d{4})(\d)/, '$1-$2');
                    }
                });
            }

            const cepInput = document.getElementById('address_zip');
            const cepStatus = document.getElementById('cep_status');
            if (!cepInput) return;

            let lastFetched = '';
            cepInput.addEventListener('input', async function () {
                const digits = this.value.replace(/\D/g, '').slice(0, 8);
                this.value = digits.length > 5 ? digits.slice(0, 5) + '-' + digits.slice(5) : digits;

                if (digits.length !== 8 || digits === lastFetched) return;
                lastFetched = digits;
                cepStatus.textContent = 'Buscando CEP...';
                cepStatus.className = 'text-xs font-medium text-[#B0894D]';

                try {
                    const res = await fetch(`https://viacep.com.br/ws/${digits}/json/`);
                    const data = await res.json();
                    if (data.erro) {
                        cepStatus.textContent = 'CEP não encontrado.';
                        cepStatus.className = 'text-xs font-medium text-[#A33B3B]';
                        window.knToast?.({ type: 'warning', title: 'CEP não encontrado', message: 'Confira o CEP digitado ou preencha o endereço manualmente.' });
                        return;
                    }

                    document.getElementById('address_street').value = data.logradouro || '';
                    document.getElementById('address_neighborhood').value = data.bairro || '';
                    document.getElementById('address_city').value = data.localidade || '';
                    document.getElementById('address_state').value = data.uf || '';
                    cepStatus.textContent = '✓ Endereço preenchido';
                    cepStatus.className = 'text-xs font-medium text-[#2F6B4F]';
                    document.getElementById('address_number')?.focus();
                } catch {
                    cepStatus.textContent = 'Não foi possível consultar o CEP.';
                    cepStatus.className = 'text-xs font-medium text-[#A33B3B]';
                }
            });
        })();
    </script>
</x-layouts.app>
