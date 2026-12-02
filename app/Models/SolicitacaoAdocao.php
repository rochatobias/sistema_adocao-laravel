<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SolicitacaoAdocao extends Model
{
    public const ESTADOS = ['pendente', 'em_analise', 'aprovado', 'rejeitado'];

    protected $table = 'solicitacoes_adocao';

    protected $fillable = ['animal_id', 'adotante_id', 'status', 'observacoes_admin'];

    public function adotante(): BelongsTo
    {
        return $this->belongsTo(Adotante::class, 'adotante_id');
    }

    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class, 'animal_id');
    }
}
