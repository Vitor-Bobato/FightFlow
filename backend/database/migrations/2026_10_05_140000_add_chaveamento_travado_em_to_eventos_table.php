<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fecha o chaveamento contra o refazer. Travado, o organizador não consegue
 * mais rodar o matchmaking de novo naquele evento, porque as lutas já foram
 * divulgadas e os atletas já sabem quem enfrentam.
 *
 * A trava pega só o refazer. Confirmar e cancelar luta, editar uma luta,
 * acrescentar casada, registrar resultado e divulgar continuam, porque são as
 * saídas para o imprevisto de véspera.
 *
 * Sem backfill: nenhum chaveamento existente está travado, e travar é um ato
 * deliberado do organizador.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('eventos', function (Blueprint $table) {
            $table->timestamp('chaveamento_travado_em')->nullable()->after('chaveamento_publicado_em');
        });
    }

    public function down(): void
    {
        Schema::table('eventos', function (Blueprint $table) {
            $table->dropColumn('chaveamento_travado_em');
        });
    }
};
