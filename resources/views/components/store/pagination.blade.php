@props(['paginator' => null])

@if ($paginator && $paginator->hasPages())
    @php
        $currentPage = $paginator->currentPage();
        $lastPage = $paginator->lastPage();
        $start = max(1, $currentPage - 2);
        $end = min($lastPage, $currentPage + 2);
    @endphp

    <nav class="flex flex-wrap items-center justify-center gap-2 py-8" aria-label="Paginação do Catálogo">
        @if ($paginator->onFirstPage())
            <span class="px-3.5 py-2 rounded-md border border-[#E6DED6] bg-white/60 text-xs font-semibold text-[#6B5F5A]/50 cursor-not-allowed">
                &larr; Anterior
            </span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}"
               class="px-3.5 py-2 rounded-md border border-[#E6DED6] bg-white text-xs font-semibold text-[#6B5F5A] hover:bg-[#F7F3EE] hover:text-[#1C1412] transition-colors">
                &larr; Anterior
            </a>
        @endif

        @if ($start > 1)
            <a href="{{ $paginator->url(1) }}" class="w-9 h-9 rounded-md text-xs font-bold flex items-center justify-center bg-white border border-[#E6DED6] text-[#6B5F5A] hover:bg-[#F7F3EE] hover:text-[#1C1412] transition-all">1</a>
            @if ($start > 2)
                <span class="px-1 text-xs text-[#6B5F5A]">...</span>
            @endif
        @endif

        @for ($i = $start; $i <= $end; $i++)
            <a href="{{ $paginator->url($i) }}"
               class="w-9 h-9 rounded-md text-xs font-bold flex items-center justify-center transition-all {{ $i === $currentPage ? 'bg-[#7A1F3D] text-white shadow-sm' : 'bg-white border border-[#E6DED6] text-[#6B5F5A] hover:bg-[#F7F3EE] hover:text-[#1C1412]' }}">
                {{ $i }}
            </a>
        @endfor

        @if ($end < $lastPage)
            @if ($end < $lastPage - 1)
                <span class="px-1 text-xs text-[#6B5F5A]">...</span>
            @endif
            <a href="{{ $paginator->url($lastPage) }}" class="w-9 h-9 rounded-md text-xs font-bold flex items-center justify-center bg-white border border-[#E6DED6] text-[#6B5F5A] hover:bg-[#F7F3EE] hover:text-[#1C1412] transition-all">{{ $lastPage }}</a>
        @endif

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}"
               class="px-3.5 py-2 rounded-md border border-[#E6DED6] bg-white text-xs font-semibold text-[#6B5F5A] hover:bg-[#F7F3EE] hover:text-[#1C1412] transition-colors">
                Próxima &rarr;
            </a>
        @else
            <span class="px-3.5 py-2 rounded-md border border-[#E6DED6] bg-white/60 text-xs font-semibold text-[#6B5F5A]/50 cursor-not-allowed">
                Próxima &rarr;
            </span>
        @endif
    </nav>
@endif
