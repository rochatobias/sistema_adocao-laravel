<?php

namespace App\Http\Controllers\Adocao;

use App\Http\Controllers\Controller;
use App\Http\Requests\Adocao\AdotanteRequest;
use App\Http\Resources\Adocao\AdotanteResource;
use App\Models\Adotante;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class AdotanteController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Adotante::class);

        $adotantes = Adotante::query()->orderBy('id');

        if ($request->user()->tipo !== 'admin') {
            $adotantes->where('usuario_id', $request->user()->id);
        }

        return AdotanteResource::collection($adotantes->paginate());
    }

    public function store(AdotanteRequest $request): JsonResponse
    {
        $dados = $request->validated();
        $dados['usuario_id'] = $request->user()->tipo === 'admin' ? $dados['usuario_id'] : $request->user()->id;
        $dados['tem_outros_pets'] ??= false;

        try {
            $adotante = Adotante::create($dados);
        } catch (UniqueConstraintViolationException $exception) {
            if (Adotante::where('usuario_id', $dados['usuario_id'])->exists()) {
                throw ValidationException::withMessages(['usuario_id' => 'Este usuário já possui um perfil.']);
            }

            if (Adotante::where('cpf', $dados['cpf'])->exists()) {
                throw ValidationException::withMessages(['cpf' => 'Este CPF já está cadastrado.']);
            }

            throw $exception;
        }

        return AdotanteResource::make($adotante)->response()->setStatusCode(201);
    }

    public function show(Adotante $adotante): AdotanteResource
    {
        Gate::authorize('view', $adotante);

        return AdotanteResource::make($adotante);
    }

    public function update(AdotanteRequest $request, Adotante $adotante): AdotanteResource
    {
        try {
            $adotante->update($request->safe()->except('usuario_id'));
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['cpf' => 'Este CPF já está cadastrado.']);
        }

        return AdotanteResource::make($adotante);
    }

    public function destroy(Adotante $adotante): Response
    {
        Gate::authorize('delete', $adotante);

        try {
            abort_if($adotante->solicitacoes()->exists(), 409, 'O perfil possui solicitações registradas.');
            $adotante->delete();
        } catch (QueryException $exception) {
            abort_if($adotante->solicitacoes()->exists(), 409, 'O perfil possui solicitações registradas.');

            throw $exception;
        }

        return response()->noContent();
    }
}
