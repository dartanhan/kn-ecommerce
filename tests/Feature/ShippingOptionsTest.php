<?php

namespace Tests\Feature;

use App\Services\ShippingService;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class ShippingOptionsTest extends TestCase
{
    public function test_simulate_returns_local_motoboy_retirada_and_uber_for_local_cep(): void
    {
        Http::fake([
            'https://viacep.com.br/*' => Http::response([
                'cep' => '23550-075',
                'logradouro' => 'Rua Teste',
                'bairro' => 'Santa Cruz',
                'localidade' => 'Rio de Janeiro',
                'uf' => 'RJ',
            ]),
        ]);

        $res = $this->getJson('/frete/simular?cep=23550075')->assertOk();
        $codes = array_column($res->json('options'), 'code');

        $this->assertSame(['RETIRADA', 'MOTO UBER', 'MOTOBOY LOJA', 'ENTREGA_ECOMMERCE'], $codes);
        $this->assertStringContainsString('Rio de Janeiro/RJ', $res->json('destino'));
    }

    public function test_simulate_omits_motoboy_outside_local_cep_ranges(): void
    {
        Http::fake([
            'https://viacep.com.br/*' => Http::response([
                'cep' => '01418-100',
                'logradouro' => 'Alameda Santos',
                'bairro' => 'Cerqueira César',
                'localidade' => 'São Paulo',
                'uf' => 'SP',
            ]),
        ]);

        $res = $this->getJson('/frete/simular?cep=01418100')->assertOk();
        $codes = array_column($res->json('options'), 'code');

        $this->assertSame(['RETIRADA', 'MOTO UBER', 'ENTREGA_ECOMMERCE'], $codes);
    }

    public function test_simulate_rejects_invalid_cep(): void
    {
        $this->getJson('/frete/simular?cep=123')->assertStatus(422);
    }

    public function test_resolve_option_blocks_motoboy_for_out_of_zone_cep(): void
    {
        $this->expectException(RuntimeException::class);
        app(ShippingService::class)->resolveOption('01418100', 'MOTOBOY LOJA');
    }
}
