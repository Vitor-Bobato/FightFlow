<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inscricoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evento_id')->constrained('eventos')->cascadeOnDelete();
            $table->foreignId('atleta_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('inscrito_por_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('modalidade_id')->constrained('modalidades');
            $table->foreignId('categoria_peso_id')->constrained('categorias_peso');
            $table->enum('status', ['pendente', 'confirmada', 'cancelada'])->default('pendente');
            $table->boolean('aceite_termo_aptidao');
            $table->dateTime('data_inscricao');
            $table->string('academia_declarada', 120)->nullable();
            $table->decimal('valor_taxa', 8, 2)->nullable();
            $table->dateTime('pagamento_confirmado_em')->nullable();
            $table->dateTime('cancelada_em')->nullable();
            $table->foreignId('cancelada_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('motivo_cancelamento')->nullable();
            $table->timestamps();

            $table->index(['evento_id', 'status']);
        });

        // Índice único parcial: uma inscrição ativa por atleta por evento, permitindo
        // cancelar e se inscrever de novo. O schema builder do Laravel não expressa
        // índice parcial, por isso o DB::statement.
        DB::statement(
            'CREATE UNIQUE INDEX inscricoes_atleta_evento_ativa_unique '.
            "ON inscricoes (atleta_id, evento_id) WHERE status <> 'cancelada'"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('inscricoes');
    }
};
