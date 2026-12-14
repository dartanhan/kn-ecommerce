<?php

namespace App\Services\Erp;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ErpClient
{
    private string $baseUrl;
    private string $token;
    private int $timeout;

    public function __construct(?string $baseUrl = null, ?string $token = null, ?int $timeout = null)
    {
        $this->baseUrl = rtrim((string) ($baseUrl ?? config('services.erp.url', '')), '/');
        $this->token = (string) ($token ?? config('services.erp.token', ''));
        $this->timeout = (int) ($timeout ?? config('services.erp.timeout', 15));
    }

    public function getCategories(): array
    {
        $response = $this->request()->get('/api/v1/ecommerce/categorias');
        $response->throw();

        return $response->json('data', []);
    }

    public function getProducts(int $page = 1, int $perPage = 50, ?string $updatedSince = null): array
    {
        $query = [
            'page' => max(1, $page),
            'per_page' => min(max(1, $perPage), 100),
            // Necessário para o site desativar produtos que foram inativados no ERP.
            'include_inactive' => 1,
        ];

        if ($updatedSince !== null && $updatedSince !== '') {
            $query['updated_since'] = $updatedSince;
        }

        $response = $this->request()->get('/api/v1/ecommerce/produtos', $query);
        $response->throw();

        return [
            'data' => $response->json('data', []),
            'meta' => $response->json('meta', []),
        ];
    }

    public function getStock(array $skus): array
    {
        $cleanSkus = array_values(array_filter(array_map('trim', $skus)));
        if (empty($cleanSkus)) {
            return [];
        }

        $response = $this->request()->get('/api/v1/ecommerce/estoque', [
            'skus' => implode(',', $cleanSkus),
        ]);
        $response->throw();

        return $response->json('data', []);
    }

    public function createSale(array $payload): Response
    {
        return $this->request()->post('/api/v1/ecommerce/vendas', $payload);
    }

    public function getSale(string $codigoOrigem): Response
    {
        return $this->request()->get("/api/v1/ecommerce/vendas/{$codigoOrigem}");
    }

    public function cancelSale(string $codigoOrigem, ?string $motivo = null): Response
    {
        return $this->request()->post("/api/v1/ecommerce/vendas/{$codigoOrigem}/cancelar", array_filter([
            'motivo' => $motivo,
        ]));
    }

    private function request(): PendingRequest
    {
        if ($this->baseUrl === '' || $this->token === '') {
            throw new RuntimeException('Credenciais da API do ERP não configuradas (ERP_API_URL / ERP_API_TOKEN).');
        }

        return Http::baseUrl($this->baseUrl)
            ->withToken($this->token)
            ->acceptJson()
            ->timeout($this->timeout)
            ->retry(3, 500, throw: false);
    }
}
