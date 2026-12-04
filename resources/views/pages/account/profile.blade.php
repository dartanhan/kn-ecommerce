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

        <div class="max-w-3xl mt-8">
            @if (session('success'))
                <div class="mb-6 bg-[#EAF2ED] border border-[#B7D7C4] text-[#2F6B4F] rounded-lg p-4 text-xs font-medium">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-6 bg-[#FDF2F2] border border-[#F5C2C2] text-[#A33B3B] rounded-lg p-4 text-xs space-y-1">
                    @foreach ($errors->all() as $err)
                        <div>{{ $err }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('account.profile.update') }}" class="space-y-6">
                @csrf
                @method('PUT')

                <div class="bg-white rounded-xl border border-[#E6DED6] p-6 kn-card-shadow">
                    <h2 class="font-display font-semibold text-lg text-[#1C1412] mb-4">Informações Pessoais</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-[#6B5F5A] mb-1">Nome Completo *</label>
                            <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full bg-[#F7F3EE] border border-[#E6DED6] rounded-md px-3.5 py-2 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#7A1F3D]">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#6B5F5A] mb-1">E-mail</label>
                            <input type="email" value="{{ $user->email }}" disabled class="w-full bg-[#EFE8E1] border border-[#E6DED6] rounded-md px-3.5 py-2 text-sm text-[#6B5F5A] cursor-not-allowed">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#6B5F5A] mb-1">Telefone / WhatsApp *</label>
                            <input type="tel" name="phone" value="{{ old('phone', $user->phone) }}" required class="w-full bg-[#F7F3EE] border border-[#E6DED6] rounded-md px-3.5 py-2 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#7A1F3D]">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#6B5F5A] mb-1">CPF / CNPJ</label>
                            <input type="text" name="document" value="{{ old('document', $user->document) }}" placeholder="000.000.000-00" class="w-full bg-[#F7F3EE] border border-[#E6DED6] rounded-md px-3.5 py-2 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#7A1F3D]">
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-xl border border-[#E6DED6] p-6 kn-card-shadow">
                    <h2 class="font-display font-semibold text-lg text-[#1C1412] mb-4">Endereço de Entrega Padrão</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-[#6B5F5A] mb-1">CEP</label>
                            <input type="text" name="address_zip" value="{{ old('address_zip', $user->address_zip) }}" placeholder="00000-000" class="w-full bg-[#F7F3EE] border border-[#E6DED6] rounded-md px-3.5 py-2 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#7A1F3D]">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-[#6B5F5A] mb-1">Logradouro / Rua</label>
                            <input type="text" name="address_street" value="{{ old('address_street', $user->address_street) }}" class="w-full bg-[#F7F3EE] border border-[#E6DED6] rounded-md px-3.5 py-2 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#7A1F3D]">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#6B5F5A] mb-1">Número</label>
                            <input type="text" name="address_number" value="{{ old('address_number', $user->address_number) }}" class="w-full bg-[#F7F3EE] border border-[#E6DED6] rounded-md px-3.5 py-2 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#7A1F3D]">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#6B5F5A] mb-1">Complemento</label>
                            <input type="text" name="address_complement" value="{{ old('address_complement', $user->address_complement) }}" class="w-full bg-[#F7F3EE] border border-[#E6DED6] rounded-md px-3.5 py-2 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#7A1F3D]">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#6B5F5A] mb-1">Bairro</label>
                            <input type="text" name="address_neighborhood" value="{{ old('address_neighborhood', $user->address_neighborhood) }}" class="w-full bg-[#F7F3EE] border border-[#E6DED6] rounded-md px-3.5 py-2 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#7A1F3D]">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-[#6B5F5A] mb-1">Cidade</label>
                            <input type="text" name="address_city" value="{{ old('address_city', $user->address_city) }}" class="w-full bg-[#F7F3EE] border border-[#E6DED6] rounded-md px-3.5 py-2 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#7A1F3D]">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#6B5F5A] mb-1">UF</label>
                            <input type="text" name="address_state" maxlength="4" value="{{ old('address_state', $user->address_state) }}" class="w-full bg-[#F7F3EE] border border-[#E6DED6] rounded-md px-3.5 py-2 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#7A1F3D]">
                        </div>
                    </div>
                </div>

                <button type="submit" class="px-8 py-3 bg-[#7A1F3D] hover:bg-[#5E1730] text-white font-semibold text-sm rounded-lg shadow transition-colors">
                    Salvar Alterações
                </button>
            </form>
        </div>
    </div>
</x-layouts.app>
