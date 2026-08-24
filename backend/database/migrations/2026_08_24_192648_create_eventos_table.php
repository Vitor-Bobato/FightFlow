<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eventos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organizador_id')->constrained('users');
            $table->string('nome');
            $table->text('descricao')->nullable();
            $table->string('local');
            $table->date('data_inicio');
            $table->dateTime('inscricoes_inicio');
            $table->dateTime('inscricoes_fim');
            $table->unsignedInteger('limite_vagas')->nullable();
            $table->decimal('taxa_inscricao', 8, 2)->nullable();
            $table->enum('status', ['rascunho', 'publicado', 'cancelado'])->default('rascunho');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eventos');
    }
};
