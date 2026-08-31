<?php

namespace App\Http\Controllers;

use App\Enums\OrigemLuta;
use App\Enums\StatusChaveamento;
use App\Enums\StatusInscricao;
use App\Http\Requests\LutaCasadaRequest;
use App\Jobs\GerarChaveamento;
use App\Models\Evento;
use App\Models\Luta;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ChaveamentoController extends Controller
{
    // Dispara o matchmaking. Enfileira o Job e volta na hora; o processamento
    // acontece no worker da fila.
    public function disparar(Evento $evento): JsonResponse
    {
        Gate::authorize('gerarChaveamento', $evento);

        $confirmadas = $evento->inscricoes()
            ->where('status', StatusInscricao::Confirmada)
            ->count();

        if ($confirmadas < 2) {
            throw ValidationException::withMessages([
                'inscricoes' => 'É preciso ao menos 2 inscrições confirmadas para gerar o chaveamento.',
            ]);
        }

        $evento->update([
            'chaveamento_status' => StatusChaveamento::Processando,
            'chaveamento_erro' => null,
        ]);

        GerarChaveamento::dispatch($evento);

        return response()->json([
            'chaveamento_status' => $evento->chaveamento_status,
        ], 202);
    }

    // Status do chaveamento e, quando existe, o resultado com os dados dos
    // atletas des-pseudonimizados (só o organizador dono chega aqui).
    public function mostrar(Evento $evento): JsonResponse
    {
        Gate::authorize('gerarChaveamento', $evento);

        return response()->json([
            'chaveamento_status' => $evento->chaveamento_status,
            'chaveamento_gerado_em' => $evento->chaveamento_gerado_em,
            'chaveamento_erro' => $evento->chaveamento_erro,
            'lutas' => $this->lutasDoEvento($evento),
            'lista_espera' => $this->listaEsperaDoEvento($evento),
        ]);
    }

    // Luta casada: par montado à mão pelo organizador, fora do algoritmo.
    public function criarLutaCasada(LutaCasadaRequest $request, Evento $evento): JsonResponse
    {
        Gate::authorize('gerarChaveamento', $evento);

        $luta = $evento->lutas()->create([
            'inscricao_a_id' => $request->integer('inscricao_a_id'),
            'inscricao_b_id' => $request->integer('inscricao_b_id'),
            'modalidade_id' => $request->integer('modalidade_id'),
            'categoria_peso_id' => null,
            'diferenca_cartel' => null,
            'origem' => OrigemLuta::Casada,
        ]);

        return response()->json($this->formatarLuta($this->carregarLuta($luta)), 201);
    }

    // Remove uma luta casada criada por engano. Lutas do algoritmo não se apagam
    // por aqui: mudam refazendo o chaveamento.
    public function removerLutaCasada(Luta $luta): JsonResponse
    {
        Gate::authorize('gerarChaveamento', $luta->evento);

        if ($luta->origem !== OrigemLuta::Casada) {
            throw ValidationException::withMessages([
                'luta' => 'Só lutas casadas podem ser removidas. Para alterar as lutas do algoritmo, refaça o chaveamento.',
            ]);
        }

        $luta->delete();

        return response()->json(null, 204);
    }

    private function lutasDoEvento(Evento $evento): array
    {
        return $evento->lutas()
            ->with($this->relacoesDaLuta())
            ->orderBy('id')
            ->get()
            ->map(fn (Luta $luta) => $this->formatarLuta($luta))
            ->all();
    }

    private function listaEsperaDoEvento(Evento $evento): array
    {
        return $evento->atletasEmEspera()
            ->with(['inscricao.atleta:id,name,cartel,vitorias,derrotas,empates', 'inscricao.modalidade:id,nome', 'inscricao.categoriaPeso:id,nome'])
            ->orderBy('entrou_em')
            ->get()
            ->map(fn ($item) => [
                'inscricao_id' => $item->inscricao_id,
                'motivo' => $item->motivo,
                'entrou_em' => $item->entrou_em,
                'atleta' => $this->dadosDoAtleta($item->inscricao),
                'modalidade' => $item->inscricao->modalidade?->only(['id', 'nome']),
                'categoria_peso' => $item->inscricao->categoriaPeso?->only(['id', 'nome']),
            ])
            ->all();
    }

    private function carregarLuta(Luta $luta): Luta
    {
        // fresh() em vez de load(): relê os atributos do banco também, senão os
        // defaults de coluna (status) ficam nulos no model recém-criado.
        return $luta->fresh($this->relacoesDaLuta());
    }

    private function relacoesDaLuta(): array
    {
        return [
            'inscricaoA.atleta:id,name,cartel,vitorias,derrotas,empates',
            'inscricaoB.atleta:id,name,cartel,vitorias,derrotas,empates',
            'modalidade:id,nome',
            'categoriaPeso:id,nome',
        ];
    }

    private function formatarLuta(Luta $luta): array
    {
        return [
            'id' => $luta->id,
            'origem' => $luta->origem,
            'status' => $luta->status,
            'diferenca_cartel' => $luta->diferenca_cartel,
            'modalidade' => $luta->modalidade?->only(['id', 'nome']),
            'categoria_peso' => $luta->categoriaPeso?->only(['id', 'nome']),
            'atleta_a' => $this->dadosDoAtleta($luta->inscricaoA),
            'atleta_b' => $this->dadosDoAtleta($luta->inscricaoB),
        ];
    }

    private function dadosDoAtleta($inscricao): ?array
    {
        $atleta = $inscricao?->atleta;

        if (! $atleta) {
            return null;
        }

        return [
            'inscricao_id' => $inscricao->id,
            'id' => $atleta->id,
            'nome' => $atleta->name,
            'cartel' => $atleta->cartel,
            'vitorias' => $atleta->vitorias,
            'derrotas' => $atleta->derrotas,
            'empates' => $atleta->empates,
        ];
    }
}
