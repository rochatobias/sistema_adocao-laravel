<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Adotante extends Model
{
    protected $table = 'adotantes_perfis';

    protected $fillable = ['usuario_id', 'cpf', 'telefone', 'tipo_moradia', 'tem_outros_pets', 'cep', 'cidade', 'uf'];

    protected function casts(): array
    {
        return ['usuario_id' => 'integer', 'tem_outros_pets' => 'boolean'];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function solicitacoes(): HasMany
    {
        return $this->hasMany(SolicitacaoAdocao::class, 'adotante_id');
    }
}
