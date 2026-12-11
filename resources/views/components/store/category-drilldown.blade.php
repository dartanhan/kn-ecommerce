@props(['filters' => []])

@php
    $tree = \App\Services\CatalogService::getCategoryTree();
    $keep = request()->only(['q', 'ordenar', 'preco_min', 'preco_max']);
    $link = fn (array $params) => route('catalog.index', array_filter(
        array_merge($keep, $params),
        fn ($v) => $v !== null && $v !== ''
    ));

    $activeCat = (string) ($filters['category'] ?? '');
    $activeSub = mb_strtolower((string) ($filters['subcategory'] ?? ''));
    $activeFam = mb_strtolower((string) ($filters['family'] ?? ''));
    $anyActive = $activeCat !== '' || $activeSub !== '' || $activeFam !== '';
@endphp

<nav aria-label="Categorias" class="text-sm">
    @if($anyActive)
        <a href="{{ $link([]) }}" class="inline-flex items-center gap-1 text-xs font-semibold text-[#7A1F3D] hover:underline mb-2">
            <span>&larr;</span> Todas as categorias
        </a>
    @endif

    <ul class="space-y-0.5">
        @foreach($tree as $cat)
            @php $catActive = $activeCat === $cat['slug']; @endphp
            <li>
                <a href="{{ $link(['categoria' => $cat['slug']]) }}"
                   class="flex items-center justify-between py-1.5 px-1 rounded {{ $catActive ? 'text-[#7A1F3D] font-bold' : 'text-[#6B5F5A] hover:text-[#1C1412]' }}">
                    <span class="flex items-center gap-1.5 min-w-0">
                        @if(!empty($cat['subcategories']))
                            <svg class="w-3 h-3 flex-shrink-0 transition-transform {{ $catActive ? 'rotate-90' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M9 5l7 7-7 7"/></svg>
                        @else
                            <span class="w-3 flex-shrink-0"></span>
                        @endif
                        <span class="truncate">{{ $cat['name'] }}</span>
                    </span>
                    <span class="text-xs text-[#6B5F5A] ml-2 flex-shrink-0">({{ $cat['product_count'] }})</span>
                </a>

                @if($catActive && !empty($cat['subcategories']))
                    <ul class="ml-4 pl-2 border-l border-[#E6DED6] space-y-0.5 mb-1">
                        @foreach($cat['subcategories'] as $sub)
                            @php $subActive = $activeSub === mb_strtolower($sub['value']); @endphp
                            <li>
                                <a href="{{ $link(['categoria' => $cat['slug'], 'subcategoria' => $sub['value']]) }}"
                                   class="flex items-center justify-between py-1 px-1 rounded {{ $subActive ? 'text-[#7A1F3D] font-bold' : 'text-[#6B5F5A] hover:text-[#1C1412]' }}">
                                    <span class="flex items-center gap-1.5 min-w-0">
                                        @if(!empty($sub['families']))
                                            <svg class="w-2.5 h-2.5 flex-shrink-0 transition-transform {{ $subActive ? 'rotate-90' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M9 5l7 7-7 7"/></svg>
                                        @else
                                            <span class="w-2.5 flex-shrink-0"></span>
                                        @endif
                                        <span class="truncate">{{ $sub['label'] }}</span>
                                    </span>
                                    <span class="text-xs ml-2 flex-shrink-0">({{ $sub['product_count'] }})</span>
                                </a>

                                @if($subActive && !empty($sub['families']))
                                    <ul class="ml-4 pl-2 border-l border-[#E6DED6] space-y-0.5 mb-1">
                                        @foreach($sub['families'] as $fam)
                                            @php $famActive = $activeFam === mb_strtolower($fam['value']); @endphp
                                            <li>
                                                <a href="{{ $link(['categoria' => $cat['slug'], 'subcategoria' => $sub['value'], 'familia' => $fam['value']]) }}"
                                                   class="flex items-center justify-between py-1 px-1 rounded text-[13px] {{ $famActive ? 'text-[#7A1F3D] font-bold' : 'text-[#6B5F5A] hover:text-[#1C1412]' }}">
                                                    <span class="truncate">{{ $fam['label'] }}</span>
                                                    <span class="text-xs ml-2 flex-shrink-0">({{ $fam['product_count'] }})</span>
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </li>
        @endforeach
    </ul>
</nav>
