<x-layouts.app title="Redefinir Senha — KN Cosméticos">
    <x-store.auth-card title="Criar Nova Senha" subtitle="Escolha uma senha segura com no mínimo 8 caracteres, letras e números">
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

        <form action="{{ route('password.update') }}" method="POST" novalidate class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div>
                <label class="block text-xs font-semibold text-[#6B5F5A] mb-1">E-mail Cadastrado</label>
                <input type="email" name="email" value="{{ old('email', $email) }}" placeholder="seuemail@exemplo.com.br" required class="w-full bg-[#F7F3EE] border border-[#E6DED6] rounded-md px-3.5 py-2.5 text-sm text-[#1C1412] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#7A1F3D]">
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#6B5F5A] mb-1">Nova Senha</label>
                <input type="password" name="password" placeholder="••••••••" minlength="8" required class="w-full bg-[#F7F3EE] border border-[#E6DED6] rounded-md px-3.5 py-2.5 text-sm text-[#1C1412] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#7A1F3D]">
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#6B5F5A] mb-1">Confirmar Nova Senha</label>
                <input type="password" name="password_confirmation" placeholder="••••••••" minlength="8" required class="w-full bg-[#F7F3EE] border border-[#E6DED6] rounded-md px-3.5 py-2.5 text-sm text-[#1C1412] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#7A1F3D]">
            </div>

            <x-store.recaptcha button-id="btn-reset-submit" />

            <button id="btn-reset-submit" type="submit" data-loading-text="Salvando..."
                    @disabled(config('services.recaptcha.site_key'))
                    class="w-full py-3 bg-[#7A1F3D] hover:bg-[#5E1730] text-white font-semibold text-sm rounded-lg shadow transition-colors flex items-center justify-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-[#7A1F3D]">
                Salvar Nova Senha
            </button>
        </form>

        <div class="mt-6 pt-6 border-t border-[#E6DED6] text-center text-xs text-[#6B5F5A]">
            <a href="{{ route('login') }}" class="font-bold text-[#7A1F3D] hover:underline">
                Voltar para o Login
            </a>
        </div>
    </x-store.auth-card>
</x-layouts.app>
