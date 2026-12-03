<?php

namespace App\Models;

use Database\Factories\AnimalFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Animal extends Model
{
    /** @use HasFactory<AnimalFactory> */
    use HasFactory;

    public const STATUS_DISPONIVEL = 'disponivel';

    public const STATUS_EM_PROCESSO = 'em_processo';

    public const STATUS_ADOTADO = 'adotado';

    public const STATUS = [
        self::STATUS_DISPONIVEL,
        self::STATUS_EM_PROCESSO,
        self::STATUS_ADOTADO,
    ];

    protected $table = 'animais';

    // O fluxo de adoção atualiza "status" direto na tabela. Os controllers do catálogo
    // só usam $request->validated(), que não inclui "status".
    protected $fillable = [
        'nome',
        'especie',
        'idade_anos',
        'porte',
        'vacinado',
        'descricao',
        'status',
    ];

    protected $attributes = [
        'status' => self::STATUS_DISPONIVEL,
        'vacinado' => false,
    ];

    protected function casts(): array
    {
        return [
            'idade_anos' => 'integer',
            'vacinado' => 'boolean',
        ];
    }

    public function solicitacoes(): HasMany
    {
        return $this->hasMany(SolicitacaoAdocao::class, 'animal_id');
    }
}
