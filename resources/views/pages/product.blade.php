<x-layouts.app :title="$product['name'] . ' — KN Cosméticos'">
    <div class="kn-container py-6">
        
        <!-- Breadcrumbs -->
        @php
            $categoryUrl = !empty($product['category_slug'])
                ? route('category.show', $product['category_slug'])
                : route('catalog.index');
        @endphp
        <x-store.breadcrumb :items="[
            'Produtos' => route('catalog.index'), 
            $product['category_name'] => $categoryUrl,
            $product['name'] => ''
        ]" />

        <!-- Product PDP Layout (2 Columns Desktop / 1 Column Mobile) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 mt-4 items-start">
            
            <!-- Left Column: Gallery (5 cols on lg) -->
            <div class="lg:col-span-6 xl:col-span-6">
                <x-store.product-gallery :images="$product['gallery'] ?? [$product['image']]" :productName="$product['name']" />
            </div>

            <!-- Right Column: Purchase Information (6 cols on lg) -->
            <div class="lg:col-span-6 xl:col-span-6 space-y-6">
                
                <div>
                    <!-- Category & SKU Line -->
                    <div class="flex items-center justify-between text-xs text-[#6B5F5A] mb-2">
                        <a href="{{ $categoryUrl }}" class="font-bold uppercase tracking-wider text-[#B0894D] hover:underline">
                            {{ $product['category_name'] }}@if(!empty($product['subcategory'])) &bull; {{ $product['subcategory'] }}@endif
                        </a>
                        <span class="font-mono">SKU: {{ $product['sku'] }}</span>
                    </div>

                    <!-- Title -->
                    <h1 class="font-display text-2xl sm:text-3xl lg:text-4xl font-semibold text-[#1C1412] leading-tight">
                        {{ $product['name'] }}
                    </h1>
                </div>

                <!-- Price & Stock Status -->
                <div class="p-4 bg-white rounded-lg border border-[#E6DED6] kn-card-shadow flex items-center justify-between">
                    <div>
                        <div class="text-xs text-[#6B5F5A]">Preço Unitário de Venda (B2C)</div>
                        <x-store.price :value="$product['price']" size="xl" class="mt-1" />
                    </div>
                    <div>
                        <x-store.stock-badge :stock="$product['stock']" />
                    </div>
                </div>

                <!-- Variant Picker -->
                @if(!empty($product['variants']))
                    <div class="pt-2">
                        <x-store.variant-picker :variants="$product['variants']" />
                    </div>
                @endif

                <!-- Quantity & CTAs -->
                <form method="POST" action="{{ route('cart.add') }}" class="pt-2 space-y-3">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product['id'] }}">
                    @php $defaultVariant = collect($product['variants'])->firstWhere('available', true) ?? ($product['variants'][0] ?? null); @endphp
                    @if(!empty($defaultVariant['id']))
                        <input type="hidden" name="variant_id" value="{{ $defaultVariant['id'] }}">
                    @endif
                    <div class="flex items-center gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-[#6B5F5A] mb-1">Quantidade</label>
                            <x-store.qty-stepper :value="1" :max="$product['stock'] > 0 ? $product['stock'] : 1" />
                        </div>
                        <div class="flex-1 pt-5">
                            <x-store.add-to-cart-button type="submit" :disabled="$product['stock'] <= 0" label="Adicionar à Sacola" />
                        </div>
                    </div>

                    <a href="{{ route('checkout.index') }}" 
                       class="w-full py-3 bg-transparent hover:bg-[#F7F3EE] text-[#1C1412] border border-[#1C1412] rounded-lg font-semibold text-sm flex items-center justify-center transition-colors">
                        Ir para o Checkout
                    </a>
                </form>

                <!-- Simular Frete & Prazo -->
                <div class="pt-4 border-t border-[#E6DED6]"
                     x-data="{
                        cep: '',
                        loading: false,
                        error: '',
                        result: null,
                        formatCep() {
                            const d = (this.cep || '').replace(/\D/g, '').slice(0, 8);
                            this.cep = d.length > 5 ? d.slice(0, 5) + '-' + d.slice(5) : d;
                        },
                        async calcular() {
                            const digits = (this.cep || '').replace(/\D/g, '');
                            this.error = '';
                            this.result = null;
                            if (digits.length !== 8) {
                                this.error = 'Informe um CEP válido com 8 dígitos.';
                                return;
                            }
                            this.loading = true;
                            try {
                                const res = await fetch(`{{ route('shipping.simulate') }}?cep=${encodeURIComponent(digits)}`);
                                const data = await res.json();
                                if (!res.ok) {
                                    this.error = data.message || 'CEP não encontrado. Verifique os números digitados.';
                                } else {
                                    this.result = {
                                        destino: data.destino,
                                        options: data.options || []
                                    };
                                }
                            } catch (e) {
                                this.error = 'Não foi possível consultar o CEP agora. Tente novamente.';
                            } finally {
                                this.loading = false;
                            }
                        }
                     }">
                    <div class="flex items-center justify-between text-xs text-[#6B5F5A] mb-2">
                        <span class="font-bold text-[#1C1412]">Simular Frete & Prazo</span>
                        <span class="text-[#B0894D]">Cálculo definitivo no checkout</span>
                    </div>
                    <div class="flex gap-2 items-center">
                        <input type="text" x-model="cep" @input="formatCep()" @keydown.enter.prevent="calcular()"
                               placeholder="Digite seu CEP" maxlength="9" inputmode="numeric"
                               class="w-40 bg-white border border-[#E6DED6] rounded px-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-[#7A1F3D]">
                        <button type="button" @click="calcular()" :disabled="loading"
                                class="px-4 py-2 bg-[#F7F3EE] hover:bg-[#EFE8E1] border border-[#E6DED6] text-xs font-semibold text-[#1C1412] rounded transition-colors inline-flex items-center gap-1.5 disabled:opacity-60">
                            <svg x-show="loading" style="display: none;" class="animate-spin h-3.5 w-3.5 text-[#7A1F3D]" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                            <span x-text="loading ? 'Calculando...' : 'Calcular'">Calcular</span>
                        </button>
                    </div>
                    <p x-show="error" x-text="error" style="display: none;" class="mt-2 text-xs text-[#A33B3B] font-medium"></p>
                    <div x-show="result" style="display: none;" class="mt-3 p-3 rounded-lg bg-[#F7F3EE] border border-[#E6DED6] text-xs space-y-2">
                        <div class="text-[#6B5F5A] font-medium" x-text="result?.destino"></div>
                        <div class="divide-y divide-[#E6DED6] border-t border-[#E6DED6]">
                            <template x-for="opt in (result?.options || [])" :key="opt.code">
                                <div class="py-2 flex items-start justify-between gap-3">
                                    <div>
                                        <div class="font-semibold text-[#1C1412]" x-text="opt.label"></div>
                                        <div class="text-[11px] text-[#6B5F5A]" x-text="`${opt.description} • ${opt.eta}`"></div>
                                    </div>
                                    <span class="font-bold whitespace-nowrap"
                                          :class="Number(opt.price) === 0 ? 'text-[#2F6B4F]' : 'text-[#7A1F3D]'"
                                          x-text="opt.price_label || (Number(opt.price) === 0 ? 'A combinar' : 'R$ ' + Number(opt.price).toFixed(2).replace('.', ','))"></span>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- Description -->
                <div class="pt-4 border-t border-[#E6DED6]">
                    <h3 class="font-display font-semibold text-lg text-[#1C1412] mb-2">Descrição do Produto</h3>
                    <p class="text-sm text-[#6B5F5A] leading-relaxed">
                        {{ $product['description'] }}
                    </p>
                </div>

                <!-- Technical Specifications -->
                @if(!empty($product['specifications']))
                    <div class="pt-4 border-t border-[#E6DED6]">
                        <h3 class="font-display font-semibold text-lg text-[#1C1412] mb-3">Especificações Técnicas</h3>
                        <div class="bg-white rounded-lg border border-[#E6DED6] overflow-hidden text-xs">
                            <dl class="divide-y divide-[#E6DED6]">
                                @foreach($product['specifications'] as $key => $val)
                                    <div class="px-4 py-2.5 flex justify-between {{ $loop->even ? 'bg-[#F7F3EE]/50' : 'bg-white' }}">
                                        <dt class="font-semibold text-[#6B5F5A]">{{ $key }}</dt>
                                        <dd class="text-[#1C1412] font-medium text-right">{{ $val }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        </div>
                    </div>
                @endif

            </div>
        </div>

        <!-- Related Products Section -->
        <x-store.related-products :products="$relatedProducts" />

    </div>
</x-layouts.app>
