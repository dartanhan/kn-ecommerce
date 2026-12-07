<!DOCTYPE html>
<html lang="pt-BR" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'KN Cosméticos — E-commerce Profissional de Esmaltaria & Beleza' }}</title>
    <meta name="description" content="{{ $metaDescription ?? 'Loja oficial da KN Cosméticos. Géis construtores, esmaltes em gel, cabines UV/LED, pinças e produtos de alta performance para profissionais de beleza.' }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v=2">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=2">

    <!-- Google Fonts: Cormorant Garamond (Display) & Manrope (UI) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Styles & Scripts via Vite -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-[#F7F3EE] text-[#1C1412] antialiased min-h-screen flex flex-col font-sans selection:bg-[#7A1F3D] selection:text-white"
      x-data="{ mobileMenuOpen: false, searchOpen: false }">

    <!-- Top Announcement Bar -->
    <div class="bg-[#1C1412] text-[#F7F3EE] text-xs py-2 px-4 text-center tracking-wide font-medium flex items-center justify-center gap-2">
        <span class="inline-block w-1.5 h-1.5 rounded-full bg-[#B0894D]"></span>
        <span>KN Cosméticos &bull; Produtos profissionais para Esmalterias e Lash Designers</span>
        <span class="hidden md:inline text-[#6B5F5A]">&bull;</span>
        <span class="hidden md:inline text-[#B0894D] font-semibold">Envio Seguro para todo o Brasil</span>
    </div>

    <!-- Main Header -->
    <x-store.header />

    <!-- Search Modal Overlay -->
    <x-store.search-overlay />

    <!-- Main Page Content -->
    <main class="flex-grow">
        {{ $slot }}
    </main>

    <!-- Footer -->
    <x-store.footer />

    @livewireScripts
    <x-store.toast />
    <x-store.confirm-modal />
    <script>
        (function () {
            const spinnerSvg = '<svg class="animate-spin w-4 h-4 shrink-0 inline-block" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>';

            function applyButtonLoading(btn) {
                if (!btn || btn.dataset.knLoadingApplied === '1') return;
                btn.dataset.knLoadingApplied = '1';
                btn.dataset.knOriginalHtml = btn.innerHTML;
                btn.disabled = true;
                btn.classList.add('opacity-75', 'cursor-wait');

                const text = (btn.textContent || '').trim();
                const customLabel = btn.dataset.loadingText;

                if (text === '') {
                    btn.innerHTML = spinnerSvg;
                    return;
                }

                const label = customLabel || text;
                btn.innerHTML = `<span class="inline-flex items-center justify-center gap-2">${spinnerSvg}<span>${label}</span></span>`;
            }

            document.addEventListener('submit', function (e) {
                if (e.defaultPrevented) return;
                const form = e.target;
                if (!form || form.dataset.noLoading === '1') return;

                const btn = e.submitter || form.querySelector('button[type="submit"]:not([disabled])');
                applyButtonLoading(btn);
            });

            window.addEventListener('pageshow', function () {
                document.querySelectorAll('button[data-kn-loading-applied="1"]').forEach(function (btn) {
                    btn.disabled = false;
                    btn.classList.remove('opacity-75', 'cursor-wait');
                    if (btn.dataset.knOriginalHtml) {
                        btn.innerHTML = btn.dataset.knOriginalHtml;
                    }
                    delete btn.dataset.knLoadingApplied;
                });
            });
        })();
    </script>
</body>
</html>
