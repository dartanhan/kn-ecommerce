# Plano de Integração Bidirecional — KN E-commerce ↔ KN ERP

> Documento técnico de arquitetura e implementação para integrar o storefront **KN Cosméticos** (`kn-ecommerce`, Laravel 13 / PHP 8.4) ao **KN ERP** (`erp`, Laravel 12 / PHP 8.4) via API REST.

---

## 1. Diagnóstico Real dos Dois Sistemas

### 1.1 Estado atual do E-commerce (`kn-ecommerce`)
- **Stack**: Laravel 13 (`PHP ^8.4`), Livewire 3, Vite + Tailwind CSS v4, SQLite (`database/database.sqlite`).
- **Catálogo atual**: 100% em memória via [`app/Services/MockCatalogService.php`](../app/Services/MockCatalogService.php), consumido por `HomeController`, `CatalogController`, `ProductController`, `CartController`, `CheckoutController` e `OrderController`.
- **Assets atuais**: 5 fotos editoriais curadas em `public/images/products/` (`builder-gel.jpg`, `cabine-led-uv.jpg`, `esmalte-gel-vinho.jpg`, `pinca-cilios-ouro.jpg`, `prep-primer.jpg`) e 5 categorias principais na vitrine (`esmalte-gel`, `alongamento-gel`, `equipamentos`, `extensao-cilios`, `preparadores`).

### 1.2 Estado atual do KN ERP (`../erp`)
Após inspeção direta do repositório do ERP:
- **Autenticação existente (`routes/api.php`)**:
  - As rotas do **KN Finance** (`/api/v1/finance/...`) utilizam **sessão web compartilhada** (`middleware(['web', EnsureKnFinanceUserIsActive::class, 'permission:KN Finance,visualizar'])`), pois rodam autenticadas dentro do próprio domínio do ERP.
  - **Ainda não existem rotas de API para o E-commerce** (`/api/v1/ecommerce/...`). Como o `kn-ecommerce` é uma aplicação independente, a autenticação deve ser **stateless via Bearer Token de máquina** (middleware dedicado validando `Authorization: Bearer <ERP_ECOMMERCE_TOKEN>` com `hash_equals`, sem depender de sessão/cookie).
- **Modelagem de Catálogo no ERP**:
  - **Categorias/Taxonomia**: `App\Models\Taxonomia\TaxonomiaNo` (`tabela taxonomia_nos`), com hierarquia `pai_id`, `nivel` (`categoria`, `subcategoria`, `familia`), `nome`, `slug`, `ativo`, `ordem`.
  - **Produtos**: `App\Models\Produto` (`nome`, `sku`, `gtin`, `descricao`, `tem_variacoes`, `ativo`, `valor_produto`, `categoria_id`, `subcategoria_id`, `familia_id`, além de dados fiscais `ncm`, `cest`, `origem`, `cfop_id`).
  - **Variações e Estoque**: `App\Models\ProdutoVariacao` (`tabela produto_variacoes`) concentra `sku`, `gtin`, `preco_varejo`, `preco_atacado`, `estoque`, `ativo`, `valor_produto`.
  - **Fotos**: `App\Models\ProdutoImagem` (`tabela produto_imagens`) com `produto_id`, `produto_variacao_id`, `path`, `ordem`, `is_principal` e URL via `Storage::url($this->path)`.
- **Fluxo de Venda e Baixa de Estoque no PDV do ERP**:
  - A tabela `vendas` (`App\Models\Venda`) já possui campos prontos para vendas online: `is_online`, `tipo_entrega`, `notificado_pdv`, `reserva_estoque_ate`, `pagamento_metodo`, `operadora_financeira`, `pagseguro_transaction_id`, `qr_code_pix`, `pagamento_url`, `codigo`, `codigo_origem`, `status`, `subtotal`, `desconto`, `total`, `cliente_id`.
  - Os itens são gravados em `VendaItem` (`venda_itens`) com `produto_id`, `variacao_id`, `quantidade`, `preco_unitario`, `tipo_preco`, `subtotal` e campos fiscais (`ncm`, `cfop`, `icms_csosn`, `icms_cst`, `icms_aliquota`).
  - A baixa de estoque oficial ocorre em `App\Services\StockService::registrarMovimentacao()`, que usa **lock pessimista** (`ProdutoVariacao::where('id', $variacaoId)->lockForUpdate()->firstOrFail()`), atualiza `variacao->estoque` e registra histórico auditável em `estoque_movimentacoes` (`tipo = 'VENDA'`, `quantidade` negativa, `estoque_anterior`, `estoque_posterior`, `origem_type`, `origem_id`).

---

## 2. Estratégia para Fotos Atuais e Categorias Principais

**Recomendação: Arquitetura Híbrida (Curadoria da Vitrine + Dados Autoritativos do ERP).**

| Elemento | Fonte da Verdade | Regra de Sincronização |
| :--- | :--- | :--- |
| **5 Categorias Principais (Vitrine)** | **E-commerce (Curado)** | Manter as 5 categorias principais atuais (`esmalte-gel`, `alongamento-gel`, `equipamentos`, `extensao-cilios`, `preparadores`) com suas fotos editoriais e descrições. Criar tabela de **de-para** mapeando `erp_taxonomia_no_id` → `store_category_id`. Categorias do ERP sem mapeamento ficam pendentes/ocultas até associação. |
| **Fotos dos Produtos** | **Híbrida (`Manual > ERP > Categoria`)** | Produtos com foto curada manualmente recebem flag `lock_image = true` e **não são sobrescritos** pelo sync. Para os demais, o e-commerce baixa as fotos de `produto_imagens` do ERP para `storage/app/public/products/` (com hash para evitar re-download). Se o ERP não tiver foto, usa a foto da categoria principal como fallback. |
| **Preço, Estoque, SKU e Ativo** | **ERP (Autoritativo)** | Sempre sincronizados a partir de `produtos` e `produto_variacoes` do ERP. |
| **Nome e Descrição** | **ERP com Override (`lock_copy`)** | Puxa do ERP por padrão; se o texto comercial for editado no e-commerce (`lock_copy = true`), o sync preserva. |

---

## 3. Contratos de API a Criar no KN ERP (`routes/api.php`)

Grupo protegido por middleware de token de serviço (`auth.ecommerce`, header `Authorization: Bearer {ERP_ECOMMERCE_TOKEN}`):

### 3.1 Leitura de Catálogo e Estoque (ERP → E-commerce)
1. `GET /api/v1/ecommerce/categorias`
   - Retorna árvore de `taxonomia_nos` ativos (`id`, `pai_id`, `nivel`, `nome`, `slug`, `ordem`).
2. `GET /api/v1/ecommerce/produtos?updated_since=ISO8601&page=1&per_page=50`
   - Retorna produtos ativos com `variacoes` (`id`, `sku`, `gtin`, `preco_varejo`, `preco_atacado`, `estoque`, `ativo`) e `imagens` (`id`, `produto_variacao_id`, `url`, `ordem`, `is_principal`).
3. `GET /api/v1/ecommerce/estoque?skus=SKU1,SKU2`
   - Endpoint leve para checagem de disponibilidade em tempo real no carrinho/checkout antes de fechar o pedido.

### 3.2 Registro de Venda e Baixa de Estoque (E-commerce → ERP)
4. `POST /api/v1/ecommerce/vendas`
   - **Idempotência obrigatória**: chave `codigo_origem` (ex.: `ECOM-2026-000145`). Se já existir `Venda` com o mesmo `codigo_origem`, retorna a venda existente sem duplicar nem baixar estoque duas vezes.
   - **Execução transacional (`DB::transaction`)**:
     1. Localiza ou cria `Cliente` por CPF/CNPJ ou e-mail/telefone.
     2. Cria `Venda` com `is_online = true`, `notificado_pdv = false`, `tipo_entrega`, `pagamento_metodo`, `operadora_financeira`, `pagseguro_transaction_id` (se aplicável), `status` (`pago` ou `aguardando_pagamento`).
     3. Para cada item: cria `VendaItem` herdando dados fiscais de `Produto`/`ProdutoVariacao` e chama `StockService::registrarMovimentacao($produtoId, $variacaoId, -$quantidade, 'VENDA', Venda::class, $venda->id, $precoUnitario)` com `lockForUpdate()`.
     4. Se algum item não tiver estoque suficiente, faz rollback da transação e retorna `409 Conflict` com os SKUs indisponíveis.
     5. Registra `VendaPagamento` correspondente (mantendo compatibilidade total com relatórios do ERP e conciliação no **KN Finance**).
5. `POST /api/v1/ecommerce/vendas/{codigo_origem}/cancelar`
   - Aciona `VendaCancelamentoService` / `StockService::registrarMovimentacao(..., tipo: 'CANCELAMENTO')` de forma idempotente, devolvendo os itens ao estoque.

### 3.3 Sincronização Reversa de Estoque (PDV → E-commerce)
Quando uma venda ocorre no **PDV físico**, o estoque no ERP diminui imediatamente. Para evitar venda duplicada no site:
- **Curto prazo (simples e robusto)**: Job agendado no `kn-ecommerce` rodando a cada **2–5 minutos** consultando `GET /api/v1/ecommerce/produtos?updated_since=...` ou `GET /api/v1/ecommerce/estoque`.
- **Evolução recomendada**: Após `StockService::registrarMovimentacao()` no ERP, disparar um Job assíncrono (`NotifyEcommerceStockChanged`) para um webhook no e-commerce (`POST /api/webhooks/erp/estoque`) assinado com HMAC.

---

## 4. Fases de Implementação

1. **Fase 1 — Endpoints no KN ERP (`../erp`)**
   - Criar middleware `VerifyEcommerceApiToken` e variável `ERP_ECOMMERCE_TOKEN` no `.env`.
   - Criar `EcommerceCatalogController` (`categorias`, `produtos`, `estoque`) e `EcommerceVendaController` (`store`, `cancelar`) reutilizando `StockService`.
   - Cobrir com Feature Tests no ERP (idempotência de venda, concorrência/estoque insuficiente, baixa e estorno).
2. **Fase 2 — Banco de Dados e Repositório no E-commerce (`kn-ecommerce`)**
   - Criar migrations: `categories`, `category_erp_mappings`, `products`, `product_variants`, `product_images`, `orders`, `order_items`, `erp_sync_logs`.
   - Substituir `MockCatalogService` por `CatalogService` lendo do banco (mantendo os mesmos contratos usados nas views Blade).
   - Criar Seeder inicial preservando as 5 categorias e fotos curadas com `lock_image = true`.
3. **Fase 3 — Cliente HTTP, Commands e Fila de Imagens (`kn-ecommerce`)**
   - Criar `App\Services\Erp\ErpClient` (`Http::baseUrl()->withToken()->retry(3, 500)`).
   - Criar Commands `erp:sync-categories`, `erp:sync-products`, `erp:sync-stock` e Job `DownloadErpProductImageJob`.
4. **Fase 4 — Checkout conectado ao ERP (`kn-ecommerce`)**
   - No fechamento do pedido: validar estoque em tempo real (`GET /estoque`), processar pagamento e enviar pedido (`POST /vendas`) com fila de reenvio em caso de indisponibilidade temporária.
