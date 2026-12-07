<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidCpfCnpj implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $digits = preg_replace('/\D/', '', (string) $value);

        if (strlen($digits) === 11) {
            if (! $this->isValidCpf($digits)) {
                $fail('O CPF informado é inválido.');
            }
            return;
        }

        if (strlen($digits) === 14) {
            if (! $this->isValidCnpj($digits)) {
                $fail('O CNPJ informado é inválido.');
            }
            return;
        }

        $fail('Informe um CPF (11 dígitos) ou CNPJ (14 dígitos) válido.');
    }

    private function isValidCpf(string $cpf): bool
    {
        if (preg_match('/^(\d)\1{10}$/', $cpf) === 1) {
            return false;
        }

        for ($t = 9; $t < 11; $t++) {
            $sum = 0;
            for ($c = 0; $c < $t; $c++) {
                $sum += (int) $cpf[$c] * (($t + 1) - $c);
            }
            $digit = ((10 * $sum) % 11) % 10;
            if ((int) $cpf[$t] !== $digit) {
                return false;
            }
        }

        return true;
    }

    private function isValidCnpj(string $cnpj): bool
    {
        if (preg_match('/^(\d)\1{13}$/', $cnpj) === 1) {
            return false;
        }

        $weights1 = [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
        $weights2 = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];

        foreach ([12 => $weights1, 13 => $weights2] as $pos => $weights) {
            $sum = 0;
            for ($i = 0; $i < $pos; $i++) {
                $sum += (int) $cnpj[$i] * $weights[$i];
            }
            $remainder = $sum % 11;
            $digit = $remainder < 2 ? 0 : 11 - $remainder;
            if ((int) $cnpj[$pos] !== $digit) {
                return false;
            }
        }

        return true;
    }
}
