<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/**
 * Expurgo dos eventos cancelados fora do prazo, uma vez por dia.
 *
 * O agendamento so acontece de verdade se o host chamar `schedule:run` a cada
 * minuto por cron. Em desenvolvimento, e na demonstracao, o comando roda a mao
 * (`php artisan eventos:expurgar-cancelados`), que e o caminho exercitado pelos
 * testes. A exigencia de cron esta registrada em docs/PENDENCIAS.md.
 */
Schedule::command('eventos:expurgar-cancelados')
    ->daily()
    ->withoutOverlapping();
