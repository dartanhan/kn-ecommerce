<x-layouts.app title="Entrar na Conta — KN Cosméticos">
    <x-store.auth-card title="Acesse sua Conta" subtitle="Acompanhe seus pedidos e compre com agilidade">
        @if (session('error'))
            <div class="mb-4 flex items-start gap-2.5 bg-[#FDF2F2] border border-[#F5C2C2] text-[#A33B3B] rounded-lg p-3.5 text-xs leading-relaxed">
                <svg class="w-4 h-4 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 flex items-start gap-2.5 bg-[#FDF2F2] border border-[#F5C2C2] text-[#A33B3B] rounded-lg p-3.5 text-xs leading-relaxed">
                <svg class="w-4 h-4 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <div class="space-y-1">
                    @foreach ($errors->all() as $err)
                        <div>{{ $err }}</div>
                    @endforeach
                </div>
            </div>
        @endif

        <form action="{{ route('login.store') }}" method="POST"
              onsubmit="const btn = this.querySelector('[data-submit-btn]'); if (btn) { btn.disabled = true; btn.querySelector('[data-spinner]').classList.remove('hidden'); btn.querySelector('[data-label]').textContent = 'Entrando...'; }"
              class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-[#6B5F5A] mb-1">E-mail Cadastrado</label>
                <input type="email" name="email" value="{{ old('email') }}" placeholder="seuemail@exemplo.com.br" required class="w-full bg-[#F7F3EE] border border-[#E6DED6] rounded-md px-3.5 py-2.5 text-sm text-[#1C1412] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#7A1F3D]">
            </div>

            <div>
                <div class="flex items-center justify-between mb-1">
                    <label class="block text-xs font-semibold text-[#6B5F5A]">Sua Senha</label>
                    <a href="{{ route('password.request') }}" class="text-xs text-[#7A1F3D] hover:underline font-medium">Esqueceu?</a>
                </div>
                <input type="password" name="password" placeholder="••••••••" required class="w-full bg-[#F7F3EE] border border-[#E6DED6] rounded-md px-3.5 py-2.5 text-sm text-[#1C1412] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#7A1F3D]">
            </div>

            <div class="flex items-center gap-2 pt-1">
                <input type="checkbox" id="remember" name="remember" value="1" class="text-[#7A1F3D] rounded border-[#E6DED6]">
                <label for="remember" class="text-xs text-[#6B5F5A] cursor-pointer">Lembrar meus dados</label>
            </div>

            <button type="submit" data-submit-btn
                    class="w-full py-3 bg-[#7A1F3D] hover:bg-[#5E1730] disabled:opacity-70 disabled:cursor-wait text-white font-semibold text-sm rounded-lg shadow transition-colors flex items-center justify-center gap-2">
                <svg data-spinner class="hidden animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                <span data-label>Entrar no E-commerce</span>
            </button>
        </form>

        <div class="mt-6 pt-6 border-t border-[#E6DED6] text-center text-xs text-[#6B5F5A]">
            Ainda não tem conta?
            <a href="{{ route('register') }}" class="font-bold text-[#7A1F3D] hover:underline">
                Criar conta grátis
            </a>
        </div>
    </x-store.auth-card>
</x-layouts.app>
