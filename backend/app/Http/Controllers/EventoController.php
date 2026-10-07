<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEventoRequest;
use App\Http\Requests\UpdateEventoRequest;
use App\Models\Evento;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class EventoController extends Controller
{
    /**
     * As quatro vistas do painel do organizador. Juntas cobrem todos os
     * eventos dele sem se sobrepor, porque "ativos" e "passados" dividem os
     * publicados pela data e as outras duas sao status fechados.
     */
    private const VISTAS = ['ativos', 'rascunhos', 'passados', 'cancelados'];

    /**
     * O evento diz quem organiza, e nada além disso. O `$hidden` do `User` cobre
     * senha e CPF, mas não e-mail, telefone e data de nascimento, e `view` é
     * liberada para qualquer autenticado: sem este recorte, o contato pessoal de
     * qualquer organizador sairia para qualquer conta logada. O contato do
     * evento é outro campo (`telefone_evento`, `email_evento`), público de
     * propósito. Mesmo recorte que os endpoints de inscrição já usam.
     */
    private const RELACOES = ['organizador:id,name', 'modalidades', 'categoriasPeso'];

    /**
     * Painel do organizador: so os eventos de quem pediu, numa vista por vez.
     * O que esta por vir vem do mais proximo para o mais distante; o que ja
     * passou vem do mais recente, que e o que o organizador procura.
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Evento::class);

        $filtros = $request->validate([
            'vista' => ['nullable', 'in:'.implode(',', self::VISTAS)],
        ]);

        $vista = $filtros['vista'] ?? 'ativos';

        $eventos = Evento::with(self::RELACOES)
            ->where('organizador_id', $request->user()->id)
            ->when($vista === 'ativos', fn (Builder $query) => $query->ativos()->orderBy('data_inicio'))
            ->when($vista === 'rascunhos', fn (Builder $query) => $query->rascunhos()->orderBy('data_inicio'))
            ->when($vista === 'passados', fn (Builder $query) => $query->jaOcorridos()->orderByDesc('data_inicio'))
            ->when($vista === 'cancelados', fn (Builder $query) => $query->cancelados()->orderByDesc('cancelado_em'))
            ->get();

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

        $evento->load(self::RELACOES);

        return response()->json($evento, 201);
    }

    public function show(Evento $evento): JsonResponse
    {
        Gate::authorize('view', $evento);

        $evento->load(self::RELACOES);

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

        $evento->load(self::RELACOES);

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
