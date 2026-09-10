<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Separa gerar o chaveamento de divulgá-lo. O organizador gera, revisa e só
 * publica quando quiser; enquanto `chaveamento_publicado_em` for nulo o card
 * não aparece para o público, mesmo com o chaveamento concluído.
 *
 * O backfill marca como publicado tudo que já está concluído, que era o
 * comportamento até aqui: chaveamento pronto era chaveamento visível.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('eventos', function (Blueprint $table) {
            $table->timestamp('chaveamento_publicado_em')->nullable()->after('chaveamento_gerado_em');
        });

        DB::table('eventos')
            ->where('chaveamento_status', 'concluido')
            ->update(['chaveamento_publicado_em' => DB::raw('COALESCE(chaveamento_gerado_em, NOW())')]);
    }

    public function down(): void
    {
        Schema::table('eventos', function (Blueprint $table) {
            $table->dropColumn('chaveamento_publicado_em');
        });
    }
};
