<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductVariant;

class CartService
{
    private const SESSION_KEY = 'kn_cart';

    public function getCart(): array
    {
        $items = array_values(session(self::SESSION_KEY, []));
        $subtotal = 0.0;
        $itemsCount = 0;

        foreach ($items as $item) {
            $subtotal += (float) $item['subtotal'];
            $itemsCount += (int) $item['quantity'];
        }

        $subtotal = round($subtotal, 2);

        return [
            'items' => $items,
            'subtotal' => $subtotal,
            'shipping' => 'Calcule no checkout',
            'total' => $subtotal,
            'items_count' => $itemsCount,
        ];
    }

    public function addItem(int $productId, ?int $variantId = null, int $quantity = 1): bool
    {
        $product = Product::with(['category', 'variants', 'images'])
            ->where('is_active', true)
            ->find($productId);

        if (! $product) {
            return false;
        }

        $quantity = max(1, $quantity);
        $variant = $variantId
            ? $product->variants->firstWhere('id', $variantId)
            : $product->variants->firstWhere('is_active', true);

        $sku = $variant?->sku ?: $product->sku;
        $price = (float) ($variant?->price ?? $product->price);
        $variantName = $variant?->name ?? 'Padrão';
        $image = $product->images->first()?->path
            ?? $product->category?->image
            ?? '/images/products/builder-gel.jpg';

        $cart = session(self::SESSION_KEY, []);

        if (isset($cart[$sku])) {
            $newQty = $cart[$sku]['quantity'] + $quantity;
            $cart[$sku]['quantity'] = $newQty;
            $cart[$sku]['subtotal'] = round($price * $newQty, 2);
        } else {
            $cart[$sku] = [
                'id' => count($cart) + 1,
                'product_id' => $product->id,
                'product_variant_id' => $variant?->id,
                'erp_variacao_id' => $variant?->erp_variacao_id,
                'name' => $product->name,
                'variant' => $variantName,
                'sku' => $sku,
                'price' => $price,
                'quantity' => $quantity,
                'subtotal' => round($price * $quantity, 2),
                'image' => $image,
                'slug' => $product->slug,
            ];
        }

        session([self::SESSION_KEY => $cart]);
        return true;
    }

    public function updateQuantity(string $sku, int $quantity): void
    {
        $cart = session(self::SESSION_KEY, []);
        if (! isset($cart[$sku])) {
            return;
        }

        if ($quantity <= 0) {
            unset($cart[$sku]);
        } else {
            $cart[$sku]['quantity'] = $quantity;
            $cart[$sku]['subtotal'] = round((float) $cart[$sku]['price'] * $quantity, 2);
        }

        session([self::SESSION_KEY => $cart]);
    }

    public function removeItem(string $sku): void
    {
        $cart = session(self::SESSION_KEY, []);
        unset($cart[$sku]);
        session([self::SESSION_KEY => $cart]);
    }

    public function clear(): void
    {
        session()->forget(self::SESSION_KEY);
    }
}
