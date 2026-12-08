<?php

namespace App\Jobs;

use App\Models\ProductImage;
use App\Services\ProductImageEnhancer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class DownloadErpProductImageJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public readonly int $productImageId)
    {
    }

    public function handle(): void
    {
        $image = ProductImage::find($this->productImageId);
        if (! $image || empty($image->source_url)) {
            return;
        }

        $scheme = parse_url($image->source_url, PHP_URL_SCHEME);
        if (! in_array(strtolower((string) $scheme), ['http', 'https'], true)) {
            return;
        }

        $response = Http::timeout(15)->get($image->source_url);
        if (! $response->successful()) {
            return;
        }

        $body = $response->body();
        if ($body === '') {
            return;
        }

        $checksum = hash('sha256', $body);
        if ($image->checksum === $checksum && $image->path !== '' && ! str_starts_with($image->path, 'http')) {
            return;
        }

        $extension = $this->resolveExtension($image->source_url, (string) $response->header('Content-Type'));

        // Aprimora a foto (recorte, centralização, brilho/nitidez); cai para o original se não for possível.
        $enhanced = ProductImageEnhancer::enhance($body);
        if ($enhanced !== null) {
            $body = $enhanced['body'];
            $extension = $enhanced['extension'];
        }

        $relativePath = "products/{$image->product_id}/{$checksum}.{$extension}";

        Storage::disk('public')->put($relativePath, $body);

        $image->update([
            'path' => '/storage/' . $relativePath,
            'checksum' => $checksum,
        ]);
    }

    private function resolveExtension(string $url, string $contentType): string
    {
        $map = [
            'image/jpeg' => 'jpg',
            'image/jpg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];

        $normalizedType = strtolower(trim(explode(';', $contentType)[0]));
        if (isset($map[$normalizedType])) {
            return $map[$normalizedType];
        }

        $pathExt = strtolower(pathinfo((string) parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
        return in_array($pathExt, ['jpg', 'jpeg', 'png', 'webp'], true) ? $pathExt : 'jpg';
    }
}
