@php
    $initialToast = null;
    if (session('success')) {
        $initialToast = ['type' => 'success', 'title' => 'Tudo certo!', 'message' => session('success')];
    } elseif (session('error')) {
        $initialToast = ['type' => 'error', 'title' => 'Atenção', 'message' => session('error')];
    } elseif ($errors->any()) {
        $initialToast = ['type' => 'error', 'title' => 'Verifique os dados', 'message' => $errors->first()];
    }
@endphp

<div id="kn-toast-container"
     class="fixed top-5 right-5 z-50 flex flex-col gap-3 w-full max-w-sm pointer-events-none px-4 sm:px-0">
</div>

<script>
    window.knToast = function ({ type = 'success', title = '', message = '' }) {
        const container = document.getElementById('kn-toast-container');
        if (!container || !message) return;

        const styles = {
            success: {
                border: 'border-[#2F6B4F]',
                iconBg: 'bg-[#EAF2ED] text-[#2F6B4F]',
                bar: 'bg-[#2F6B4F]',
                icon: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/>',
                defaultTitle: 'Sucesso',
            },
            error: {
                border: 'border-[#A33B3B]',
                iconBg: 'bg-[#FDF2F2] text-[#A33B3B]',
                bar: 'bg-[#A33B3B]',
                icon: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>',
                defaultTitle: 'Atenção',
            },
            warning: {
                border: 'border-[#B0894D]',
                iconBg: 'bg-[#FFF6E5] text-[#9A6B16]',
                bar: 'bg-[#B0894D]',
                icon: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>',
                defaultTitle: 'Aviso',
            },
        };

        const cfg = styles[type] || styles.success;
        const el = document.createElement('div');
        el.className = `pointer-events-auto bg-white border-l-4 ${cfg.border} rounded-xl shadow-xl border border-[#E6DED6] overflow-hidden transform transition-all duration-300 translate-x-6 opacity-0`;

        el.innerHTML = `
            <div class="p-4 flex items-start gap-3">
                <div class="w-8 h-8 rounded-full ${cfg.iconBg} flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">${cfg.icon}</svg>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="text-xs font-bold text-[#1C1412]"></div>
                    <div class="text-xs text-[#6B5F5A] mt-0.5 leading-relaxed"></div>
                </div>
                <button type="button" aria-label="Fechar" class="text-[#6B5F5A] hover:text-[#1C1412] p-1 shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
            <div class="h-0.5 ${cfg.bar} opacity-70 transition-all duration-[4500ms] ease-linear w-full"></div>
        `;

        el.querySelector('.font-bold').textContent = title || cfg.defaultTitle;
        el.querySelector('.text-xs.text-\\[\\#6B5F5A\\]').textContent = message;

        const dismiss = () => {
            el.classList.add('translate-x-6', 'opacity-0');
            setTimeout(() => el.remove(), 250);
        };

        el.querySelector('button').addEventListener('click', dismiss);
        container.appendChild(el);

        requestAnimationFrame(() => {
            el.classList.remove('translate-x-6', 'opacity-0');
            const bar = el.lastElementChild;
            if (bar) {
                requestAnimationFrame(() => {
                    bar.style.width = '0%';
                });
            }
        });

        setTimeout(dismiss, 4500);
    };

    @if ($initialToast)
        document.addEventListener('DOMContentLoaded', () => {
            window.knToast(@json($initialToast));
        });
    @endif
</script>
