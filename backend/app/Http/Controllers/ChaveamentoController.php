<?php

namespace App\Http\Controllers;

use App\Enums\OrigemLuta;
use App\Enums\StatusChaveamento;
use App\Enums\StatusEvento;
use App\Enums\StatusInscricao;
use App\Http\Requests\LutaCasadaRequest;
use App\Http\Requests\PublicarChaveamentoRequest;
use App\Http\Requests\ReabrirInscricoesRequest;
use App\Http\Requests\TravarChaveamentoRequest;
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

        // Depois que o evento acontece o card está fechado: o que resta ao
        // organizador é registrar o resultado das lutas que houve. Refazer o
        // pareamento aqui apagaria as lutas do algoritmo, e com elas o
        // histórico que alimenta o cartel dos atletas.
        $this->recusarSeJaOcorreu($evento, 'Não é possível gerar ou refazer o chaveamento de um evento que já aconteceu. Registre o resultado das lutas.');

        $this->recusarSeTravado($evento);

        $confirmadas = $evento->inscricoes()
            ->where('status', StatusInscricao::Confirmada)
            ->count();

        if ($confirmadas < 2) {
            throw ValidationException::withMessages([
                'inscricoes' => 'É preciso ao menos 2 inscrições confirmadas para gerar o chaveamento.',
            ]);
        }

        // Refazer o chaveamento tira o card do ar: as lutas vão mudar e o
        // público não pode vê-las trocando sem o organizador ter revisado.
        $evento->update([
            'chaveamento_status' => StatusChaveamento::Processando,
            'chaveamento_iniciado_em' => now(),
            'chaveamento_publicado_em' => null,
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
            'chaveamento_publicado' => $evento->chaveamentoPublicado(),
            'chaveamento_publicado_em' => $evento->chaveamento_publicado_em,
            'chaveamento_travado' => $evento->chaveamentoTravado(),
            'chaveamento_travado_em' => $evento->chaveamento_travado_em,
            'inscricoes_abertas' => $evento->inscricoesAbertas(),
            'inscricoes_fim' => $evento->inscricoes_fim,
            'chaveamento_erro' => $evento->chaveamento_erro,
            'lutas' => $this->lutasDoEvento($evento),
            'lista_espera' => $this->listaEsperaDoEvento($evento),
        ]);
    }

    /**
     * Divulga ou tira do ar o chaveamento. Gerar não divulga: até publicar, o
     * card não aparece no evento público, mesmo concluído. Despublicar existe
     * para o organizador conseguir voltar atrás sem refazer o pareamento.
     */
    public function publicacao(PublicarChaveamentoRequest $request, Evento $evento): JsonResponse
    {
        Gate::authorize('gerarChaveamento', $evento);

        if ($evento->chaveamento_status !== StatusChaveamento::Concluido) {
            throw ValidationException::withMessages([
                'publicado' => 'Só é possível divulgar um chaveamento concluído.',
            ]);
        }

        $publicar = $request->boolean('publicado');

        $evento->update([
            'chaveamento_publicado_em' => $publicar ? ($evento->chaveamento_publicado_em ?? now()) : null,
        ]);

        return response()->json([
            'chaveamento_publicado' => $evento->chaveamentoPublicado(),
            'chaveamento_publicado_em' => $evento->chaveamento_publicado_em,
        ]);
    }

    /**
     * Trava ou destrava o chaveamento. Travar fecha o card contra o refazer, e
     * só contra isso: confirmar e cancelar luta, editar luta, acrescentar
     * casada, registrar resultado e divulgar seguem liberados, porque são as
     * saídas para o imprevisto de véspera.
     *
     * Destravar existe de propósito, atrás de confirmação na tela: a trava
     * protege do acidente, não do arrependimento. Se o evento mudar de verdade,
     * o organizador não fica sem saída.
     */
    public function trava(TravarChaveamentoRequest $request, Evento $evento): JsonResponse
    {
        Gate::authorize('gerarChaveamento', $evento);

        if ($evento->chaveamento_status !== StatusChaveamento::Concluido) {
            throw ValidationException::withMessages([
                'travado' => 'Só é possível travar um chaveamento concluído.',
            ]);
        }

        $travar = $request->boolean('travado');

        $evento->update([
            'chaveamento_travado_em' => $travar ? ($evento->chaveamento_travado_em ?? now()) : null,
        ]);

        return response()->json([
            'chaveamento_travado' => $evento->chaveamentoTravado(),
            'chaveamento_travado_em' => $evento->chaveamento_travado_em,
        ]);
    }

    /**
     * Reabre a janela de inscrição, para o atleta de última hora conseguir se
     * inscrever pelo caminho normal. Existe porque o chaveamento travado tira o
     * refazer: sem isso, um imprevisto de véspera não teria como entrar no card.
     *
     * Mexe só em `inscricoes_fim`. O resto do fluxo de inscrição não muda,
     * porque `inscricoesAbertas()` já deriva dessa data.
     */
    public function reabrirInscricoes(ReabrirInscricoesRequest $request, Evento $evento): JsonResponse
    {
        Gate::authorize('gerarChaveamento', $evento);

        $this->recusarSeJaOcorreu($evento, 'Não é possível reabrir as inscrições de um evento que já aconteceu.');

        if ($evento->status !== StatusEvento::Publicado) {
            throw ValidationException::withMessages([
                'inscricoes_fim' => 'Só é possível reabrir as inscrições de um evento publicado.',
            ]);
        }

        $evento->update(['inscricoes_fim' => $request->date('inscricoes_fim')]);

        return response()->json([
            'inscricoes_fim' => $evento->inscricoes_fim,
            'inscricoes_abertas' => $evento->inscricoesAbertas(),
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

    /**
     * Barra as ações que mudam a composição do card depois que o evento
     * aconteceu. Divulgar e registrar resultado continuam liberados: são as
     * duas coisas que ainda fazem sentido num evento passado.
     */
    private function recusarSeJaOcorreu(Evento $evento, string $mensagem): void
    {
        if ($evento->jaOcorreu()) {
            throw ValidationException::withMessages(['evento' => $mensagem]);
        }
    }

    /**
     * Barra tudo que muda a composição do card enquanto o chaveamento está
     * travado: refazer, acrescentar e remover luta casada, confirmar, cancelar
     * e editar luta. Travado é congelado, e qualquer alteração passa por
     * destravar antes — que é um ato deliberado, com aviso na tela.
     *
     * Ficam de fora, porque não mudam a composição: registrar o resultado
     * (sem isso a trava inviabilizaria o fluxo depois do evento), divulgar e
     * tirar do ar, e reabrir as inscrições.
     */
    private function recusarSeTravado(Evento $evento): void
    {
        if ($evento->chaveamentoTravado()) {
            throw ValidationException::withMessages([
                'chaveamento' => 'O chaveamento está travado e as lutas não podem ser alteradas. '
                    .'Destrave antes de mexer no card.',
            ]);
        }
    }

    // Luta casada: par montado à mão pelo organizador, fora do algoritmo.
    public function criarLutaCasada(LutaCasadaRequest $request, Evento $evento): JsonResponse
    {
        Gate::authorize('gerarChaveamento', $evento);

        $this->recusarSeJaOcorreu($evento, 'Não é possível acrescentar luta a um evento que já aconteceu. Registre o resultado das lutas que houve.');

        $this->recusarSeTravado($evento);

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
