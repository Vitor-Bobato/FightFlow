<?php

namespace Tests\Feature\Inscricao;

use App\Models\Evento;
use App\Models\Inscricao;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InscricaoSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_persiste_inscricao_com_os_relacionamentos(): void
    {
        $inscricao = Inscricao::factory()->create();

        $this->assertDatabaseHas('inscricoes', ['id' => $inscricao->id]);
        $this->assertInstanceOf(User::class, $inscricao->atleta);
        $this->assertInstanceOf(Evento::class, $inscricao->evento);
        $this->assertSame($inscricao->atleta_id, $inscricao->inscrito_por_id);
    }

    public function test_indice_parcial_bloqueia_segunda_inscricao_ativa_no_mesmo_evento(): void
    {
        $primeira = Inscricao::factory()->create();

        $this->expectException(QueryException::class);

        Inscricao::factory()->create([
            'evento_id' => $primeira->evento_id,
            'atleta_id' => $primeira->atleta_id,
        ]);
    }

    public function test_indice_parcial_permite_reinscrever_depois_de_cancelar(): void
    {
        $primeira = Inscricao::factory()->cancelada()->create();

        $segunda = Inscricao::factory()->create([
            'evento_id' => $primeira->evento_id,
            'atleta_id' => $primeira->atleta_id,
        ]);

        $this->assertDatabaseCount('inscricoes', 2);
        $this->assertNotNull($segunda->id);
    }
}
