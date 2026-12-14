<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Rules\ValidCpfCnpj;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function profile(Request $request)
    {
        return view('pages.account.profile', [
            'user' => $request->user(),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:5', 'max:255', 'regex:/^\S+(?:\s+\S+)+$/'],
            'phone' => ['required', 'string', 'min:10', 'max:30'],
            'document' => ['required', 'string', 'max:20', new ValidCpfCnpj()],
            'address_zip' => ['required', 'string', 'min:8', 'max:12'],
            'address_street' => ['required', 'string', 'max:255'],
            'address_number' => ['required', 'string', 'max:30'],
            'address_complement' => ['nullable', 'string', 'max:120'],
            'address_neighborhood' => ['required', 'string', 'max:120'],
            'address_city' => ['required', 'string', 'max:120'],
            'address_state' => ['required', 'string', 'size:2'],
        ], [
            'name.required' => 'Informe seu nome e sobrenome.',
            'name.min' => 'Informe seu nome e sobrenome completos.',
            'name.regex' => 'Informe nome e sobrenome (pelo menos duas palavras) para emissão e entrega.',
            'phone.required' => 'Informe seu telefone ou WhatsApp.',
            'phone.min' => 'Informe um telefone válido com DDD.',
            'document.required' => 'O CPF ou CNPJ é obrigatório para emissão fiscal e entrega.',
            'address_zip.required' => 'Informe o CEP de entrega.',
            'address_zip.min' => 'Informe um CEP válido com 8 dígitos.',
            'address_street.required' => 'Informe o logradouro / rua para entrega.',
            'address_number.required' => 'Informe o número do endereço (ou S/N).',
            'address_neighborhood.required' => 'Informe o bairro para entrega.',
            'address_city.required' => 'Informe a cidade para entrega.',
            'address_state.required' => 'Informe a UF (estado) com 2 letras.',
            'address_state.size' => 'A UF deve conter exatamente 2 letras (ex.: SP, RJ).',
        ]);

        $request->user()->update($validated);

        return back()->with('success', 'Seus dados e endereço foram atualizados com sucesso!');
    }

    public function orders(Request $request)
    {
        $user = $request->user();

        $orders = Order::with('items')
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhere('customer_email', $user->email);
            })
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('pages.account.orders', compact('orders'));
    }
}
