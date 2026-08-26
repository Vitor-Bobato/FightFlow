<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('responsavel_atleta', function (Blueprint $table) {
            $table->id();
            $table->foreignId('responsavel_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('atleta_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['responsavel_id', 'atleta_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('responsavel_atleta');
    }
};
