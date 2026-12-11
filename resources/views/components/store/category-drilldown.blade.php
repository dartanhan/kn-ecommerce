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
    $initialOpenSubs = ($activeCat !== '' && $activeSub !== '') ? [$activeCat . '|' . $activeSub] : [];
@endphp

<nav aria-label="Categorias"
     class="text-sm"
     x-data="{
        openCats: @json($activeCat !== '' ? [$activeCat] : []),
        openSubs: @json($initialOpenSubs),
        activeCat: @js($activeCat),
        activeSub: @js($activeSub),
        activeFam: @js($activeFam),
        isCatOpen(slug) { return this.openCats.includes(slug); },
        isSubOpen(key) { return this.openSubs.includes(key); },
        toggleCat(slug) {
            if (this.isCatOpen(slug)) {
                this.openCats = this.openCats.filter(s => s !== slug);
            } else {
                this.openCats.push(slug);
            }
        },
        toggleSub(key) {
            if (this.isSubOpen(key)) {
                this.openSubs = this.openSubs.filter(s => s !== key);
            } else {
                this.openSubs.push(key);
            }
        },
        pick(url, cat, sub, fam, hasChildren = false) {
            this.activeCat = cat;
            this.activeSub = sub;
            this.activeFam = fam;
            if (cat && !this.isCatOpen(cat)) this.openCats.push(cat);
            if (cat && sub && hasChildren && !this.isSubOpen(cat + '|' + sub)) {
                this.openSubs.push(cat + '|' + sub);
            }
            if (window.knCatalogFilter) {
                window.knCatalogFilter(url);
            } else {
                window.location.href = url;
            }
        }
     }">

    <a href="{{ $link([]) }}"
       x-show="activeCat !== '' || activeSub !== '' || activeFam !== ''"
       @if($activeCat === '' && $activeSub === '' && $activeFam === '') style="display: none;" @endif
       @click.prevent="pick('{{ $link([]) }}', '', '', '')"
       class="inline-flex items-center gap-1 text-xs font-semibold text-[#7A1F3D] hover:underline mb-2">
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
                <div :class="activeCat === '{{ $catSlug }}' ? 'bg-[#EFE8E1]/80 border-l-2 border-[#7A1F3D]' : 'hover:bg-[#F7F3EE]/80'"
                     class="flex items-center justify-between rounded-r transition-colors">
                    @if($hasSubs)
                        <button type="button"
                                @click.prevent="toggleCat('{{ $catSlug }}')"
                                aria-label="Expandir {{ $cat['name'] }}"
                                class="p-1.5 text-[#6B5F5A] hover:text-[#7A1F3D] flex-shrink-0">
                            <svg class="w-3.5 h-3.5 transition-transform duration-200"
                                 :style="isCatOpen('{{ $catSlug }}') ? 'transform: rotate(90deg); color: #7A1F3D;' : 'transform: rotate(0deg);'"
                                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                            </svg>
                        </button>
                    @else
                        <span class="w-6 flex-shrink-0"></span>
                    @endif

                    <a href="{{ $catUrl }}"
                       @click.prevent="pick('{{ $catUrl }}', '{{ $catSlug }}', '', '', {{ $hasSubs ? 'true' : 'false' }})"
                       :class="activeCat === '{{ $catSlug }}' ? 'text-[#7A1F3D] font-bold' : 'text-[#1C1412]/80 font-medium hover:text-[#1C1412]'"
                       class="flex-1 flex items-center justify-between py-1.5 pr-2 min-w-0">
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
                        class="ml-3.5 pl-2.5 border-l-2 border-[#E6DED6] space-y-0.5 my-1">
                        @foreach($cat['subcategories'] as $sub)
                            @php
                                $subVal = $sub['value'];
                                $subLower = mb_strtolower($subVal);
                                $subKey = $catSlug . '|' . $subLower;
                                $hasFams = !empty($sub['families']);
                                $subUrl = $link(['categoria' => $catSlug, 'subcategoria' => $subVal]);
                            @endphp
                            <li>
                                <div :class="activeCat === '{{ $catSlug }}' && activeSub === @js($subLower) ? 'bg-[#F7F3EE] border-l-2 border-[#B0894D]' : 'hover:bg-[#F7F3EE]/60'"
                                     class="flex items-center justify-between rounded-r transition-colors">
                                    @if($hasFams)
                                        <button type="button"
                                                @click.prevent="toggleSub(@js($subKey))"
                                                aria-label="Expandir {{ $sub['label'] }}"
                                                class="p-1 text-[#6B5F5A] hover:text-[#7A1F3D] flex-shrink-0">
                                            <svg class="w-3 h-3 transition-transform duration-200"
                                                 :style="isSubOpen(@js($subKey)) ? 'transform: rotate(90deg); color: #7A1F3D;' : 'transform: rotate(0deg);'"
                                                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                                            </svg>
                                        </button>
                                    @else
                                        <span class="w-5 flex-shrink-0"></span>
                                    @endif

                                    <a href="{{ $subUrl }}"
                                       @click.prevent="pick(@js($subUrl), '{{ $catSlug }}', @js($subLower), '', {{ $hasFams ? 'true' : 'false' }})"
                                       :class="activeCat === '{{ $catSlug }}' && activeSub === @js($subLower) ? 'text-[#7A1F3D] font-bold' : 'text-[#6B5F5A] hover:text-[#1C1412]'"
                                       class="flex-1 flex items-center justify-between py-1 pr-2 min-w-0 text-[13px]">
                                        <span class="truncate">{{ $sub['label'] }}</span>
                                        <span class="text-xs ml-2 flex-shrink-0">({{ $sub['product_count'] }})</span>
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
                                        style="margin-left: 1.35rem; padding-left: 0.65rem; border-left: 2px solid rgba(176, 137, 77, 0.45);"
                                        class="space-y-0.5 my-1 py-0.5 bg-[#FAF7F3]/80 rounded-r">
                                        @foreach($sub['families'] as $fam)
                                            @php
                                                $famVal = $fam['value'];
                                                $famLower = mb_strtolower($famVal);
                                                $famUrl = $link(['categoria' => $catSlug, 'subcategoria' => $subVal, 'familia' => $famVal]);
                                            @endphp
                                            <li>
                                                <a href="{{ $famUrl }}"
                                                   @click.prevent="pick(@js($famUrl), '{{ $catSlug }}', @js($subLower), @js($famLower), false)"
                                                   :class="activeCat === '{{ $catSlug }}' && activeSub === @js($subLower) && activeFam === @js($famLower) ? 'bg-[#7A1F3D]/10 text-[#7A1F3D] font-bold' : 'text-[#6B5F5A] hover:text-[#1C1412] hover:bg-white/70'"
                                                   class="flex items-center justify-between py-1 px-2 rounded text-xs transition-colors">
                                                    <span class="flex items-center gap-1.5 min-w-0">
                                                        <span class="w-1.5 h-1.5 rounded-full flex-shrink-0"
                                                              :style="activeCat === '{{ $catSlug }}' && activeSub === @js($subLower) && activeFam === @js($famLower) ? 'background:#7A1F3D' : 'background:#B0894D'"></span>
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
