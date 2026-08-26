<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('tipo_conta', ['competidor', 'competidor_responsavel', 'responsavel', 'organizador'])
                ->after('email');
            $table->string('cpf')->unique()->after('tipo_conta');
            $table->string('telefone')->nullable()->after('cpf');
            $table->date('data_nascimento')->after('telefone');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['tipo_conta', 'cpf', 'telefone', 'data_nascimento']);
        });
    }
};
