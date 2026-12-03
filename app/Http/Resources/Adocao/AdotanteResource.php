<?php

namespace App\Http\Resources\Adocao;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdotanteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'usuario_id' => $this->usuario_id,
            'cpf' => $this->cpf,
            'telefone' => $this->telefone,
            'tipo_moradia' => $this->tipo_moradia,
            'tem_outros_pets' => $this->tem_outros_pets,
            'cep' => $this->cep,
            'cidade' => $this->cidade,
            'uf' => $this->uf,
        ];
    }
}
