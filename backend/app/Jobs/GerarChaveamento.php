<?php

namespace App\Jobs;

use App\Enums\OrigemLuta;
use App\Enums\StatusChaveamento;
use App\Enums\StatusInscricao;
use App\Models\Evento;
use App\Services\PareamentoRunner;
use App\Support\CartelDoPerfil;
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
            // Worker é processo longo: zera o cache estático de cartel para não
            // reaproveitar número de um Job anterior.
            CartelDoPerfil::esquecer();

            $inscricoes = $this->evento->inscricoes()
                ->where('status', StatusInscricao::Confirmada)
                ->with('atleta:id')
                ->get();

            // Cartel = experiência do atleta no FightFlow (lutas de eventos já
            // ocorridos). Uma consulta só para todos.
            $carteis = CartelDoPerfil::paraAtletas($inscricoes->pluck('atleta_id')->all());

            $payload = $inscricoes->map(function ($inscricao) use ($carteis) {
                $c = $carteis[$inscricao->atleta_id] ?? ['vitorias' => 0, 'derrotas' => 0, 'empates' => 0];

                return [
                    'inscricao_id' => $inscricao->id,
                    'modalidade_id' => $inscricao->modalidade_id,
                    'categoria_peso_id' => $inscricao->categoria_peso_id,
                    'cartel' => $c['vitorias'] + $c['derrotas'] + $c['empates'],
                ];
            })->all();

            $resultado = $runner->executar($payload);

            $this->persistir($resultado);
        } catch (Throwable $e) {
            Log::error('Falha ao gerar chaveamento', [
                'evento_id' => $this->evento->id,
                'erro' => $e->getMessage(),
            ]);
            $this->marcarErro();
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
        Log::error('Job de chaveamento falhou', [
            'evento_id' => $this->evento->id,
            'erro' => $e?->getMessage(),
        ]);
        $this->marcarErro();
    }

    private function marcarErro(): void
    {
        $this->evento->update([
            'chaveamento_status' => StatusChaveamento::Erro,
            'chaveamento_erro' => Evento::ERRO_CHAVEAMENTO,
        ]);
    }
}
