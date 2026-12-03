<?php

namespace App\Http\Requests\Animais;

use App\Models\Animal;
use Illuminate\Foundation\Http\FormRequest;

class StoreAnimalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Animal::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:100'],
            'especie' => ['required', 'string', 'max:50'],
            'idade_anos' => ['required', 'integer', 'min:0', 'max:40'],
            'porte' => ['required', 'string', 'max:20'],
            'vacinado' => ['sometimes', 'boolean'],
            'descricao' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
