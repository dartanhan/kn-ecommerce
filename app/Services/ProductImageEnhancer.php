<?php

namespace App\Services;

use Throwable;

/**
 * Aprimoramento automático das fotos de produto vindas do ERP (determinístico, sem IA):
 *  - achata transparência em fundo branco;
 *  - recorta o excesso de fundo liso e centraliza o produto em canvas quadrado com respiro;
 *  - normaliza brilho/contraste e aplica nitidez leve;
 *  - redimensiona (sem ampliar) e converte para WebP/JPEG otimizado.
 * Se a extensão GD não existir ou algo falhar, devolve null e a foto original é usada.
 */
class ProductImageEnhancer
{
    private const FALLBACK_BG = [247, 243, 238]; // #F7F3EE (marfim da loja)

    public static function isAvailable(): bool
    {
        return extension_loaded('gd') && function_exists('imagecreatefromstring');
    }

    /** @return array{body:string,extension:string}|null */
    public static function enhance(string $binary): ?array
    {
        if (! config('catalog.image.enhance') || ! self::isAvailable()) {
            return null;
        }

        try {
            $src = @imagecreatefromstring($binary);
            if ($src === false) {
                return null;
            }

            $src = self::flatten($src);
            [$bg, $uniform] = self::detectBackground($src);

            $box = $uniform ? self::contentBox($src, $bg) : null;
            $w = imagesx($src);
            $h = imagesy($src);
            [$x, $y, $cw, $ch] = $box ?? [0, 0, $w, $h];

            // Evita recorte agressivo demais (ex.: produto minúsculo ou foto quase toda branca).
            if ($cw < $w * 0.15 || $ch < $h * 0.15) {
                [$x, $y, $cw, $ch] = [0, 0, $w, $h];
            }

            $target = max(400, (int) config('catalog.image.size', 1200));
            $margin = $uniform ? 0.08 : 0.0;
            $side = (int) ceil(max($cw, $ch) * (1 + $margin * 2));
            $side = max($side, 1);

            $canvasColor = $uniform ? $bg : self::FALLBACK_BG;
            $canvas = imagecreatetruecolor($side, $side);
            imagefill($canvas, 0, 0, imagecolorallocate($canvas, ...$canvasColor));
            imagecopy($canvas, $src, (int) (($side - $cw) / 2), (int) (($side - $ch) / 2), $x, $y, $cw, $ch);
            imagedestroy($src);

            if ($side > $target) {
                $resized = imagescale($canvas, $target, $target, IMG_BICUBIC);
                if ($resized !== false) {
                    imagedestroy($canvas);
                    $canvas = $resized;
                }
            }

            self::tone($canvas);

            $quality = (int) config('catalog.image.quality', 88);
            ob_start();
            if (function_exists('imagewebp')) {
                imagewebp($canvas, null, $quality);
                $extension = 'webp';
            } else {
                imagejpeg($canvas, null, $quality);
                $extension = 'jpg';
            }
            $body = (string) ob_get_clean();
            imagedestroy($canvas);

            return $body !== '' ? ['body' => $body, 'extension' => $extension] : null;
        } catch (Throwable) {
            if (ob_get_level() > 0) {
                @ob_end_clean();
            }

            return null;
        }
    }

    private static function flatten(\GdImage $img): \GdImage
    {
        $w = imagesx($img);
        $h = imagesy($img);
        $flat = imagecreatetruecolor($w, $h);
        imagefill($flat, 0, 0, imagecolorallocate($flat, 255, 255, 255));
        imagecopy($flat, $img, 0, 0, 0, 0, $w, $h);
        imagedestroy($img);

        return $flat;
    }

    /** @return array{0:array{int,int,int},1:bool} cor média da borda e se o fundo é liso */
    private static function detectBackground(\GdImage $img): array
    {
        $w = imagesx($img);
        $h = imagesy($img);
        $samples = [];
        $steps = 40;

        for ($i = 0; $i < $steps; $i++) {
            $px = (int) (($w - 1) * $i / ($steps - 1));
            $py = (int) (($h - 1) * $i / ($steps - 1));
            foreach ([[$px, 0], [$px, $h - 1], [0, $py], [$w - 1, $py]] as [$sx, $sy]) {
                $c = imagecolorat($img, $sx, $sy);
                $samples[] = [($c >> 16) & 255, ($c >> 8) & 255, $c & 255];
            }
        }

        $n = count($samples);
        $avg = [0, 0, 0];
        foreach ($samples as $s) {
            for ($k = 0; $k < 3; $k++) {
                $avg[$k] += $s[$k] / $n;
            }
        }
        $avg = [(int) round($avg[0]), (int) round($avg[1]), (int) round($avg[2])];

        $close = 0;
        foreach ($samples as $s) {
            if (self::distance($s, $avg) <= 28) {
                $close++;
            }
        }

        // Fundo liso: ≥90% das amostras da borda próximas da média e fundo claro.
        $uniform = ($close / $n) >= 0.9 && (array_sum($avg) / 3) >= 170;

        return [$avg, $uniform];
    }

    /** @return array{int,int,int,int}|null [x, y, w, h] do conteúdo diferente do fundo */
    private static function contentBox(\GdImage $img, array $bg): ?array
    {
        $w = imagesx($img);
        $h = imagesy($img);
        $stride = max(1, (int) floor(max($w, $h) / 400));
        $minX = $w;
        $minY = $h;
        $maxX = -1;
        $maxY = -1;

        for ($y = 0; $y < $h; $y += $stride) {
            for ($x = 0; $x < $w; $x += $stride) {
                $c = imagecolorat($img, $x, $y);
                if (self::distance([($c >> 16) & 255, ($c >> 8) & 255, $c & 255], $bg) > 34) {
                    $minX = min($minX, $x);
                    $maxX = max($maxX, $x);
                    $minY = min($minY, $y);
                    $maxY = max($maxY, $y);
                }
            }
        }

        if ($maxX < 0) {
            return null;
        }

        $minX = max(0, $minX - $stride);
        $minY = max(0, $minY - $stride);
        $maxX = min($w - 1, $maxX + $stride);
        $maxY = min($h - 1, $maxY + $stride);

        return [$minX, $minY, $maxX - $minX + 1, $maxY - $minY + 1];
    }

    /** Correção de brilho (gamma por luminância média), contraste suave e nitidez leve. */
    private static function tone(\GdImage $img): void
    {
        $w = imagesx($img);
        $h = imagesy($img);
        $small = imagescale($img, 48, 48);
        $sum = 0;
        $count = 0;
        if ($small !== false) {
            for ($y = 0; $y < 48; $y++) {
                for ($x = 0; $x < 48; $x++) {
                    $c = imagecolorat($small, $x, $y);
                    $sum += 0.299 * (($c >> 16) & 255) + 0.587 * (($c >> 8) & 255) + 0.114 * ($c & 255);
                    $count++;
                }
            }
            imagedestroy($small);
        }

        $mean = $count > 0 ? $sum / $count / 255 : 0.6;

        // Foto escura → clareia (até gamma 1.30); muito clara → mantém.
        if ($mean < 0.55) {
            $gamma = min(1.30, 1.0 + (0.55 - $mean) * 1.2);
            imagegammacorrect($img, 1.0, $gamma);
        }

        imagefilter($img, IMG_FILTER_CONTRAST, -6);

        if ($w >= 300) {
            imageconvolution($img, [[0, -1, 0], [-1, 8, -1], [0, -1, 0]], 4, 0);
        }
    }

    private static function distance(array $a, array $b): float
    {
        return sqrt(($a[0] - $b[0]) ** 2 + ($a[1] - $b[1]) ** 2 + ($a[2] - $b[2]) ** 2);
    }
}
