<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categorias_peso', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->decimal('peso_minimo_kg', 5, 1)->nullable();
            $table->decimal('peso_maximo_kg', 5, 1)->nullable();
            $table->enum('sexo', ['masculino', 'feminino']);
            $table->string('faixa_etaria')->default('adulto');
            $table->foreignId('evento_personalizado_id')->nullable()->constrained('eventos')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categorias_peso');
    }
};
