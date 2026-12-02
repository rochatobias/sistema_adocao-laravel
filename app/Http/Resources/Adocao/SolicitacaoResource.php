<?php

namespace App\Http\Resources\Adocao;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SolicitacaoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'animal_id' => $this->animal_id,
            'adotante_id' => $this->adotante_id,
            'status' => $this->status,
            'data_solicitacao' => $this->created_at->toISOString(),
            'observacoes_admin' => $this->when($request->user()->tipo === 'admin', $this->observacoes_admin),
        ];
    }
}
