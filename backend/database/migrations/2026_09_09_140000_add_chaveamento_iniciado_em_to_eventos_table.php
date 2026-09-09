<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Marca quando o chaveamento entrou em "processando". Sem esse instante não há
 * como distinguir um Job que está rodando de um que nunca chegou a rodar (o
 * caso do worker da fila parado), e o evento fica em "processando" para sempre.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('eventos', function (Blueprint $table) {
            $table->timestamp('chaveamento_iniciado_em')->nullable()->after('chaveamento_status');
        });
    }

    public function down(): void
    {
        Schema::table('eventos', function (Blueprint $table) {
            $table->dropColumn('chaveamento_iniciado_em');
        });
    }
};
