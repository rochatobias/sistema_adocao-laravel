<?php

namespace App\Http\Requests\Adocao;

use App\Models\SolicitacaoAdocao;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class CriarSolicitacaoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', SolicitacaoAdocao::class);
    }

    public function rules(): array
    {
        return [
            'animal_id' => ['required', 'integer', 'exists:animais,id'],
            'adotante_id' => $this->user()->tipo === 'admin'
                ? ['required', 'integer', 'exists:adotantes_perfis,id']
                : ['missing'],
            'status' => ['missing'],
            'observacoes_admin' => ['missing'],
        ];
    }
}
