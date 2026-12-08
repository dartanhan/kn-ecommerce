<?php

return [
    /*
    | Quando true, a vitrine exibe somente produtos vindos do ERP (erp_produto_id preenchido).
    | Produtos de demonstração (mock/seeder) deixam de aparecer assim que o ERP é a fonte da verdade.
    */
    'erp_only' => (bool) env('CATALOG_ERP_ONLY', true),

    // Imagem neutra usada quando o produto não possui foto no ERP (nunca usar foto de outro produto).
    'placeholder_image' => '/images/placeholder-product.svg',

    'image' => [
        // Aprimoramento automático das fotos baixadas do ERP (requer extensão GD).
        'enhance' => (bool) env('CATALOG_IMAGE_ENHANCE', true),
        'size' => (int) env('CATALOG_IMAGE_SIZE', 1200),
        'quality' => (int) env('CATALOG_IMAGE_QUALITY', 88),
    ],
];
