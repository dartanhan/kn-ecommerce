<?php

namespace App\Http\Controllers;

use App\Services\ShippingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class ShippingController extends Controller
{
    public function simulate(Request $request, ShippingService $shippingService): JsonResponse
    {
        $digits = $shippingService->normalizeCep((string) $request->query('cep', ''));

        if (strlen($digits) !== 8) {
            return response()->json([
                'message' => 'Informe um CEP válido com 8 dígitos.',
            ], 422);
        }

        $address = $this->lookupViaCep($digits);
        if (($address['erro'] ?? false) === true) {
            return response()->json([
                'message' => 'CEP não encontrado. Verifique os números digitados.',
            ], 404);
        }

        $destino = collect([
            $address['logradouro'] ?? null,
            $address['bairro'] ?? null,
            isset($address['localidade'], $address['uf']) ? "{$address['localidade']}/{$address['uf']}" : null,
        ])->filter()->implode(' - ');

        return response()->json([
            'cep' => substr($digits, 0, 5) . '-' . substr($digits, 5),
            'destino' => $destino !== '' ? $destino : ('CEP ' . substr($digits, 0, 5) . '-' . substr($digits, 5)),
            'address' => $address,
            'options' => $shippingService->optionsForCep($digits),
        ]);
    }

    private function lookupViaCep(string $digits): array
    {
        return Cache::remember("viacep_{$digits}", now()->addHours(24), function () use ($digits) {
            try {
                $response = Http::timeout(5)->get("https://viacep.com.br/ws/{$digits}/json/");
                if ($response->successful()) {
                    return $response->json() ?: [];
                }
            } catch (Throwable) {
                // Fallback silencioso: mesmo se o ViaCEP oscilar, as opções de frete por CEP continuam disponíveis.
            }

            return [];
        });
    }
}
