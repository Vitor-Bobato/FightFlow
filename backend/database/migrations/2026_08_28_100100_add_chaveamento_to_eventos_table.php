<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('eventos', function (Blueprint $table) {
            $table->enum('chaveamento_status', ['nao_gerado', 'processando', 'concluido', 'erro'])
                ->default('nao_gerado')
                ->after('redes_sociais_evento');
            $table->dateTime('chaveamento_gerado_em')->nullable()->after('chaveamento_status');
            $table->text('chaveamento_erro')->nullable()->after('chaveamento_gerado_em');
        });
    }

    public function down(): void
    {
        Schema::table('eventos', function (Blueprint $table) {
            $table->dropColumn(['chaveamento_status', 'chaveamento_gerado_em', 'chaveamento_erro']);
        });
    }
};
