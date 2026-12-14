<x-layouts.app title="Recuperar Senha — KN Cosméticos">
    <x-store.auth-card title="Recuperação de Senha" subtitle="Informe seu e-mail cadastrado para receber o link de redefinição">
        @if (session('status'))
            <div class="mb-4 flex items-start gap-2.5 bg-[#F2FBF5] border border-[#B7E4C7] text-[#1E6B3A] rounded-lg p-3.5 text-xs leading-relaxed">
                <svg class="w-4 h-4 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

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

        <form action="{{ route('password.email') }}" method="POST" novalidate class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-[#6B5F5A] mb-1">E-mail Cadastrado</label>
                <input type="email" name="email" value="{{ old('email') }}" placeholder="seuemail@exemplo.com.br" required class="w-full bg-[#F7F3EE] border border-[#E6DED6] rounded-md px-3.5 py-2.5 text-sm text-[#1C1412] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#7A1F3D]">
            </div>

            <x-store.recaptcha button-id="btn-forgot-submit" />

            <button id="btn-forgot-submit" type="submit" data-loading-text="Enviando..."
                    @disabled(config('services.recaptcha.site_key'))
                    class="w-full py-3 bg-[#7A1F3D] hover:bg-[#5E1730] text-white font-semibold text-sm rounded-lg shadow transition-colors flex items-center justify-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-[#7A1F3D]">
                Enviar Link de Redefinição
            </button>
        </form>

        <div class="mt-6 pt-6 border-t border-[#E6DED6] text-center text-xs text-[#6B5F5A]">
            Lembrou da senha? 
            <a href="{{ route('login') }}" class="font-bold text-[#7A1F3D] hover:underline">
                Voltar para o Login
            </a>
        </div>
    </x-store.auth-card>
</x-layouts.app>
