<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * RF08, 2026-09-09: não há mais cartel declarado. O cartel do atleta é sempre
 * derivado das lutas do próprio FightFlow (App\Support\CartelDoPerfil), então
 * as colunas de cache em `users` deixam de existir. Ver docs/DECISOES.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['cartel', 'vitorias', 'derrotas', 'empates']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('cartel')->default(0)->after('sexo');
            $table->unsignedInteger('vitorias')->default(0)->after('cartel');
            $table->unsignedInteger('derrotas')->default(0)->after('vitorias');
            $table->unsignedInteger('empates')->default(0)->after('derrotas');
        });
    }
};
