<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // cartel = total de lutas, é o único que o matchmaking usa.
            // vitorias/derrotas/empates existem para o cartel exibido ao atleta
            // e a terceiros. Enquanto o RF05 não registra o vencedor de cada
            // luta, os quatro são preenchidos pelo DevSeeder.
            $table->unsignedInteger('cartel')->default(0)->after('sexo');
            $table->unsignedInteger('vitorias')->default(0)->after('cartel');
            $table->unsignedInteger('derrotas')->default(0)->after('vitorias');
            $table->unsignedInteger('empates')->default(0)->after('derrotas');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['cartel', 'vitorias', 'derrotas', 'empates']);
        });
    }
};
