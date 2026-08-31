<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Atletas que não fecharam par numa geração de chaveamento. A tabela é
        // apagada e reconstruída a cada novo disparo do algoritmo.
        Schema::create('lista_espera', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evento_id')->constrained('eventos')->cascadeOnDelete();
            $table->foreignId('inscricao_id')->constrained('inscricoes')->cascadeOnDelete();
            $table->enum('motivo', ['sozinho_na_categoria', 'cartel_incompativel', 'sem_par_disponivel']);
            $table->dateTime('entrou_em');
            $table->timestamps();

            $table->unique(['evento_id', 'inscricao_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lista_espera');
    }
};
