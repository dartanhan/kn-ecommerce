<?php

namespace App\Http\Controllers;

use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(CartService $cartService)
    {
        $cart = $cartService->getCart();
        return view('pages.cart', compact('cart'));
    }

    public function add(Request $request, CartService $cartService): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'variant_id' => ['nullable', 'integer'],
            'quantidade' => ['nullable', 'integer', 'min:1', 'max:99'],
        ]);

        $added = $cartService->addItem(
            (int) $validated['product_id'],
            isset($validated['variant_id']) ? (int) $validated['variant_id'] : null,
            (int) ($validated['quantidade'] ?? 1)
        );

        if (! $added) {
            return back()->with('error', 'Produto indisponível no momento.');
        }

        return redirect()->route('cart.index')->with('success', 'Produto adicionado à sacola.');
    }

    public function update(Request $request, CartService $cartService): RedirectResponse
    {
        $validated = $request->validate([
            'sku' => ['required', 'string', 'max:100'],
            'quantity' => ['required', 'integer', 'min:0', 'max:99'],
        ]);

        $cartService->updateQuantity($validated['sku'], (int) $validated['quantity']);

        return redirect()->route('cart.index');
    }

    public function remove(Request $request, CartService $cartService): RedirectResponse
    {
        $validated = $request->validate([
            'sku' => ['required', 'string', 'max:100'],
        ]);

        $cartService->removeItem($validated['sku']);

        return redirect()->route('cart.index');
    }
}
