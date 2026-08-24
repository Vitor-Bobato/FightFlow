<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evento_categoria_peso', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evento_id')->constrained('eventos')->cascadeOnDelete();
            $table->foreignId('categoria_peso_id')->constrained('categorias_peso')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['evento_id', 'categoria_peso_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evento_categoria_peso');
    }
};
