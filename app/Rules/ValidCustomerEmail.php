<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidCustomerEmail implements ValidationRule
{
    private const DISPOSABLE_DOMAINS = [
        'mailinator.com',
        'tempmail.com',
        'temp-mail.org',
        '10minutemail.com',
        'guerrillamail.com',
        'yopmail.com',
        'throwawaymail.com',
        'trashmail.com',
        'fakeinbox.com',
        'getnada.com',
        'sharklasers.com',
        'maildrop.cc',
        'dispostable.com',
        'example.com',
        'example.org',
        'example.net',
        'test.com',
        'teste.com',
        'teste.com.br',
        'fake.com',
    ];

    private const FAKE_LOCAL_PARTS = [
        '123', '1234', '12345', '123456', '1234567', '12345678',
        'abc', 'abcd', 'abcde', 'abcdef', 'xyz', 'qwerty', 'asdf',
        'test', 'teste', 'fake', 'admin', 'root', 'null', 'none', 'noreply',
    ];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $email = mb_strtolower(trim((string) $value));
        if (! str_contains($email, '@')) {
            $fail('Informe um endereço de e-mail válido.');
            return;
        }

        [$local, $domain] = explode('@', $email, 2);

        if (mb_strlen($local) < 3 || preg_match('/^\d+$/', $local) === 1 || preg_match('/^(.)\1{2,}$/', $local) === 1) {
            $fail('Por favor, utilize um e-mail pessoal ou profissional válido.');
            return;
        }

        if (in_array($local, self::FAKE_LOCAL_PARTS, true)) {
            $fail('Este endereço de e-mail não é permitido. Utilize um e-mail real.');
            return;
        }

        if (in_array($domain, self::DISPOSABLE_DOMAINS, true)) {
            $fail('E-mails temporários ou de teste não são aceitos. Utilize um e-mail válido.');
            return;
        }

        if (! app()->runningUnitTests() && ! app()->environment('testing')) {
            if (! checkdnsrr($domain, 'MX') && ! checkdnsrr($domain, 'A')) {
                $fail('O domínio do e-mail informado não foi encontrado. Verifique se digitou corretamente.');
            }
        }
    }
}
