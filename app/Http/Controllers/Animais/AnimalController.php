<?php

namespace App\Http\Controllers\Animais;

use App\Http\Controllers\Controller;
use App\Http\Requests\Animais\StoreAnimalRequest;
use App\Http\Requests\Animais\UpdateAnimalRequest;
use App\Http\Resources\Animais\AnimalResource;
use App\Models\Animal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AnimalController extends Controller
{
    /**
     * GET /api/animais?status=disponivel&page=1
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Animal::class);

        $filtros = $request->validate([
            'status' => ['nullable', Rule::in(Animal::STATUS)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $animais = Animal::query()
            ->when($filtros['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderBy('id')
            ->paginate($filtros['per_page'] ?? 15)
            ->withQueryString();

        return AnimalResource::collection($animais);
    }

    /**
     * POST /api/animais: o animal sempre nasce disponível.
     */
    public function store(StoreAnimalRequest $request): AnimalResource
    {
        $animal = Animal::create($request->validated() + ['status' => Animal::STATUS_DISPONIVEL]);

        return new AnimalResource($animal);
    }

    public function show(Animal $animal): AnimalResource
    {
        Gate::authorize('view', $animal);

        return new AnimalResource($animal);
    }

    /**
     * PUT /api/animais/{animal}: não altera o status (controlado pelo fluxo de adoção).
     */
    public function update(UpdateAnimalRequest $request, Animal $animal): AnimalResource
    {
        $animal->update($request->validated());

        return new AnimalResource($animal);
    }

    public function destroy(Animal $animal): Response
    {
        Gate::authorize('delete', $animal);

        // As solicitações guardam o histórico de adoções, então o animal não pode sumir.
        abort_if($animal->solicitacoes()->exists(), 409, 'O animal possui solicitações de adoção e não pode ser removido.');

        $animal->delete();

        return response()->noContent();
    }
}
