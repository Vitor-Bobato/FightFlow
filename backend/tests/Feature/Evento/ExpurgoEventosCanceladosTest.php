<?php

namespace Tests\Feature\Evento;

use App\Enums\StatusEvento;
use App\Enums\StatusInscricao;
use App\Models\Evento;
use App\Models\Inscricao;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * O ciclo de vida do evento cancelado: o cancelamento carimba a data, o painel
 * conta quanto falta, e o comando `eventos:expurgar-cancelados` apaga em
 * definitivo o que passou do prazo.
 */
class ExpurgoEventosCanceladosTest extends TestCase
{
    use RefreshDatabase;

    private function evento(array $atributos = []): Evento
    {
        return Evento::factory()->create($atributos);
    }

    public function test_cancelar_carimba_a_data(): void
    {
        $evento = $this->evento(['status' => StatusEvento::Publicado]);
        $this->assertNull($evento->cancelado_em);

        $evento->update(['status' => StatusEvento::Cancelado]);

        $this->assertNotNull($evento->fresh()->cancelado_em);
        $this->assertTrue($evento->fresh()->cancelado_em->isToday());
    }

    public function test_evento_criado_ja_cancelado_tambem_carimba(): void
    {
        $evento = $this->evento(['status' => StatusEvento::Cancelado]);

        $this->assertNotNull($evento->cancelado_em);
    }

    public function test_descancelar_limpa_a_data(): void
    {
        $evento = $this->evento(['status' => StatusEvento::Cancelado]);
        $this->assertNotNull($evento->cancelado_em);

        $evento->update(['status' => StatusEvento::Publicado]);

        $this->assertNull($evento->fresh()->cancelado_em);
    }

    public function test_data_de_cancelamento_ja_gravada_nao_e_sobrescrita(): void
    {
        $antes = now()->subDays(10)->startOfDay();

        $evento = $this->evento([
            'status' => StatusEvento::Cancelado,
            'cancelado_em' => $antes,
        ]);

        $evento->update(['nome' => 'Nome novo']);

        $this->assertSame($antes->toDateString(), $evento->fresh()->cancelado_em->toDateString());
    }

    public function test_dias_para_expurgo_conta_do_cancelamento_e_nao_fica_negativo(): void
    {
        $semCancelamento = $this->evento(['status' => StatusEvento::Publicado]);
        $this->assertNull($semCancelamento->dias_para_expurgo);

        $hoje = $this->evento(['status' => StatusEvento::Cancelado]);
        $this->assertSame(Evento::DIAS_PARA_EXPURGO, $hoje->dias_para_expurgo);

        $naMetade = $this->evento([
            'status' => StatusEvento::Cancelado,
            'cancelado_em' => now()->subDays(10),
        ]);
        $this->assertSame(Evento::DIAS_PARA_EXPURGO - 10, $naMetade->dias_para_expurgo);

        $vencido = $this->evento([
            'status' => StatusEvento::Cancelado,
            'cancelado_em' => now()->subDays(Evento::DIAS_PARA_EXPURGO + 15),
        ]);
        $this->assertSame(0, $vencido->dias_para_expurgo);
    }

    public function test_comando_apaga_os_vencidos_e_preserva_os_que_estao_no_prazo(): void
    {
        $vencido = $this->evento([
            'status' => StatusEvento::Cancelado,
            'cancelado_em' => now()->subDays(Evento::DIAS_PARA_EXPURGO + 1),
        ]);
        $noPrazo = $this->evento([
            'status' => StatusEvento::Cancelado,
            'cancelado_em' => now()->subDays(Evento::DIAS_PARA_EXPURGO - 1),
        ]);
        $publicado = $this->evento(['status' => StatusEvento::Publicado]);
        $rascunho = $this->evento(['status' => StatusEvento::Rascunho]);

        $this->artisan('eventos:expurgar-cancelados')->assertSuccessful();

        $this->assertDatabaseMissing('eventos', ['id' => $vencido->id]);
        $this->assertDatabaseHas('eventos', ['id' => $noPrazo->id]);
        $this->assertDatabaseHas('eventos', ['id' => $publicado->id]);
        $this->assertDatabaseHas('eventos', ['id' => $rascunho->id]);
    }

    public function test_comando_apaga_de_verdade_e_nao_por_soft_delete(): void
    {
        $vencido = $this->evento([
            'status' => StatusEvento::Cancelado,
            'cancelado_em' => now()->subDays(Evento::DIAS_PARA_EXPURGO + 1),
        ]);

        $this->artisan('eventos:expurgar-cancelados')->assertSuccessful();

        $this->assertSame(0, Evento::withTrashed()->where('id', $vencido->id)->count());
    }

    public function test_expurgo_leva_as_inscricoes_do_evento_junto(): void
    {
        $organizador = User::factory()->organizador()->create();
        $atleta = User::factory()->competidor()->create();

        $vencido = Evento::factory()->for($organizador, 'organizador')->create([
            'status' => StatusEvento::Cancelado,
            'cancelado_em' => now()->subDays(Evento::DIAS_PARA_EXPURGO + 1),
        ]);

        $modalidade = $vencido->modalidades()->create(['nome' => 'Muay Thai']);
        $categoria = $vencido->categoriasPeso()->create(['nome' => 'Peso Leve', 'sexo' => 'masculino']);

        $inscricao = Inscricao::create([
            'evento_id' => $vencido->id,
            'atleta_id' => $atleta->id,
            'inscrito_por_id' => $atleta->id,
            'modalidade_id' => $modalidade->id,
            'categoria_peso_id' => $categoria->id,
            'status' => StatusInscricao::Cancelada,
            'data_inscricao' => now()->subDays(60),
            'aceite_termo_aptidao' => true,
        ]);

        $this->artisan('eventos:expurgar-cancelados')->assertSuccessful();

        $this->assertDatabaseMissing('eventos', ['id' => $vencido->id]);
        $this->assertDatabaseMissing('inscricoes', ['id' => $inscricao->id]);
    }

    public function test_dry_run_lista_sem_apagar(): void
    {
        $vencido = $this->evento([
            'status' => StatusEvento::Cancelado,
            'cancelado_em' => now()->subDays(Evento::DIAS_PARA_EXPURGO + 1),
        ]);

        $this->artisan('eventos:expurgar-cancelados', ['--dry-run' => true])
            ->expectsOutputToContain($vencido->nome)
            ->assertSuccessful();

        $this->assertDatabaseHas('eventos', ['id' => $vencido->id]);
    }

    public function test_prazo_pode_ser_sobrescrito_na_chamada(): void
    {
        $evento = $this->evento([
            'status' => StatusEvento::Cancelado,
            'cancelado_em' => now()->subDays(5),
        ]);

        $this->artisan('eventos:expurgar-cancelados', ['--dias' => 3])->assertSuccessful();

        $this->assertDatabaseMissing('eventos', ['id' => $evento->id]);
    }

    public function test_prazo_invalido_falha(): void
    {
        $this->artisan('eventos:expurgar-cancelados', ['--dias' => 0])->assertFailed();
    }

    public function test_comando_sem_nada_a_apagar_termina_bem(): void
    {
        $this->evento(['status' => StatusEvento::Publicado]);

        $this->artisan('eventos:expurgar-cancelados')
            ->expectsOutputToContain('Nada a apagar')
            ->assertSuccessful();
    }
}
