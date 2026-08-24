<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEventoRequest;
use App\Http\Requests\UpdateEventoRequest;
use App\Models\Evento;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class EventoController extends Controller
{
    public function index(): JsonResponse
    {
        Gate::authorize('viewAny', Evento::class);

        $eventos = Evento::with(['organizador', 'modalidades', 'categoriasPeso'])->get();

        return response()->json($eventos);
    }

    public function store(StoreEventoRequest $request): JsonResponse
    {
        Gate::authorize('create', Evento::class);

        $evento = Evento::create([
            ...$request->safe()->except(['modalidade_ids', 'categoria_peso_ids', 'categorias_peso_personalizadas']),
            'organizador_id' => $request->user()->id,
        ]);

        $evento->modalidades()->attach($request->input('modalidade_ids'));

        if ($request->filled('categoria_peso_ids')) {
            $evento->categoriasPeso()->attach($request->input('categoria_peso_ids'));
        }

        $this->criarCategoriasPersonalizadas($evento, $request->input('categorias_peso_personalizadas', []));

        $evento->load(['organizador', 'modalidades', 'categoriasPeso']);

        return response()->json($evento, 201);
    }

    public function show(Evento $evento): JsonResponse
    {
        Gate::authorize('view', $evento);

        $evento->load(['organizador', 'modalidades', 'categoriasPeso']);

        return response()->json($evento);
    }

    public function update(UpdateEventoRequest $request, Evento $evento): JsonResponse
    {
        Gate::authorize('update', $evento);

        $evento->update($request->safe()->except(['modalidade_ids', 'categoria_peso_ids', 'categorias_peso_personalizadas']));

        if ($request->has('modalidade_ids')) {
            $evento->modalidades()->sync($request->input('modalidade_ids'));
        }

        if ($request->has('categoria_peso_ids')) {
            $evento->categoriasPeso()->sync($request->input('categoria_peso_ids'));
        }

        $this->criarCategoriasPersonalizadas($evento, $request->input('categorias_peso_personalizadas', []));

        $evento->load(['organizador', 'modalidades', 'categoriasPeso']);

        return response()->json($evento);
    }

    public function destroy(Evento $evento): JsonResponse
    {
        Gate::authorize('delete', $evento);

        $evento->delete();

        return response()->json(null, 204);
    }

    private function criarCategoriasPersonalizadas(Evento $evento, array $categorias): void
    {
        foreach ($categorias as $categoria) {
            $nova = $evento->categoriasPersonalizadas()->create($categoria);
            $evento->categoriasPeso()->attach($nova->id);
        }
    }
}
