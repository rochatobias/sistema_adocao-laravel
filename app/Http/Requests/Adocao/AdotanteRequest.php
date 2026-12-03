<?php

namespace App\Http\Requests\Adocao;

use App\Models\Adotante;
use App\Rules\Cpf;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AdotanteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->isMethod('POST')
            ? Gate::allows('create', Adotante::class)
            : Gate::allows('update', $this->route('adotante'));
    }

    protected function prepareForValidation(): void
    {
        foreach (['cpf' => '/[.-]/', 'telefone' => '/[()\s-]/', 'cep' => '/[\s-]/'] as $campo => $mascara) {
            if (is_string($valor = $this->input($campo))) {
                $this->merge([$campo => preg_replace($mascara, '', $valor)]);
            }
        }

        if (is_string($uf = $this->input('uf'))) {
            $this->merge(['uf' => strtoupper(trim($uf))]);
        }
    }

    public function rules(): array
    {
        $regrasConta = ['missing'];

        if ($this->isMethod('POST') && $this->user()->tipo === 'admin') {
            $regrasConta = [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('tipo', 'adotante'),
                Rule::unique('adotantes_perfis', 'usuario_id'),
            ];
        }

        return [
            'usuario_id' => $regrasConta,
            'cpf' => ['bail', 'required', 'string', new Cpf, Rule::unique('adotantes_perfis')->ignore($this->route('adotante'))],
            'telefone' => ['required', 'string', 'regex:/^\d{10,11}$/D'],
            'tipo_moradia' => ['required', Rule::in(['Casa', 'Apartamento', 'Chácara'])],
            'tem_outros_pets' => ['sometimes', 'boolean'],
            'cep' => ['nullable', 'string', 'regex:/^\d{8}$/D'],
            'cidade' => ['nullable', 'string', 'max:100'],
            'uf' => ['nullable', 'string', 'regex:/^[A-Z]{2}$/D'],
        ];
    }
}
