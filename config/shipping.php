<?php

return [
    'store_hint' => env('SHIPPING_STORE_HINT', 'Zona Oeste - Rio de Janeiro/RJ'),

    'national' => [
        'code' => 'ENTREGA_ECOMMERCE',
        'label' => 'Sedex Expresso',
        'description' => 'Envio nacional',
        'eta' => '2 a 5 dias úteis',
        'price' => (float) env('SHIPPING_NATIONAL_RATE', 18.50),
    ],

    /*
    | Faixas de CEP atendidas pelo Motoboy próprio da loja.
    | Os valores podem ser ajustados conforme bairro/distância da loja.
    */
    'motoboy_zones' => [
        [
            'from' => '23000000',
            'to' => '23799999',
            'label' => 'Zona Oeste RJ (região da loja)',
            'eta' => 'Combinado via WhatsApp',
            'price' => 0.00,
        ],
        [
            'from' => '20000000',
            'to' => '22999999',
            'label' => 'Rio de Janeiro (demais bairros)',
            'eta' => 'Combinado via WhatsApp',
            'price' => 0.00,
        ],
    ],
];
