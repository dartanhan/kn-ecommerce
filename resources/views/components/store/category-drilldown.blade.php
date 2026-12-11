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
    $initialOpenSub = ($activeCat !== '' && $activeSub !== '') ? ($activeCat . '|' . $activeSub) : '';
@endphp

<nav aria-label="Categorias"
     class="text-sm select-none"
     x-data="{
        openCat: @js($activeCat),
        openSub: @js($initialOpenSub),
        activeCat: @js($activeCat),
        activeSub: @js($activeSub),
        activeFam: @js($activeFam),
        isCatOpen(slug) { return this.openCat === slug; },
        isSubOpen(key) { return this.openSub === key; },
        toggleCat(slug) {
            if (this.openCat === slug) {
                this.openCat = '';
                this.openSub = '';
            } else {
                this.openCat = slug;
                this.openSub = '';
            }
        },
        toggleSub(key) {
            this.openSub = (this.openSub === key) ? '' : key;
        },
        pick(url, cat, sub, fam, hasChildren = false) {
            this.activeCat = cat;
            this.activeSub = sub;
            this.activeFam = fam;
            this.openCat = cat || '';
            this.openSub = (cat && sub && hasChildren) ? (cat + '|' + sub) : '';

            if (window.knCatalogFilter) {
                window.knCatalogFilter(url);
            } else {
                window.location.href = url;
            }
        }
     }">

    {{-- Botão voltar para todas quando algum nível estiver ativo --}}
    <a href="{{ $link([]) }}"
       x-show="activeCat !== '' || activeSub !== '' || activeFam !== ''"
       @if($activeCat === '' && $activeSub === '' && $activeFam === '') style="display: none;" @endif
       @click.prevent="pick('{{ $link([]) }}', '', '', '', false)"
       class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#7A1F3D] hover:underline mb-2.5">
        <span>&larr;</span> Todas as categorias
    </a>

    <ul class="space-y-1">
        @foreach($tree as $cat)
            @php
                $catSlug = $cat['slug'];
                $hasSubs = !empty($cat['subcategories']);
                $catUrl = $link(['categoria' => $catSlug]);
            @endphp
            <li>
                <div :style="activeCat === '{{ $catSlug }}' ? 'background:#EFE8E1; border-left:3px solid #7A1F3D;' : ''"
                     class="flex items-center justify-between rounded-r-md transition-colors hover:bg-[#F7F3EE]">
                    @if($hasSubs)
                        <button type="button"
                                @click.prevent="toggleCat('{{ $catSlug }}')"
                                aria-label="Expandir {{ $cat['name'] }}"
                                class="p-2 text-[#6B5F5A] hover:text-[#7A1F3D] flex-shrink-0 cursor-pointer">
                            {{-- Seta direita (fechado) --}}
                            <svg x-show="!isCatOpen('{{ $catSlug }}')" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                            </svg>
                            {{-- Seta baixo (aberto) --}}
                            <svg x-show="isCatOpen('{{ $catSlug }}')" @if($activeCat !== $catSlug) style="display: none;" @endif class="w-3.5 h-3.5 text-[#7A1F3D]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                    @else
                        <span class="w-7 flex-shrink-0"></span>
                    @endif

                    <a href="{{ $catUrl }}"
                       @click.prevent="pick('{{ $catUrl }}', '{{ $catSlug }}', '', '', {{ $hasSubs ? 'true' : 'false' }})"
                       :style="activeCat === '{{ $catSlug }}' ? 'color:#7A1F3D; font-weight:700;' : ''"
                       class="flex-1 flex items-center justify-between py-2 pr-2 min-w-0 text-[#4A3F3A] hover:text-[#1C1412]">
                        <span class="truncate">{{ $cat['name'] }}</span>
                        <span class="text-xs text-[#6B5F5A] ml-2 flex-shrink-0">({{ $cat['product_count'] }})</span>
                    </a>
                </div>

                @if($hasSubs)
                    <ul x-show="isCatOpen('{{ $catSlug }}')"
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 -translate-y-1"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        x-transition:leave="transition ease-in duration-150"
                        x-transition:leave-start="opacity-100 translate-y-0"
                        x-transition:leave-end="opacity-0 -translate-y-1"
                        @if($activeCat !== $catSlug) style="display: none;" @endif
                        style="margin-left: 0.9rem; padding-left: 0.6rem; border-left: 2px solid #E6DED6;"
                        class="space-y-0.5 my-1">
                        @foreach($cat['subcategories'] as $sub)
                            @php
                                $subVal = $sub['value'];
                                $subLower = mb_strtolower($subVal);
                                $subKey = $catSlug . '|' . $subLower;
                                $hasFams = !empty($sub['families']);
                                $subUrl = $link(['categoria' => $catSlug, 'subcategoria' => $subVal]);
                            @endphp
                            <li>
                                <div :style="(activeCat === '{{ $catSlug }}' && activeSub === @js($subLower)) ? 'background:#F7F3EE; border-left:3px solid #B0894D;' : ''"
                                     class="flex items-center justify-between rounded-r-md transition-colors hover:bg-[#F7F3EE]/70">
                                    @if($hasFams)
                                        <button type="button"
                                                @click.prevent="toggleSub(@js($subKey))"
                                                aria-label="Expandir {{ $sub['label'] }}"
                                                class="p-1.5 text-[#6B5F5A] hover:text-[#7A1F3D] flex-shrink-0 cursor-pointer">
                                            <svg x-show="!isSubOpen(@js($subKey))" class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                                            </svg>
                                            <svg x-show="isSubOpen(@js($subKey))" @if($activeCat !== $catSlug || $activeSub !== $subLower) style="display: none;" @endif class="w-3 h-3 text-[#7A1F3D]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/>
                                            </svg>
                                        </button>
                                    @else
                                        <span class="w-6 flex-shrink-0"></span>
                                    @endif

                                    <a href="{{ $subUrl }}"
                                       @click.prevent="pick(@js($subUrl), '{{ $catSlug }}', @js($subLower), '', {{ $hasFams ? 'true' : 'false' }})"
                                       :style="(activeCat === '{{ $catSlug }}' && activeSub === @js($subLower)) ? 'color:#7A1F3D; font-weight:700;' : ''"
                                       class="flex-1 flex items-center justify-between py-1.5 pr-2 min-w-0 text-[13px] text-[#5F534E] hover:text-[#1C1412]">
                                        <span class="truncate">{{ $sub['label'] }}</span>
                                        <span class="text-xs text-[#6B5F5A] ml-2 flex-shrink-0">({{ $sub['product_count'] }})</span>
                                    </a>
                                </div>

                                @if($hasFams)
                                    <ul x-show="isSubOpen(@js($subKey))"
                                        x-transition:enter="transition ease-out duration-200"
                                        x-transition:enter-start="opacity-0 -translate-y-1"
                                        x-transition:enter-end="opacity-100 translate-y-0"
                                        x-transition:leave="transition ease-in duration-150"
                                        x-transition:leave-start="opacity-100 translate-y-0"
                                        x-transition:leave-end="opacity-0 -translate-y-1"
                                        @if($activeCat !== $catSlug || $activeSub !== $subLower) style="display: none;" @endif
                                        style="margin-left: 1.35rem; padding-left: 0.65rem; border-left: 2px solid rgba(176, 137, 77, 0.5);"
                                        class="space-y-0.5 my-1 py-1 bg-[#FAF7F3] rounded-r">
                                        @foreach($sub['families'] as $fam)
                                            @php
                                                $famVal = $fam['value'];
                                                $famLower = mb_strtolower($famVal);
                                                $famUrl = $link(['categoria' => $catSlug, 'subcategoria' => $subVal, 'familia' => $famVal]);
                                            @endphp
                                            <li>
                                                <a href="{{ $famUrl }}"
                                                   @click.prevent="pick(@js($famUrl), '{{ $catSlug }}', @js($subLower), @js($famLower), true)"
                                                   :style="(activeCat === '{{ $catSlug }}' && activeSub === @js($subLower) && activeFam === @js($famLower)) ? 'background:rgba(122,31,61,0.12); color:#7A1F3D; font-weight:700;' : ''"
                                                   class="flex items-center justify-between py-1 px-2 rounded text-xs text-[#6B5F5A] hover:text-[#1C1412] hover:bg-white transition-colors">
                                                    <span class="flex items-center gap-1.5 min-w-0">
                                                        <span class="w-1.5 h-1.5 rounded-full flex-shrink-0"
                                                              :style="(activeCat === '{{ $catSlug }}' && activeSub === @js($subLower) && activeFam === @js($famLower)) ? 'background:#7A1F3D' : 'background:#B0894D'"></span>
                                                        <span class="truncate">{{ $fam['label'] }}</span>
                                                    </span>
                                                    <span class="text-[11px] ml-2 flex-shrink-0">({{ $fam['product_count'] }})</span>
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

@once
    <script>
        window.knCatalogFilter = async function (url) {
            const box = document.getElementById('catalog-results');
            if (!box) {
                window.location.href = url;
                return;
            }
            box.style.opacity = '0.5';
            try {
                const fetchUrl = new URL(url, window.location.origin);
                fetchUrl.searchParams.set('partial', '1');
                const res = await fetch(fetchUrl.toString(), {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (!res.ok) throw new Error('HTTP ' + res.status);
                const html = await res.text();
                box.innerHTML = html;

                const wrapper = box.querySelector('[data-total-count]');
                const counter = document.getElementById('catalog-total-count');
                if (wrapper && counter) {
                    counter.textContent = wrapper.getAttribute('data-total-count');
                }
                window.history.pushState({}, '', url);
            } catch (e) {
                window.location.href = url;
            } finally {
                box.style.opacity = '1';
            }
        };
    </script>
@endonce
