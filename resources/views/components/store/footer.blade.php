<footer class="bg-white border-t border-[#E6DED6] pt-16 pb-12 mt-16 text-[#6B5F5A]">
    <div class="kn-container">
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-10 pb-12 border-b border-[#E6DED6]">
            
            <!-- Col 1: Brand & Bio -->
            <div class="lg:col-span-2 space-y-4">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2 group">
                    <div class="w-10 h-10 rounded-lg bg-[#7A1F3D] text-white flex items-center justify-center font-display font-semibold text-2xl">
                        KN
                    </div>
                    <div class="flex flex-col">
                        <span class="font-display font-bold text-xl text-[#1C1412] tracking-tight">
                            COSMÉTICOS
                        </span>
                        <span class="text-[9px] text-[#B0894D] uppercase tracking-[0.2em] font-semibold">
                            Esmaltaria & Beleza
                        </span>
                    </div>
                </a>
                
                <p class="text-xs sm:text-sm text-[#6B5F5A] leading-relaxed max-w-sm">
                    Sua distribuidora especializada em extensão de cílios e embelezamento do olhar, com linha completa de alto rendimento para lash designers, nail designers e manicures.
                </p>

                <div class="text-xs text-[#6B5F5A] space-y-1">
                    <div>Atendimento: seg a sex das 08h às 18h</div>
                </div>
            </div>

            <!-- Col 2: Categorias -->
            <div class="space-y-3">
                <h4 class="font-display font-semibold text-base text-[#1C1412]">Categorias</h4>
                <ul class="space-y-2 text-xs sm:text-sm">
                    @foreach(\App\Services\CatalogService::getCategories() as $cat)
                        <li>
                            <a href="{{ route('category.show', $cat['slug']) }}" class="hover:text-[#7A1F3D] transition-colors">
                                {{ $cat['name'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            <!-- Col 3: Institucional -->
            <div class="space-y-3">
                <h4 class="font-display font-semibold text-base text-[#1C1412]">Institucional</h4>
                <ul class="space-y-2 text-xs sm:text-sm">
                    <li><a href="{{ route('home') }}" class="hover:text-[#7A1F3D] transition-colors">Sobre a KN Cosméticos</a></li>
                    <li><a href="{{ route('catalog.index') }}" class="hover:text-[#7A1F3D] transition-colors">Catálogo de Produtos</a></li>
                    <li><a href="{{ route('order.tracking') }}" class="hover:text-[#7A1F3D] transition-colors">Acompanhar Pedido</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-[#7A1F3D] transition-colors">Área do Cliente</a></li>
                </ul>
            </div>

            <!-- Col 4: Atendimento & Ajuda -->
            <div class="space-y-3">
                <h4 class="font-display font-semibold text-base text-[#1C1412]">Atendimento</h4>
                <ul class="space-y-3 text-xs sm:text-sm">
                    <li class="flex items-start gap-2.5">
                        <svg class="w-4 h-4 text-[#7A1F3D] shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                        <div>
                            <span class="block text-xs text-[#6B5F5A]">E-mail de Contato:</span>
                            <a href="mailto:contato@kncosmeticos.com" class="font-semibold text-[#1C1412] hover:text-[#7A1F3D] transition-colors">contato@kncosmeticos.com</a>
                        </div>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <svg class="w-4 h-4 text-[#7A1F3D] shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                        </svg>
                        <div>
                            <span class="block text-xs text-[#6B5F5A]">WhatsApp / Telefone:</span>
                            <a href="tel:+5521970002569" class="font-semibold text-[#1C1412] hover:text-[#7A1F3D] transition-colors">(21) 97000-2569</a>
                        </div>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <svg class="w-4 h-4 text-[#7A1F3D] shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <div>
                            <span class="block text-xs text-[#6B5F5A]">Localização:</span>
                            <span class="text-[#1C1412]">Rio de Janeiro - RJ</span>
                        </div>
                    </li>
                </ul>
            </div>

        </div>

        <!-- Footer Bottom: Copyright -->
        <div class="pt-8 flex items-center justify-center text-center text-xs text-[#6B5F5A]">
            <div>
                &copy; {{ date('Y') }} KN Cosméticos LTDA. Todos os direitos reservados.
            </div>
        </div>

    </div>
</footer>
