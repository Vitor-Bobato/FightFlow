<?php

namespace App\Console\Commands;

use App\Models\Evento;
use Illuminate\Console\Command;

/**
 * Apaga em definitivo os eventos cancelados que passaram do prazo.
 *
 * Cancelar nao apaga: o evento fica visivel na aba de cancelados do painel do
 * organizador, avisando quanto tempo falta, para dar chance de descancelar ou
 * de consultar os dados. Vencido o prazo, a linha sai do banco de verdade
 * (`forceDelete`, nao o soft delete do "Excluir"), e as filhas vao junto pelo
 * cascade das chaves estrangeiras: inscricoes, lutas, lista de espera, os
 * pivos de modalidade e categoria, e as categorias personalizadas do evento.
 *
 * Nenhum cartel e afetado: `Evento::jaOcorreu()` nao conta cancelados, logo
 * luta de evento cancelado nunca entrou no cartel de ninguem.
 */
class ExpurgarEventosCancelados extends Command
{
    protected $signature = 'eventos:expurgar-cancelados
                            {--dias= : Prazo em dias desde o cancelamento (padrao: o do model)}
                            {--dry-run : Lista o que seria apagado, sem apagar}';

    protected $description = 'Apaga em definitivo os eventos cancelados ha mais de 30 dias';

    public function handle(): int
    {
        $dias = (int) ($this->option('dias') ?? Evento::DIAS_PARA_EXPURGO);

        if ($dias < 1) {
            $this->error('O prazo precisa ser de pelo menos 1 dia.');

            return self::FAILURE;
        }

        $eventos = Evento::expurgaveis($dias)->orderBy('cancelado_em')->get();

        if ($eventos->isEmpty()) {
            $this->info("Nenhum evento cancelado ha mais de {$dias} dias. Nada a apagar.");

            return self::SUCCESS;
        }

        $seco = $this->option('dry-run');

        $this->line($seco
            ? "Seriam apagados {$eventos->count()} evento(s) cancelado(s) ha mais de {$dias} dias:"
            : "Apagando {$eventos->count()} evento(s) cancelado(s) ha mais de {$dias} dias:");

        foreach ($eventos as $evento) {
            $this->line(sprintf(
                '  #%d %s (cancelado em %s)',
                $evento->id,
                $evento->nome,
                $evento->cancelado_em->format('d/m/Y'),
            ));

            if (! $seco) {
                $evento->forceDelete();
            }
        }

        if ($seco) {
            $this->comment('Nada foi apagado: --dry-run.');
        }

        return self::SUCCESS;
    }
}
