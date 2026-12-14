<script>
    window.knCheckoutForm = function () {
        return {
            step: 1,
            cepLoading: false,
            cepFilled: {{ old('cep', auth()->user()?->address_zip ?? '') !== '' ? 'true' : 'false' }},
            paymentMethod: @js(old('payment_method', 'pix')),
            deliveryType: @js(old('delivery_type', 'ENTREGA_ECOMMERCE')),
            shippingOptions: @json(app(\App\Services\ShippingService::class)->optionsForCep(old('cep', auth()->user()?->address_zip ?? ''))),
            cep: @js(old('cep', auth()->user()?->address_zip ?? '')),
            rua: @js(old('rua', auth()->user()?->address_street ?? '')),
            bairro: @js(old('bairro', auth()->user()?->address_neighborhood ?? '')),
            cidade: @js(old('cidade', auth()->user()?->address_city ?? '')),
            uf: @js(old('uf', auth()->user()?->address_state ?? '')),
            selectShipping(code) {
                this.deliveryType = code;
                const opt = this.shippingOptions.find(o => o.code === code) || this.shippingOptions[this.shippingOptions.length - 1];
                if (opt) {
                    window.dispatchEvent(new CustomEvent('shipping-changed', { detail: opt }));
                }
            },
            init() {
                this.selectShipping(this.deliveryType);
            },
            async lookupCep() {
                const digits = (this.cep || '').replace(/\D/g, '').slice(0, 8);
                this.cep = digits.length > 5 ? digits.slice(0, 5) + '-' + digits.slice(5) : digits;
                if (digits.length !== 8) return;
                this.cepLoading = true;
                try {
                    const res = await fetch(@js(route('shipping.simulate')) + '?cep=' + encodeURIComponent(digits));
                    if (res.ok) {
                        const data = await res.json();
                        if (data.address && !data.address.erro) {
                            this.rua = data.address.logradouro || this.rua;
                            this.bairro = data.address.bairro || this.bairro;
                            this.cidade = data.address.localidade || this.cidade;
                            this.uf = data.address.uf || this.uf;
                            this.cepFilled = true;
                        }
                        if (Array.isArray(data.options) && data.options.length) {
                            this.shippingOptions = data.options;
                            const exists = this.shippingOptions.some(o => o.code === this.deliveryType);
                            this.selectShipping(exists ? this.deliveryType : this.shippingOptions[this.shippingOptions.length - 1].code);
                        }
                    }
                } finally {
                    this.cepLoading = false;
                }
            }
        };
    };
</script>

<form method="POST" action="{{ route('checkout.store') }}" novalidate
      x-data="knCheckoutForm()"
      class="space-y-8">
    @csrf
    <input type="hidden" name="payment_method" :value="paymentMethod">
    <input type="hidden" name="delivery_type" :value="deliveryType">

    @if (session('error'))
        <div class="bg-[#FDF2F2] border border-[#F5C2C2] text-[#A33B3B] rounded-lg p-4 text-xs font-medium">
            {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="bg-[#FDF2F2] border border-[#F5C2C2] text-[#A33B3B] rounded-lg p-4 text-xs space-y-1">
            @foreach ($errors->all() as $err)
                <div>• {{ $err }}</div>
            @endforeach
        </div>
    @endif

    <!-- Progress Indicator -->
    <div class="flex items-center justify-between pb-6 border-b border-[#E6DED6]">
        <div class="flex items-center gap-3">
            <span class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs"
                  :class="step >= 1 ? 'bg-[#7A1F3D] text-white shadow' : 'bg-[#E6DED6] text-[#6B5F5A]'">
                1
            </span>
            <span class="text-sm font-semibold" :class="step >= 1 ? 'text-[#1C1412]' : 'text-[#6B5F5A]'">
                Identificação & Entrega
            </span>
        </div>

        <div class="w-12 h-0.5 bg-[#E6DED6]"></div>

        <div class="flex items-center gap-3">
            <span class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs"
                  :class="step >= 2 ? 'bg-[#7A1F3D] text-white shadow' : 'bg-[#E6DED6] text-[#6B5F5A]'">
                2
            </span>
            <span class="text-sm font-semibold" :class="step >= 2 ? 'text-[#1C1412]' : 'text-[#6B5F5A]'">
                Pagamento (Visual)
            </span>
        </div>
    </div>

    <!-- Step 1: Identificação e Entrega -->
    <div x-show="step === 1" class="space-y-6">
        
        <!-- Identificação -->
        <div class="bg-white rounded-lg border border-[#E6DED6] p-6 kn-card-shadow">
            <h3 class="font-display font-semibold text-lg text-[#1C1412] mb-4 flex items-center gap-2">
                <span class="text-[#B0894D]">01.</span>
                <span>Dados de Identificação</span>
            </h3>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-[#6B5F5A] mb-1">E-mail para envio de nota e rastreio *</label>
                    <input type="email" name="customer_email" required value="{{ old('customer_email', auth()->user()?->email ?? 'mariana.silveira@exemplo.com.br') }}" class="w-full bg-[#F7F3EE] border border-[#E6DED6] rounded-md px-3.5 py-2 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#7A1F3D]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#6B5F5A] mb-1">Nome e Sobrenome *</label>
                    <input type="text" name="customer_name" required value="{{ old('customer_name', auth()->user()?->name ?? 'Mariana Silveira') }}" class="w-full bg-[#F7F3EE] border border-[#E6DED6] rounded-md px-3.5 py-2 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#7A1F3D]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#6B5F5A] mb-1">CPF / CNPJ *</label>
                    <input type="text" name="customer_document" required value="{{ old('customer_document', auth()->user()?->document ?? '') }}" placeholder="000.000.000-00" class="w-full bg-[#F7F3EE] border border-[#E6DED6] rounded-md px-3.5 py-2 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#7A1F3D]">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-[#6B5F5A] mb-1">Telefone / WhatsApp *</label>
                    <input type="tel" name="customer_phone" required value="{{ old('customer_phone', auth()->user()?->phone ?? '') }}" placeholder="(21) 99999-9999" class="w-full bg-[#F7F3EE] border border-[#E6DED6] rounded-md px-3.5 py-2 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#7A1F3D]">
                </div>
            </div>
        </div>

        <!-- Endereço de Entrega -->
        <div class="bg-white rounded-lg border border-[#E6DED6] p-6 kn-card-shadow">
            <h3 class="font-display font-semibold text-lg text-[#1C1412] mb-4 flex items-center gap-2">
                <span class="text-[#B0894D]">02.</span>
                <span>Endereço de Entrega</span>
            </h3>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#6B5F5A] mb-1">CEP *</label>
                    <div class="relative">
                        <input type="text" name="cep" required maxlength="9" x-model="cep" @input="lookupCep()" class="w-full bg-[#F7F3EE] border border-[#E6DED6] rounded-md px-3.5 py-2 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#7A1F3D]">
                        <span x-show="!cepLoading && cepFilled" class="absolute inset-y-0 right-3 flex items-center text-xs text-[#2F6B4F] font-bold">✓</span>
                    </div>
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-[#6B5F5A] mb-1">Logradouro / Rua *</label>
                    <input type="text" name="rua" required x-model="rua" class="w-full bg-[#F7F3EE] border border-[#E6DED6] rounded-md px-3.5 py-2 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#7A1F3D]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#6B5F5A] mb-1">Número *</label>
                    <input type="text" name="numero" required value="{{ old('numero', auth()->user()?->address_number ?? '') }}" placeholder="Ex: 1200" class="w-full bg-[#F7F3EE] border border-[#E6DED6] rounded-md px-3.5 py-2 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#7A1F3D]">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-[#6B5F5A] mb-1">Bairro *</label>
                    <input type="text" name="bairro" required x-model="bairro" class="w-full bg-[#F7F3EE] border border-[#E6DED6] rounded-md px-3.5 py-2 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#7A1F3D]">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-[#6B5F5A] mb-1">Cidade *</label>
                    <input type="text" name="cidade" required x-model="cidade" class="w-full bg-[#F7F3EE] border border-[#E6DED6] rounded-md px-3.5 py-2 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#7A1F3D]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#6B5F5A] mb-1">Estado (UF) *</label>
                    <input type="text" name="uf" required maxlength="4" x-model="uf" class="w-full bg-[#F7F3EE] border border-[#E6DED6] rounded-md px-3.5 py-2 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#7A1F3D]">
                </div>
                <div class="sm:col-span-3">
                    <label class="block text-xs font-semibold text-[#6B5F5A] mb-1">Observações / Ponto de Referência</label>
                    <input type="text" name="observacoes" value="{{ old('observacoes', auth()->user()?->address_complement ?? '') }}" maxlength="500" placeholder="Ex: Apto 82, casa dos fundos, próximo ao mercado..." class="w-full bg-[#F7F3EE] border border-[#E6DED6] rounded-md px-3.5 py-2 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#7A1F3D]">
                </div>
            </div>

            <!-- Opções de Envio por CEP -->
            <div class="mt-6 pt-4 border-t border-[#F7F3EE]">
                <div class="flex items-center justify-between mb-3">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-[#B0894D]">Opção de Envio</h4>
                    <span x-show="cepLoading" style="display: none;" class="text-xs text-[#7A1F3D] font-semibold inline-flex items-center gap-1.5">
                        <svg class="animate-spin h-3.5 w-3.5" viewBox="0 0 24 24" fill="none">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        Calculando opções...
                    </span>
                </div>
                <div class="space-y-2.5">
                    <template x-for="opt in shippingOptions" :key="opt.code">
                        <label @click="selectShipping(opt.code)"
                               :class="deliveryType === opt.code ? 'border-2 border-[#7A1F3D] bg-[#F7F3EE]/60' : 'border border-[#E6DED6] bg-white hover:border-[#B0894D]'"
                               class="flex items-center justify-between p-3.5 rounded-lg cursor-pointer transition-colors">
                            <div class="flex items-center gap-3">
                                <input type="radio" name="shipping_radio" :value="opt.code" :checked="deliveryType === opt.code"
                                       class="text-[#7A1F3D] focus:ring-[#7A1F3D]">
                                <div>
                                    <div class="text-sm font-semibold text-[#1C1412]" x-text="opt.label"></div>
                                    <div class="text-xs text-[#6B5F5A]" x-text="`${opt.description} • ${opt.eta}`"></div>
                                </div>
                            </div>
                            <span class="text-sm font-bold whitespace-nowrap"
                                  :class="Number(opt.price) === 0 ? 'text-[#2F6B4F]' : 'text-[#1C1412]'"
                                  x-text="opt.price_label || (Number(opt.price) === 0 ? 'A combinar' : 'R$ ' + Number(opt.price).toFixed(2).replace('.', ','))"></span>
                        </label>
                    </template>
                </div>
            </div>
        </div>

        <button type="button" 
                @click="step = 2; window.scrollTo({ top: 0, behavior: 'smooth' })"
                class="w-full py-4 bg-[#7A1F3D] hover:bg-[#5E1730] text-white font-semibold text-sm rounded-lg flex items-center justify-center gap-2 shadow-md transition-colors">
            <span>Continuar para o Pagamento</span>
            <span>&rarr;</span>
        </button>
    </div>

    <!-- Step 2: Pagamento Visual (Protótipo) -->
    <div x-show="step === 2" class="space-y-6" style="display: none;">
        
        <div class="bg-[#FFF9F2] border border-[#EFE0C9] rounded-lg p-4 text-xs text-[#6B5F5A] flex items-center gap-3">
            <span class="text-xl">ℹ️</span>
            <div>
                <strong class="font-bold text-[#1C1412]">Protótipo Visual:</strong> Esta é uma simulação da tela de pagamento da Etapa 02. Nenhuma transação financeira real será executada nesta etapa.
            </div>
        </div>

        <div class="bg-white rounded-lg border border-[#E6DED6] p-6 kn-card-shadow" x-data="{ paymentProvider: @js(old('payment_provider', 'infinitepay')) }">
            <h3 class="font-display font-semibold text-lg text-[#1C1412] mb-2 flex items-center gap-2">
                <span class="text-[#B0894D]">03.</span>
                <span>Pagamento dos Produtos</span>
            </h3>
            <p class="text-xs text-[#6B5F5A] mb-4">
                O link de pagamento cobra <strong class="text-[#1C1412]">somente o valor dos produtos</strong>. Qualquer taxa de entrega (Motoboy da Loja ou Uber Moto) é combinada/paga à parte.
            </p>

            <input type="hidden" name="payment_provider" :value="paymentProvider">

            <label class="block text-xs font-semibold text-[#6B5F5A] mb-2">Escolha a operadora de pagamento</label>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-5">
                <button type="button"
                        @click="paymentProvider = 'infinitepay'"
                        class="p-4 rounded-lg border-2 text-left transition-all"
                        :class="paymentProvider === 'infinitepay' ? 'border-[#7A1F3D] bg-[#F7F3EE]' : 'border-[#E6DED6] hover:border-[#B0894D]'">
                    <div class="font-bold text-sm text-[#1C1412] flex items-center justify-between">
                        <span>InfinitePay</span>
                        <span class="text-[10px] px-2 py-0.5 rounded-full bg-[#EAF2ED] text-[#2F6B4F] font-semibold">Recomendado</span>
                    </div>
                    <div class="text-[11px] text-[#6B5F5A] mt-1">Pague com PIX ou Cartão no checkout seguro InfinitePay.</div>
                </button>

                <button type="button"
                        @click="paymentProvider = 'mercadopago'"
                        class="p-4 rounded-lg border-2 text-left transition-all"
                        :class="paymentProvider === 'mercadopago' ? 'border-[#7A1F3D] bg-[#F7F3EE]' : 'border-[#E6DED6] hover:border-[#B0894D]'">
                    <div class="font-bold text-sm text-[#1C1412]">MercadoPago</div>
                    <div class="text-[11px] text-[#6B5F5A] mt-1">Pague com PIX, Cartão ou saldo MercadoPago.</div>
                </button>
            </div>

            <label class="block text-xs font-semibold text-[#6B5F5A] mb-2">Como prefere pagar?</label>
            <!-- Payment Methods Toggle -->
            <div class="grid grid-cols-2 gap-3 mb-5">
                <button type="button" 
                        @click="paymentMethod = 'pix'"
                        class="p-4 rounded-lg border-2 text-center transition-all"
                        :class="paymentMethod === 'pix' ? 'border-[#7A1F3D] bg-[#F7F3EE]' : 'border-[#E6DED6] hover:border-[#B0894D]'">
                    <div class="font-bold text-sm text-[#1C1412] flex items-center justify-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#2F6B4F]"></span>
                        <span>PIX</span>
                    </div>
                    <div class="text-[11px] text-[#6B5F5A] mt-1">Aprovação imediata</div>
                </button>

                <button type="button" 
                        @click="paymentMethod = 'card'"
                        class="p-4 rounded-lg border-2 text-center transition-all"
                        :class="paymentMethod === 'card' ? 'border-[#7A1F3D] bg-[#F7F3EE]' : 'border-[#E6DED6] hover:border-[#B0894D]'">
                    <div class="font-bold text-sm text-[#1C1412] flex items-center justify-center gap-1.5">
                        <span>Cartão de Crédito</span>
                    </div>
                    <div class="text-[11px] text-[#6B5F5A] mt-1">Parcelamento na operadora</div>
                </button>
            </div>

            <div class="p-4 bg-[#F7F3EE] rounded-lg border border-[#E6DED6] text-xs text-[#6B5F5A] leading-relaxed">
                Ao clicar em <strong class="text-[#1C1412]">Finalizar Pedido</strong>, seu pedido será reservado no nosso sistema e o link oficial de pagamento da operadora escolhida será exibido imediatamente.
            </div>
        </div>

        <div class="flex items-center gap-4">
            <button type="button" 
                    @click="step = 1" 
                    class="py-3.5 px-6 border border-[#E6DED6] bg-white hover:bg-[#F7F3EE] text-[#6B5F5A] font-semibold text-sm rounded-lg transition-colors">
                &larr; Voltar
            </button>
            <button type="submit" 
               class="flex-1 py-3.5 bg-[#7A1F3D] hover:bg-[#5E1730] text-white font-semibold text-sm rounded-lg flex items-center justify-center gap-2 shadow-md transition-colors">
                <span>Finalizar Pedido</span>
                <span>&rarr;</span>
            </button>
        </div>
    </div>
</form>
