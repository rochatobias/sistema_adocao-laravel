<?php

namespace App\Services;

use App\Models\Adotante;
use App\Models\SolicitacaoAdocao;
use Illuminate\Support\Facades\DB;

class FluxoAdocao
{
    public function criar(int $animalId, int $adotanteId): SolicitacaoAdocao
    {
        return DB::transaction(function () use ($animalId, $adotanteId): SolicitacaoAdocao {
            $animal = DB::table('animais')->lockForUpdate()->find($animalId);
            abort_if($animal === null, 404, 'Animal não encontrado.');
            abort_unless($animal->status === 'disponivel', 409, 'O animal não está disponível.');

            $adotante = Adotante::query()->lockForUpdate()->findOrFail($adotanteId);
            abort_if(
                $adotante->solicitacoes()->where('animal_id', $animalId)->where('status', 'pendente')->exists(),
                409,
                'Já existe uma solicitação pendente para este animal.',
            );

            return $adotante->solicitacoes()->create([
                'animal_id' => $animalId,
                'status' => 'pendente',
            ]);
        }, 3);
    }

    public function atualizar(SolicitacaoAdocao $solicitacao, array $dados): SolicitacaoAdocao
    {
        return DB::transaction(function () use ($solicitacao, $dados): SolicitacaoAdocao {
            // O animal é bloqueado primeiro para serializar decisões de pedidos concorrentes.
            $animal = DB::table('animais')->lockForUpdate()->find($solicitacao->animal_id);
            $solicitacao = SolicitacaoAdocao::query()->lockForUpdate()->findOrFail($solicitacao->id);

            $anterior = $solicitacao->status;
            $novo = $dados['status'];

            if ($anterior !== $novo) {
                $permitidos = match ($anterior) {
                    'pendente' => ['em_analise', 'aprovado', 'rejeitado'],
                    'em_analise' => ['aprovado', 'rejeitado'],
                    default => [],
                };

                abort_unless(in_array($novo, $permitidos, true), 409, 'A transição de status não é permitida.');

                if ($novo !== 'rejeitado') {
                    $esperado = $anterior === 'em_analise' ? 'em_processo' : 'disponivel';
                    abort_unless($animal->status === $esperado, 409, 'O animal está reservado ou já foi adotado.');
                }

                $statusAnimal = match ($novo) {
                    'em_analise' => 'em_processo',
                    'aprovado' => 'adotado',
                    'rejeitado' => $anterior === 'em_analise' ? 'disponivel' : null,
                };

                if ($statusAnimal !== null) {
                    DB::table('animais')->where('id', $animal->id)->update([
                        'status' => $statusAnimal,
                        'updated_at' => now(),
                    ]);
                }
            }

            $solicitacao->update($dados);

            return $solicitacao;
        }, 3);
    }

    public function cancelar(SolicitacaoAdocao $solicitacao): void
    {
        DB::transaction(function () use ($solicitacao): void {
            $solicitacao = SolicitacaoAdocao::query()->lockForUpdate()->findOrFail($solicitacao->id);
            abort_unless($solicitacao->status === 'pendente', 409, 'Só é possível remover solicitações pendentes.');
            $solicitacao->delete();
        }, 3);
    }
}
