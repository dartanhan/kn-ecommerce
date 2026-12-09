<?php

namespace App\Http\Controllers;

use App\Rules\ValidCpfCnpj;
use App\Services\CartService;
use App\Services\OrderCheckoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

class CheckoutController extends Controller
{
    public function index(CartService $cartService)
    {
        $cart = $cartService->getCart();
        if (empty($cart['items'])) {
            return redirect()->route('cart.index')->with('error', 'Adicione produtos à sacola antes de finalizar.');
        }

        return view('pages.checkout', compact('cart'));
    }

    public function store(Request $request, CartService $cartService, OrderCheckoutService $checkoutService): RedirectResponse
    {
        $validated = $request->validate([
            'customer_email' => ['required', 'email', 'max:255'],
            'customer_name' => ['required', 'string', 'min:5', 'max:255', 'regex:/^\S+(?:\s+\S+)+$/'],
            'customer_document' => ['required', 'string', 'max:20', new ValidCpfCnpj()],
            'customer_phone' => ['required', 'string', 'max:30'],
            'cep' => ['required', 'string', 'max:12'],
            'rua' => ['required', 'string', 'max:255'],
            'numero' => ['required', 'string', 'max:30'],
            'complemento' => ['nullable', 'string', 'max:120'],
            'bairro' => ['required', 'string', 'max:120'],
            'cidade' => ['required', 'string', 'max:120'],
            'uf' => ['required', 'string', 'max:4'],
            'delivery_type' => ['nullable', 'in:RETIRADA,MOTO UBER,MOTOBOY LOJA,ENTREGA_ECOMMERCE'],
            'payment_method' => ['required', 'in:pix,card'],
        ]);

        $cart = $cartService->getCart();

        try {
            $order = $checkoutService->placeOrder($validated, $cart);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $cartService->clear();
        session(['last_order_code' => $order->code]);

        return redirect()->route('order.completed', ['code' => $order->code]);
    }
}
