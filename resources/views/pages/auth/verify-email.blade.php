<x-layouts.app title="Confirmar E-mail — KN Cosméticos">
    <x-store.auth-card title="Confirme seu E-mail" subtitle="Para sua segurança, precisamos validar o endereço informado">
        @if (session('success'))
            <div class="mb-4 bg-[#EAF2ED] border border-[#B7D7C4] text-[#2F6B4F] rounded-lg p-3.5 text-xs font-medium">
                {{ session('success') }}
            </div>
        @endif

        <div class="space-y-4 text-xs sm:text-sm text-[#6B5F5A] leading-relaxed">
            <p>
                Enviamos um link de confirmação para <strong class="text-[#1C1412]">{{ auth()->user()->email }}</strong>.
                Clique no link recebido para ativar sua conta.
            </p>
            @if (app()->isLocal() && config('mail.default') === 'log')
                <p class="text-[11px] text-[#6B5F5A]">
                    Em ambiente local (<code>MAIL_MAILER=log</code>), o link de confirmação também é registrado em <code>storage/logs/laravel.log</code>.
                </p>
            @endif
        </div>

        <form method="POST" action="{{ route('verification.send') }}" class="mt-6">
            @csrf
            <button type="submit" class="w-full py-3 bg-[#7A1F3D] hover:bg-[#5E1730] text-white font-semibold text-sm rounded-lg shadow transition-colors">
                Reenviar E-mail de Confirmação
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="mt-3 text-center">
            @csrf
            <button type="submit" class="text-xs font-semibold text-[#6B5F5A] hover:text-[#1C1412] underline">
                Sair desta conta
            </button>
        </form>
    </x-store.auth-card>
</x-layouts.app>
