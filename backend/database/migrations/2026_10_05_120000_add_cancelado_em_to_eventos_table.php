<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Marca quando o evento foi cancelado, para o painel do organizador poder
 * avisar quanto tempo falta para ele ser apagado em definitivo e para o
 * comando de expurgo saber o que já passou do prazo.
 *
 * Só a data é nova: "cancelado" continua sendo o `status`, e um evento que
 * volta a ser publicado tem a data limpa (regra no model, não aqui).
 *
 * O backfill usa `updated_at` como melhor aproximação disponível para os
 * cancelamentos que já existem: a data real não foi registrada em lugar
 * nenhum, e `updated_at` é a última vez que a linha mudou, que na prática é
 * o próprio cancelamento na massa de hoje.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('eventos', function (Blueprint $table) {
            $table->timestamp('cancelado_em')->nullable()->after('status');
        });

        DB::table('eventos')
            ->where('status', 'cancelado')
            ->whereNull('cancelado_em')
            ->update(['cancelado_em' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        Schema::table('eventos', function (Blueprint $table) {
            $table->dropColumn('cancelado_em');
        });
    }
};
