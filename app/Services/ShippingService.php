<?php

namespace App\Services;

use RuntimeException;

class ShippingService
{
    public function normalizeCep(string $cep): string
    {
        return preg_replace('/\D/', '', $cep) ?? '';
    }

    /**
     * Retorna as opções de entrega disponíveis para o CEP informado.
     *
     * @return array<int, array{code:string,label:string,description:string,eta:string,price:float}>
     */
    public function optionsForCep(string $cep): array
    {
        $digits = $this->normalizeCep($cep);
        $storeHint = (string) config('shipping.store_hint', 'Loja Física');

        $options = [
            [
                'code' => 'RETIRADA',
                'label' => 'Retirar na Loja',
                'description' => "Retire pessoalmente ({$storeHint})",
                'eta' => 'Pronto no mesmo dia',
                'price' => 0.0,
                'price_label' => 'Sem custo',
            ],
        ];

        if (strlen($digits) === 8 && $digits >= '20000000' && $digits <= '28999999') {
            $options[] = [
                'code' => 'MOTO UBER',
                'label' => 'Uber Moto / App (Cliente solicita)',
                'description' => 'Separação na loja; você solicita o Uber Moto após confirmação',
                'eta' => 'Retirada após confirmação',
                'price' => 0.0,
                'price_label' => 'Por conta do cliente',
            ];
        }

        $zone = $this->matchMotoboyZone($digits);
        if ($zone !== null) {
            $zonePrice = (float) $zone['price'];
            $options[] = [
                'code' => 'MOTOBOY LOJA',
                'label' => 'Motoboy da Loja',
                'description' => "Taxa a combinar conforme região/distância — {$zone['label']} (paga à parte na entrega)",
                'eta' => (string) $zone['eta'],
                'price' => $zonePrice,
                'price_label' => $zonePrice > 0 ? 'R$ ' . number_format($zonePrice, 2, ',', '.') : 'A combinar',
            ];
        }

        $national = config('shipping.national');
        $nationalPrice = (float) ($national['price'] ?? 18.50);
        $options[] = [
            'code' => (string) ($national['code'] ?? 'ENTREGA_ECOMMERCE'),
            'label' => (string) ($national['label'] ?? 'Sedex Expresso'),
            'description' => (string) ($national['description'] ?? 'Envio nacional'),
            'eta' => (string) ($national['eta'] ?? '2 a 5 dias úteis'),
            'price' => $nationalPrice,
            'price_label' => $nationalPrice > 0 ? 'R$ ' . number_format($nationalPrice, 2, ',', '.') : 'A combinar',
        ];

        return $options;
    }

    /** @return array{code:string,label:string,description:string,eta:string,price:float} */
    public function resolveOption(string $cep, string $deliveryType): array
    {
        $type = strtoupper(trim($deliveryType));

        foreach ($this->optionsForCep($cep) as $option) {
            if ($option['code'] === $type) {
                return $option;
            }
        }

        throw new RuntimeException('Modalidade de entrega indisponível para o CEP informado.');
    }

    private function matchMotoboyZone(string $digits): ?array
    {
        if (strlen($digits) !== 8) {
            return null;
        }

        foreach (config('shipping.motoboy_zones', []) as $zone) {
            $from = $this->normalizeCep((string) ($zone['from'] ?? ''));
            $to = $this->normalizeCep((string) ($zone['to'] ?? ''));

            if (strlen($from) === 8 && strlen($to) === 8 && $digits >= $from && $digits <= $to) {
                return $zone;
            }
        }

        return null;
    }
}
