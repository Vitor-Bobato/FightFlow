<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// RF05, Sprint 7: o "negar luta" virou "cancelar luta" (termo do Vitor, mais
// próximo do cancelamento de inscrição do RF07), e o organizador pode registrar
// um motivo opcional (lista pré-definida mais "outro" com texto livre).
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE lutas DROP CONSTRAINT lutas_status_check');
        DB::statement("ALTER TABLE lutas ADD CONSTRAINT lutas_status_check CHECK (status IN ('pendente', 'confirmada', 'cancelada'))");

        Schema::table('lutas', function (Blueprint $table) {
            $table->enum('motivo_cancelamento', [
                'atleta_ausente',
                'lesao',
                'desistencia',
                'reprovado_pesagem',
                'problema_pareamento',
                'outro',
            ])->nullable()->after('resultado');
            $table->text('motivo_cancelamento_outro')->nullable()->after('motivo_cancelamento');
        });
    }

    public function down(): void
    {
        Schema::table('lutas', function (Blueprint $table) {
            $table->dropColumn(['motivo_cancelamento', 'motivo_cancelamento_outro']);
        });

        DB::statement("UPDATE lutas SET status = 'negada' WHERE status = 'cancelada'");
        DB::statement('ALTER TABLE lutas DROP CONSTRAINT lutas_status_check');
        DB::statement("ALTER TABLE lutas ADD CONSTRAINT lutas_status_check CHECK (status IN ('pendente', 'confirmada', 'negada'))");
    }
};
