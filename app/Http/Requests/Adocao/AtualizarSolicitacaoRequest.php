<?php

namespace App\Http\Requests\Adocao;

use App\Models\SolicitacaoAdocao;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AtualizarSolicitacaoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('update', $this->route('solicitacao'));
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(SolicitacaoAdocao::ESTADOS)],
            'observacoes_admin' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'animal_id' => ['missing'],
            'adotante_id' => ['missing'],
        ];
    }
}
