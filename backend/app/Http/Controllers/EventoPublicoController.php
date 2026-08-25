<?php

namespace App\Http\Controllers;

use App\Http\Resources\EventoPublicoResource;
use App\Models\Evento;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EventoPublicoController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filtros = $request->validate([
            'modalidade_id' => ['nullable', 'integer', 'exists:modalidades,id'],
            'data' => ['nullable', 'date'],
            'status' => ['nullable', 'in:ativo,encerrado'],
        ]);

        $query = Evento::with(['organizador', 'modalidades', 'categoriasPeso']);

        if (($filtros['status'] ?? 'ativo') === 'encerrado') {
            $query->encerrados();
        } else {
            $query->ativos();
        }

        if (! empty($filtros['modalidade_id'])) {
            $query->whereHas('modalidades', function ($query) use ($filtros) {
                $query->where('modalidades.id', $filtros['modalidade_id']);
            });
        }

        if (! empty($filtros['data'])) {
            $query->whereDate('data_inicio', '>=', $filtros['data']);
        }

        return EventoPublicoResource::collection($query->get());
    }
}
