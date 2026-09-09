<?php

namespace App\Http\Controllers;

use App\Enums\OrigemLuta;
use App\Enums\StatusChaveamento;
use App\Enums\StatusInscricao;
use App\Http\Requests\LutaCasadaRequest;
use App\Http\Resources\LutaResource;
use App\Jobs\GerarChaveamento;
use App\Models\Evento;
use App\Models\Luta;
use App\Support\CartelDoPerfil;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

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
            'chaveamento_iniciado_em' => now(),
            'chaveamento_erro' => null,
        ]);

        try {
            GerarChaveamento::dispatch($evento);
        } catch (Throwable $e) {
            // O status já foi para "processando" acima. Se o enfileiramento
            // falhar (Redis fora do ar), não existe Job nenhum para concluir o
            // evento, e sem este catch ele ficaria travado nesse estado.
            Log::error('Falha ao enfileirar o chaveamento', [
                'evento_id' => $evento->id,
                'erro' => $e->getMessage(),
            ]);

            $evento->update([
                'chaveamento_status' => StatusChaveamento::Erro,
                'chaveamento_erro' => 'Não foi possível enfileirar o chaveamento. Verifique se o Redis está no ar.',
            ]);

            return response()->json([
                'message' => 'Não foi possível enfileirar o chaveamento. Verifique se o Redis está no ar.',
                'chaveamento_status' => $evento->chaveamento_status,
            ], 503);
        }

        return response()->json([
            'chaveamento_status' => $evento->chaveamento_status,
        ], 202);
    }

    // Status do chaveamento e, quando existe, o resultado com os dados dos
    // atletas des-pseudonimizados (só o organizador dono chega aqui).
    public function mostrar(Evento $evento): JsonResponse
    {
        Gate::authorize('gerarChaveamento', $evento);

        $this->destravarSeParado($evento);

        // Calcula o cartel de todos os atletas do evento numa consulta só,
        // preenchendo o cache que LutaResource e a lista de espera consomem.
        CartelDoPerfil::paraAtletas(
            $evento->inscricoes()->pluck('atleta_id')->all()
        );

        return response()->json([
            'chaveamento_status' => $evento->chaveamento_status,
            'chaveamento_gerado_em' => $evento->chaveamento_gerado_em,
            'chaveamento_erro' => $evento->chaveamento_erro,
            'lutas' => $this->lutasDoEvento($evento),
            'lista_espera' => $this->listaEsperaDoEvento($evento),
        ]);
    }

    /**
     * Um chaveamento parado em "processando" por tempo demais não está mais
     * sendo processado: ou o worker da fila não está rodando, ou o processo
     * morreu sem passar pelo `failed()` do Job. Marcar como erro é o que dá
     * saída ao organizador, que aí consegue tentar de novo pela tela.
     */
    private function destravarSeParado(Evento $evento): void
    {
        if ($evento->chaveamento_status !== StatusChaveamento::Processando) {
            return;
        }

        $iniciadoEm = $evento->chaveamento_iniciado_em;
        $limite = (int) config('matchmaking.travado_apos');

        // Sem instante de início o evento vem de antes desta coluna existir.
        // Cair no `updated_at` evita deixá-lo preso para sempre.
        $referencia = $iniciadoEm ?? $evento->updated_at;

        if ($referencia === null || $referencia->diffInSeconds(now()) < $limite) {
            return;
        }

        Log::warning('Chaveamento travado em processando', [
            'evento_id' => $evento->id,
            'iniciado_em' => $referencia->toDateTimeString(),
        ]);

        $evento->update([
            'chaveamento_status' => StatusChaveamento::Erro,
            'chaveamento_erro' => 'O processamento não respondeu no tempo esperado. '
                .'Confira se o worker da fila está rodando (php artisan queue:work redis) e tente de novo.',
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
            ->with(['inscricao.atleta:id,name', 'inscricao.modalidade:id,nome', 'inscricao.categoriaPeso:id,nome'])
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
        return LutaResource::relacoes();
    }

    private function formatarLuta(Luta $luta): array
    {
        return (new LutaResource($luta))->resolve();
    }

    private function dadosDoAtleta($inscricao): ?array
    {
        $atleta = $inscricao?->atleta;

        if (! $atleta) {
            return null;
        }

        $cartel = CartelDoPerfil::doAtleta($atleta);

        return [
            'inscricao_id' => $inscricao->id,
            'id' => $atleta->id,
            'nome' => $atleta->name,
            'cartel' => $cartel['vitorias'] + $cartel['derrotas'] + $cartel['empates'],
            'vitorias' => $cartel['vitorias'],
            'derrotas' => $cartel['derrotas'],
            'empates' => $cartel['empates'],
        ];
    }
}
