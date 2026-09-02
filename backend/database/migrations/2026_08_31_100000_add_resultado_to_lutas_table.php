<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lutas', function (Blueprint $table) {
            // Resultado da luta (RF05). Nulo enquanto o organizador não registra.
            // Só faz sentido quando status = confirmada. O vencedor se resolve
            // pela inscricao_a_id / inscricao_b_id da própria luta.
            $table->enum('resultado', ['atleta_a', 'atleta_b', 'empate'])->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('lutas', function (Blueprint $table) {
            $table->dropColumn('resultado');
        });
    }
};
