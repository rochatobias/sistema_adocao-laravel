<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class Cpf implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^\d{11}$/D', $value) || count(array_unique(str_split($value))) === 1) {
            $fail('Informe um CPF válido.');

            return;
        }

        for ($posicao = 9; $posicao < 11; $posicao++) {
            $soma = 0;

            for ($i = 0; $i < $posicao; $i++) {
                $soma += (int) $value[$i] * ($posicao + 1 - $i);
            }

            if ((int) $value[$posicao] !== ($soma * 10 % 11) % 10) {
                $fail('Informe um CPF válido.');

                return;
            }
        }
    }
}
