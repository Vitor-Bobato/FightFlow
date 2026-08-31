<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lutas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evento_id')->constrained('eventos')->cascadeOnDelete();
            $table->foreignId('inscricao_a_id')->constrained('inscricoes')->cascadeOnDelete();
            $table->foreignId('inscricao_b_id')->constrained('inscricoes')->cascadeOnDelete();
            $table->foreignId('modalidade_id')->constrained('modalidades');
            // Nula na luta casada, que ignora categoria de peso de propósito.
            $table->foreignId('categoria_peso_id')->nullable()->constrained('categorias_peso');
            $table->unsignedInteger('diferenca_cartel')->nullable();
            $table->enum('origem', ['algoritmo', 'casada']);
            // status pensando no RF05 (organizador confirma ou nega a luta gerada).
            $table->enum('status', ['pendente', 'confirmada', 'negada'])->default('pendente');
            $table->timestamps();

            $table->index(['evento_id', 'origem']);
            $table->index(['evento_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lutas');
    }
};
