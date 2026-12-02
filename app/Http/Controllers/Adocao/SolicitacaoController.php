<?php

namespace App\Http\Controllers\Adocao;

use App\Http\Controllers\Controller;
use App\Http\Requests\Adocao\AtualizarSolicitacaoRequest;
use App\Http\Requests\Adocao\CriarSolicitacaoRequest;
use App\Http\Resources\Adocao\SolicitacaoResource;
use App\Models\Adotante;
use App\Models\SolicitacaoAdocao;
use App\Services\FluxoAdocao;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class SolicitacaoController extends Controller
{
    public function __construct(private FluxoAdocao $fluxo) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', SolicitacaoAdocao::class);

        $solicitacoes = SolicitacaoAdocao::query()->latest('id');

        if ($request->user()->tipo !== 'admin') {
            $solicitacoes->whereHas('adotante', fn (Builder $query) => $query->where('usuario_id', $request->user()->id));
        }

        return SolicitacaoResource::collection($solicitacoes->paginate());
    }

    public function store(CriarSolicitacaoRequest $request): JsonResponse
    {
        $adotanteId = $request->validated('adotante_id')
            ?? Adotante::where('usuario_id', $request->user()->id)->value('id');

        abort_if($adotanteId === null, 409, 'Cadastre um perfil de adotante antes de solicitar a adoção.');

        $solicitacao = $this->fluxo->criar($request->validated('animal_id'), $adotanteId);

        return SolicitacaoResource::make($solicitacao)->response()->setStatusCode(201);
    }

    public function show(SolicitacaoAdocao $solicitacao): SolicitacaoResource
    {
        Gate::authorize('view', $solicitacao);

        return SolicitacaoResource::make($solicitacao);
    }

    public function update(AtualizarSolicitacaoRequest $request, SolicitacaoAdocao $solicitacao): SolicitacaoResource
    {
        return SolicitacaoResource::make($this->fluxo->atualizar($solicitacao, $request->validated()));
    }

    public function destroy(SolicitacaoAdocao $solicitacao): Response
    {
        Gate::authorize('delete', $solicitacao);
        $this->fluxo->cancelar($solicitacao);

        return response()->noContent();
    }
}
