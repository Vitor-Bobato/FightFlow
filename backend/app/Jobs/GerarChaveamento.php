<?php

namespace App\Jobs;

use App\Enums\OrigemLuta;
use App\Enums\StatusChaveamento;
use App\Enums\StatusInscricao;
use App\Models\Evento;
use App\Services\PareamentoRunner;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class GerarChaveamento implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    // Sem retry automático: uma falha aqui costuma ser dado inconsistente ou
    // bug, não instabilidade transitória. O organizador vê o erro e reclica.
    public int $tries = 1;

    public function __construct(public Evento $evento) {}

    public function handle(PareamentoRunner $runner): void
    {
        try {
            $inscricoes = $this->evento->inscricoes()
                ->where('status', StatusInscricao::Confirmada)
                ->with('atleta:id,cartel')
                ->get();

            $payload = $inscricoes->map(fn ($inscricao) => [
                'inscricao_id' => $inscricao->id,
                'modalidade_id' => $inscricao->modalidade_id,
                'categoria_peso_id' => $inscricao->categoria_peso_id,
                'cartel' => (int) ($inscricao->atleta->cartel ?? 0),
            ])->all();

            $resultado = $runner->executar($payload);

            $this->persistir($resultado);
        } catch (Throwable $e) {
            Log::error('Falha ao gerar chaveamento', [
                'evento_id' => $this->evento->id,
                'erro' => $e->getMessage(),
            ]);
            $this->marcarErro($e->getMessage());
        }
    }

    private function persistir(array $resultado): void
    {
        DB::transaction(function () use ($resultado) {
            // Recomeça as lutas do algoritmo e a lista de espera do zero,
            // preservando as lutas casadas (decisão manual do organizador).
            $this->evento->lutas()->where('origem', OrigemLuta::Algoritmo)->delete();
            $this->evento->atletasEmEspera()->delete();

            foreach ($resultado['lutas'] as $luta) {
                $this->evento->lutas()->create([
                    'inscricao_a_id' => $luta['inscricao_a'],
                    'inscricao_b_id' => $luta['inscricao_b'],
                    'modalidade_id' => $luta['modalidade_id'],
                    'categoria_peso_id' => $luta['categoria_peso_id'],
                    'diferenca_cartel' => $luta['diferenca_cartel'],
                    'origem' => OrigemLuta::Algoritmo,
                ]);
            }

            foreach ($resultado['lista_espera'] as $pendente) {
                $this->evento->atletasEmEspera()->create([
                    'inscricao_id' => $pendente['inscricao_id'],
                    'motivo' => $pendente['motivo'],
                    'entrou_em' => now(),
                ]);
            }

            $this->evento->update([
                'chaveamento_status' => StatusChaveamento::Concluido,
                'chaveamento_gerado_em' => now(),
                'chaveamento_erro' => null,
            ]);
        });
    }

    public function failed(?Throwable $e): void
    {
        $this->marcarErro($e?->getMessage() ?? 'Erro desconhecido ao gerar o chaveamento.');
    }

    private function marcarErro(string $mensagem): void
    {
        $this->evento->update([
            'chaveamento_status' => StatusChaveamento::Erro,
            'chaveamento_erro' => $mensagem,
        ]);
    }
}
