<?php

namespace App\Http\Controllers;

use App\Enums\MotivoCancelamentoLuta;
use App\Enums\OrigemLuta;
use App\Enums\ResultadoLuta;
use App\Enums\StatusLuta;
use App\Http\Requests\ConfirmarLutaRequest;
use App\Http\Requests\EditarLutaRequest;
use App\Http\Requests\RegistrarResultadoLutaRequest;
use App\Http\Resources\LutaResource;
use App\Models\Luta;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

// RF05: o organizador confirma ou cancela cada luta gerada e, depois que o
// evento acontece, registra o vencedor das confirmadas. Também remove luta
// casada criada por engano (RF03).
class LutaController extends Controller
{
    /**
     * Travado, o card está congelado: nada que mude quem luta com quem passa.
     * Registrar o resultado fica de fora porque não muda a composição, e sem
     * essa exceção a trava inviabilizaria o fluxo depois do evento.
     */
    private function recusarSeTravado(Luta $luta): void
    {
        if ($luta->evento->chaveamentoTravado()) {
            throw ValidationException::withMessages([
                'chaveamento' => 'O chaveamento está travado e as lutas não podem ser alteradas. '
                    .'Destrave antes de mexer no card.',
            ]);
        }
    }

    public function confirmar(ConfirmarLutaRequest $request, Luta $luta): JsonResponse
    {
        Gate::authorize('gerenciar', $luta);

        $this->recusarSeTravado($luta);

        $status = $request->enum('status', StatusLuta::class);
        $cancelando = $status === StatusLuta::Cancelada;

        $luta->update([
            'status' => $status,
            // Confirmar descarta um resultado já registrado. Cancelar guarda o
            // motivo (opcional); voltar a confirmar limpa o motivo.
            'resultado' => $status === StatusLuta::Confirmada ? $luta->resultado : null,
            'motivo_cancelamento' => $cancelando
                ? $request->enum('motivo_cancelamento', MotivoCancelamentoLuta::class)
                : null,
            'motivo_cancelamento_outro' => $cancelando ? $request->input('motivo_cancelamento_outro') : null,
        ]);

        return $this->resposta($luta);
    }

    public function registrarResultado(RegistrarResultadoLutaRequest $request, Luta $luta): JsonResponse
    {
        Gate::authorize('gerenciar', $luta);

        if ($luta->status !== StatusLuta::Confirmada) {
            throw ValidationException::withMessages([
                'resultado' => 'Só é possível registrar o resultado de uma luta confirmada.',
            ]);
        }

        // O resultado só entra depois que o evento acontece: a partir do dia
        // seguinte à data do evento, a mesma regra que libera o resultado no
        // card público e conta o cartel.
        if (! $luta->evento->jaOcorreu()) {
            throw ValidationException::withMessages([
                'resultado' => 'O resultado só pode ser registrado depois que o evento acontece.',
            ]);
        }

        $luta->update(['resultado' => $request->enum('resultado', ResultadoLuta::class)]);

        return $this->resposta($luta);
    }

    /**
     * Edição completa de uma luta já estabelecida (decisão do Vitor em
     * 2026-10-05). Resolve o imprevisto de véspera — lesão, desistência, atleta
     * de última hora — sem obrigar a refazer o pareamento inteiro. Com o
     * chaveamento travado é preciso destravar antes: travado é congelado.
     *
     * A luta editada passa a valer como decisão manual do organizador, e não
     * mais como saída do algoritmo. Isso é honesto e é o que a protege: o Job
     * apaga só as lutas de `origem = algoritmo` ao refazer, então sem a troca
     * de origem uma luta corrigida à mão evaporaria num refazer depois de
     * destravar.
     */
    public function editar(EditarLutaRequest $request, Luta $luta): JsonResponse
    {
        Gate::authorize('gerenciar', $luta);

        $this->recusarSeTravado($luta);

        // Mesma regra de 2026-09-10: depois do evento, a composição do card não
        // muda mais, porque é dela que sai o cartel dos atletas.
        if ($luta->evento->jaOcorreu()) {
            throw ValidationException::withMessages([
                'luta' => 'O evento já aconteceu e a luta não pode mais ser alterada. '
                    .'Uma luta que não saiu deve ser cancelada, com o motivo.',
            ]);
        }

        // Trocar os atletas de uma luta com resultado deixaria o resultado
        // órfão, apontando para um confronto que não é mais aquele.
        if ($luta->resultado !== null) {
            throw ValidationException::withMessages([
                'luta' => 'Esta luta já tem resultado registrado e não pode ser alterada.',
            ]);
        }

        $luta->update([
            'inscricao_a_id' => $request->integer('inscricao_a_id'),
            'inscricao_b_id' => $request->integer('inscricao_b_id'),
            'modalidade_id' => $request->integer('modalidade_id'),
            'categoria_peso_id' => $request->input('categoria_peso_id'),
            'origem' => OrigemLuta::Casada,
            'diferenca_cartel' => null,
        ]);

        return $this->resposta($luta);
    }

    // Remove uma luta casada criada por engano. Lutas do algoritmo não se apagam
    // por aqui: mudam refazendo o chaveamento.
    public function removerCasada(Luta $luta): JsonResponse
    {
        Gate::authorize('gerenciar', $luta);

        $this->recusarSeTravado($luta);

        if ($luta->origem !== OrigemLuta::Casada) {
            throw ValidationException::withMessages([
                'luta' => 'Só lutas casadas podem ser removidas. Para alterar as lutas do algoritmo, refaça o chaveamento.',
            ]);
        }

        // Apagar a luta de um evento passado sumiria com o registro de um
        // confronto que aconteceu. Uma luta que não saiu se cancela, com
        // motivo, que é o que preserva o histórico.
        if ($luta->evento->jaOcorreu()) {
            throw ValidationException::withMessages([
                'luta' => 'O evento já aconteceu. Uma luta que não saiu deve ser cancelada, com o motivo, em vez de removida.',
            ]);
        }

        $luta->delete();

        return response()->json(null, 204);
    }

    private function resposta(Luta $luta): JsonResponse
    {
        return response()->json(new LutaResource($luta->fresh(LutaResource::relacoes())));
    }
}
