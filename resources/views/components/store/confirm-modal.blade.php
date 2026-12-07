<div id="kn-confirm-modal"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-[#1C1412]/60 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl border border-[#E6DED6] shadow-2xl max-w-md w-full p-6 text-center space-y-4">
        <div class="w-12 h-12 rounded-full bg-[#FDF2F2] text-[#A33B3B] flex items-center justify-center mx-auto">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </div>
        <div>
            <h3 id="kn-confirm-title" class="font-display text-xl font-semibold text-[#1C1412]">Confirmar ação</h3>
            <p id="kn-confirm-message" class="text-xs sm:text-sm text-[#6B5F5A] mt-1.5 leading-relaxed"></p>
        </div>
        <div class="flex items-center justify-center gap-3 pt-2">
            <button type="button" id="kn-confirm-cancel"
                    class="px-5 py-2.5 rounded-lg border border-[#E6DED6] bg-white hover:bg-[#F7F3EE] text-xs font-semibold text-[#6B5F5A] transition-colors">
                Cancelar
            </button>
            <button type="button" id="kn-confirm-ok"
                    class="px-5 py-2.5 rounded-lg bg-[#A33B3B] hover:bg-[#822B2B] text-white text-xs font-semibold shadow transition-colors">
                Confirmar
            </button>
        </div>
    </div>
</div>

<script>
    window.knConfirmForm = function (form, { title = 'Confirmar ação', message = 'Tem certeza que deseja continuar?', confirmText = 'Confirmar', confirmClass = 'bg-[#A33B3B] hover:bg-[#822B2B]' } = {}) {
        const modal = document.getElementById('kn-confirm-modal');
        const titleEl = document.getElementById('kn-confirm-title');
        const msgEl = document.getElementById('kn-confirm-message');
        const cancelBtn = document.getElementById('kn-confirm-cancel');
        const okBtn = document.getElementById('kn-confirm-ok');

        if (!modal) return true;

        titleEl.textContent = title;
        msgEl.textContent = message;
        okBtn.textContent = confirmText;
        okBtn.className = `px-5 py-2.5 rounded-lg text-white text-xs font-semibold shadow transition-colors cursor-pointer ${confirmClass}`;
        modal.classList.remove('hidden');
        modal.classList.add('flex');

        const close = () => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        };

        cancelBtn.onclick = close;
        modal.onclick = (e) => {
            if (e.target === modal) close();
        };
        okBtn.onclick = () => {
            okBtn.disabled = true;
            okBtn.classList.add('opacity-75', 'cursor-wait');
            okBtn.textContent = 'Processando...';
            form.submit();
        };

        return false;
    };
</script>
