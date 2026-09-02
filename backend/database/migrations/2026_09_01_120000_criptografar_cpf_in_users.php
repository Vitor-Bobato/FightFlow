<?php

use App\Support\Cpf;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * RNF04: o CPF deixa de ser texto puro no banco.
 *
 * - `cpf` passa a guardar o valor criptografado (cast `encrypted` do model,
 *   AES-256-GCM sobre a APP_KEY). Não cabe mais em varchar(255), vira `text`.
 * - `cpf_hash` é o blind index: HMAC-SHA256 determinístico do CPF, com índice
 *   único, para garantir "um CPF por conta" e permitir a busca na validação
 *   sem descriptografar a coluna.
 *
 * Ver docs/DECISOES.md (seção RNF04) e docs/GOTCHAS.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('cpf_hash', 64)->nullable()->after('cpf');
            $table->dropUnique(['cpf']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->text('cpf')->change();
        });

        // Backfill dos usuários já cadastrados: gera o blind index a partir do
        // CPF em claro e regrava `cpf` criptografado.
        DB::table('users')->orderBy('id')->lazy()->each(function ($usuario) {
            if (blank($usuario->cpf)) {
                return;
            }

            $digitos = Cpf::apenasDigitos($usuario->cpf);

            DB::table('users')->where('id', $usuario->id)->update([
                'cpf' => Crypt::encryptString($digitos),
                'cpf_hash' => Cpf::hash($digitos),
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('cpf_hash', 64)->nullable(false)->change();
            $table->unique('cpf_hash');
        });
    }

    public function down(): void
    {
        // Descriptografa `cpf` de volta para texto puro e remove o blind index.
        DB::table('users')->orderBy('id')->lazy()->each(function ($usuario) {
            if (blank($usuario->cpf)) {
                return;
            }

            try {
                $puro = Crypt::decryptString($usuario->cpf);
            } catch (Throwable) {
                $puro = $usuario->cpf;
            }

            DB::table('users')->where('id', $usuario->id)->update(['cpf' => $puro]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['cpf_hash']);
            $table->dropColumn('cpf_hash');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('cpf')->change();
            $table->unique('cpf');
        });
    }
};
