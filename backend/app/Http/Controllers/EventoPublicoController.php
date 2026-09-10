<?php

namespace App\Http\Controllers;

use App\Enums\StatusEvento;
use App\Http\Resources\EventoPublicoDetalheResource;
use App\Http\Resources\EventoPublicoResource;
use App\Models\Evento;
use App\Support\CartelDoPerfil;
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

    // Detalhe de um evento, público. Rascunho não aparece (nunca foi publicado);
    // se o organizador já divulgou o chaveamento, devolve o card (lutas e lista
    // de espera) com os nomes dos atletas — resultado só depois que o evento
    // acontece. Chaveamento gerado mas não divulgado não sai daqui.
    public function mostrar(Evento $evento): EventoPublicoDetalheResource
    {
        abort_if($evento->status === StatusEvento::Rascunho, 404);

        $evento->load(['organizador', 'modalidades', 'categoriasPeso']);

        if ($evento->chaveamentoPublicado()) {
            $evento->load([
                'lutas' => fn ($query) => $query->orderBy('id'),
                'lutas.inscricaoA.atleta:id,name',
                'lutas.inscricaoB.atleta:id,name',
                'lutas.modalidade:id,nome',
                'lutas.categoriaPeso:id,nome',
                'atletasEmEspera.inscricao.atleta:id,name',
                'atletasEmEspera.inscricao.modalidade:id,nome',
                'atletasEmEspera.inscricao.categoriaPeso:id,nome',
            ]);

            CartelDoPerfil::paraAtletas($evento->inscricoes()->pluck('atleta_id')->all());
        }

        return new EventoPublicoDetalheResource($evento);
    }
}
