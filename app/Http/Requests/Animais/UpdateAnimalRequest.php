<?php

namespace App\Http\Requests\Animais;

/**
 * O PUT substitui o cadastro, então usa as mesmas regras do POST.
 * No PATCH, os campos enviados são validados e os demais são opcionais.
 */
class UpdateAnimalRequest extends StoreAnimalRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('animal'));
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $regras = parent::rules();

        if ($this->isMethod('PATCH')) {
            foreach ($regras as $campo => $regra) {
                $regras[$campo] = ['sometimes', ...$regra];
            }
        }

        return $regras;
    }
}
