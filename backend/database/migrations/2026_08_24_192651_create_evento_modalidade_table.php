<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evento_modalidade', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evento_id')->constrained('eventos')->cascadeOnDelete();
            $table->foreignId('modalidade_id')->constrained('modalidades')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['evento_id', 'modalidade_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evento_modalidade');
    }
};
