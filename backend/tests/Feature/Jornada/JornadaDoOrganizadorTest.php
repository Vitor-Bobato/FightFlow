<?php

namespace Tests\Feature\Jornada;

use App\Enums\OrigemLuta;
use App\Enums\StatusEvento;
use App\Models\CategoriaPeso;
use App\Models\Evento;
use App\Models\Modalidade;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Sprint 9 — jornadas que atravessam as capacidades novas (divulgação, trava,
 * edição de luta, expurgo) e os caminhos menos percorridos pela suíte.
 *
 * O alvo aqui são costuras que um teste de requisito isolado não alcança: o
 * responsável inscrevendo um vinculado e o cartel indo para o atleta certo; a
 * luta casada contando no cartel como qualquer outra; evento cancelado não
 * contaminando o cartel de ninguém; e o expurgo apagando um evento sem levar
 * junto a história de quem lutou em outro.
 *
 * Como em `JornadaDoAtletaTest`, tudo por HTTP e com `actingAs`, porque a
 * jornada alterna de usuário (GOTCHAS, armadilha 11).
 */
class JornadaDoOrganizadorTest extends TestCase
{
    use RefreshDatabase;

    private Modalidade $muayThai;

    private CategoriaPeso $leveM;

    private User $organizador;

    protected function setUp(): void
    {
        parent::setUp();

        $this->muayThai = Modalidade::firstOrCreate(['nome' => 'Muay Thai']);
        $this->leveM = CategoriaPeso::create([
            'nome' => 'Peso Leve', 'sexo' => 'masculino',
            'peso_minimo_kg' => 60, 'peso_maximo_kg' => 70,
        ]);
        $this->organizador = User::factory()->organizador()->create();
    }

    private function evento(array $atributos = []): Evento
    {
        $evento = Evento::factory()->for($this->organizador, 'organizador')->create([
            'status' => StatusEvento::Publicado,
            'taxa_inscricao' => null,
            'inscricoes_inicio' => now()->subDay(),
            'inscricoes_fim' => now()->addDays(10),
            'data_inicio' => now()->addDays(20)->toDateString(),
            ...$atributos,
        ]);
        $evento->modalidades()->sync([$this->muayThai->id]);
        $evento->categoriasPeso()->sync([$this->leveM->id]);

        return $evento;
    }

    private function atleta(string $nome): User
    {
        return User::factory()->competidor()->create(['name' => $nome, 'sexo' => 'masculino']);
    }

    private function inscrever(User $quem, Evento $evento, ?User $atleta = null): int
    {
        $corpo = [
            'modalidade_id' => $this->muayThai->id,
            'categoria_peso_id' => $this->leveM->id,
            'aceite_termo_aptidao' => true,
        ];

        if ($atleta !== null) {
            $corpo['atleta_id'] = $atleta->id;
        }

        return $this->actingAs($quem, 'sanctum')
            ->postJson("/api/eventos/{$evento->id}/inscricoes", $corpo)
            ->assertCreated()
            ->json('id');
    }

    private function gerar(Evento $evento): void
    {
        $this->actingAs($this->organizador, 'sanctum')
            ->postJson("/api/eventos/{$evento->id}/chaveamento")
            ->assertStatus(202);
    }

    /**
     * O responsável inscreve o atleta vinculado, e no fim o cartel precisa ir
     * para o **atleta**, não para quem preencheu o formulário. É a costura mais
     * fácil de errar do RF07 com o RF08.
     */
    public function test_responsavel_inscreve_vinculado_e_o_cartel_vai_para_o_atleta(): void
    {
        $responsavel = User::factory()->responsavel()->create();
        $vinculado = $this->atleta('Atleta Vinculado');
        $responsavel->atletas()->attach($vinculado->id);

        $adversario = $this->atleta('Adversario');

        $evento = $this->evento();
        $inscVinculado = $this->inscrever($responsavel, $evento, $vinculado);
        $this->inscrever($adversario, $evento);

        // A inscrição é do atleta, feita por outra pessoa.
        $this->assertDatabaseHas('inscricoes', [
            'id' => $inscVinculado,
            'atleta_id' => $vinculado->id,
            'inscrito_por_id' => $responsavel->id,
        ]);

        $this->gerar($evento);
        $luta = $evento->lutas()->firstOrFail();

        $this->actingAs($this->organizador, 'sanctum')
            ->patchJson("/api/lutas/{$luta->id}/confirmacao", ['status' => 'confirmada'])
            ->assertOk();

        $evento->update(['data_inicio' => now()->subDay()->toDateString()]);

        $vencedor = $luta->inscricaoA->atleta_id === $vinculado->id ? 'atleta_a' : 'atleta_b';
        $this->actingAs($this->organizador, 'sanctum')
            ->patchJson("/api/lutas/{$luta->id}/resultado", ['resultado' => $vencedor])
            ->assertOk();

        // O cartel é do atleta que lutou.
        $this->getJson("/api/atletas/{$vinculado->id}")
            ->assertOk()
            ->assertJsonPath('data.cartel.vitorias', 1);

        // E o responsável, que não compete, não tem perfil público de atleta.
        $this->getJson("/api/atletas/{$responsavel->id}")->assertNotFound();
    }

    /**
     * Luta casada é decisão manual do organizador, fora do algoritmo, mas é uma
     * luta como qualquer outra: tem que contar no cartel.
     */
    public function test_luta_casada_conta_no_cartel_como_qualquer_outra(): void
    {
        $a = $this->atleta('Atleta A');
        $b = $this->atleta('Atleta B');

        $evento = $this->evento();
        $inscA = $this->inscrever($a, $evento);
        $inscB = $this->inscrever($b, $evento);

        $lutaId = $this->actingAs($this->organizador, 'sanctum')
            ->postJson("/api/eventos/{$evento->id}/lutas-casadas", [
                'inscricao_a_id' => $inscA,
                'inscricao_b_id' => $inscB,
                'modalidade_id' => $this->muayThai->id,
            ])
            ->assertCreated()
            ->json('id');

        $this->assertSame(OrigemLuta::Casada, $evento->lutas()->firstOrFail()->origem);

        $this->actingAs($this->organizador, 'sanctum')
            ->patchJson("/api/lutas/{$lutaId}/confirmacao", ['status' => 'confirmada'])
            ->assertOk();

        $evento->update(['data_inicio' => now()->subDay()->toDateString()]);

        $this->actingAs($this->organizador, 'sanctum')
            ->patchJson("/api/lutas/{$lutaId}/resultado", ['resultado' => 'atleta_a'])
            ->assertOk();

        $this->getJson("/api/atletas/{$a->id}")->assertOk()->assertJsonPath('data.cartel.vitorias', 1);
        $this->getJson("/api/atletas/{$b->id}")->assertOk()->assertJsonPath('data.cartel.derrotas', 1);
    }

    /**
     * Evento cancelado não aconteceu, então nenhuma luta dele conta para
     * ninguém — mesmo que a data já tenha passado e o resultado esteja gravado.
     */
    public function test_evento_cancelado_nao_contamina_o_cartel(): void
    {
        $a = $this->atleta('Atleta A');
        $b = $this->atleta('Atleta B');

        $evento = $this->evento();
        $this->inscrever($a, $evento);
        $this->inscrever($b, $evento);

        $this->gerar($evento);
        $luta = $evento->lutas()->firstOrFail();

        $this->actingAs($this->organizador, 'sanctum')
            ->patchJson("/api/lutas/{$luta->id}/confirmacao", ['status' => 'confirmada'])
            ->assertOk();

        $evento->update(['data_inicio' => now()->subDay()->toDateString()]);
        $this->actingAs($this->organizador, 'sanctum')
            ->patchJson("/api/lutas/{$luta->id}/resultado", ['resultado' => 'atleta_a'])
            ->assertOk();

        // Até aqui o cartel conta.
        $this->getJson("/api/atletas/{$a->id}")->assertOk()->assertJsonPath('data.cartel.vitorias', 1);

        // O organizador cancela o evento. A luta e o resultado continuam no
        // banco, mas o evento deixou de ter acontecido.
        $this->actingAs($this->organizador, 'sanctum')
            ->putJson("/api/eventos/{$evento->id}", ['status' => 'cancelado'])
            ->assertOk();

        $this->getJson("/api/atletas/{$a->id}")
            ->assertOk()
            ->assertJsonPath('data.cartel.vitorias', 0);

        $this->getJson("/api/atletas/{$b->id}")
            ->assertOk()
            ->assertJsonPath('data.cartel.derrotas', 0);
    }

    /**
     * O expurgo apaga o evento cancelado e tudo que é dele, e **não** encosta na
     * história de quem lutou em outro evento. É a costura entre o comando
     * agendado (RF02) e o cartel (RF08).
     */
    public function test_expurgo_de_evento_cancelado_preserva_o_cartel_dos_outros_eventos(): void
    {
        $a = $this->atleta('Atleta A');
        $b = $this->atleta('Atleta B');

        // Evento 1: aconteceu de verdade, e dá uma vitória ao atleta A.
        $realizado = $this->evento();
        $this->inscrever($a, $realizado);
        $this->inscrever($b, $realizado);
        $this->gerar($realizado);
        $lutaReal = $realizado->lutas()->firstOrFail();

        $this->actingAs($this->organizador, 'sanctum')
            ->patchJson("/api/lutas/{$lutaReal->id}/confirmacao", ['status' => 'confirmada'])
            ->assertOk();
        $realizado->update(['data_inicio' => now()->subDays(5)->toDateString()]);

        $vencedor = $lutaReal->inscricaoA->atleta_id === $a->id ? 'atleta_a' : 'atleta_b';
        $this->actingAs($this->organizador, 'sanctum')
            ->patchJson("/api/lutas/{$lutaReal->id}/resultado", ['resultado' => $vencedor])
            ->assertOk();

        // Evento 2: os mesmos dois se inscrevem, e ele acaba cancelado há muito.
        $cancelado = $this->evento();
        $inscCancelada = $this->inscrever($a, $cancelado);
        $this->inscrever($b, $cancelado);
        $this->gerar($cancelado);

        $this->actingAs($this->organizador, 'sanctum')
            ->putJson("/api/eventos/{$cancelado->id}", ['status' => 'cancelado'])
            ->assertOk();

        // `refresh()` não é detalhe: a instância local foi carregada antes do
        // PUT e ainda acha que o status é publicado. O hook do model deriva o
        // `cancelado_em` do status **em memória**, então, sem recarregar, ele
        // anularia a data que estamos tentando envelhecer.
        $cancelado->refresh();
        $cancelado->update(['cancelado_em' => now()->subDays(Evento::DIAS_PARA_EXPURGO + 1)]);

        $this->getJson("/api/atletas/{$a->id}")->assertOk()->assertJsonPath('data.cartel.vitorias', 1);

        // O expurgo roda.
        $this->artisan('eventos:expurgar-cancelados')->assertSuccessful();

        $this->assertDatabaseMissing('eventos', ['id' => $cancelado->id]);
        $this->assertDatabaseMissing('inscricoes', ['id' => $inscCancelada]);

        // O evento realizado e o cartel dele ficaram intactos.
        $this->assertDatabaseHas('eventos', ['id' => $realizado->id]);
        $this->getJson("/api/atletas/{$a->id}")
            ->assertOk()
            ->assertJsonPath('data.cartel.vitorias', 1);
    }

    /**
     * O ciclo da trava, de ponta a ponta: gerar, divulgar, travar, bater na
     * trava, destravar para o ajuste pontual, e travar de novo.
     */
    public function test_ciclo_da_trava_com_ajuste_pontual_no_meio(): void
    {
        $a = $this->atleta('Atleta A');
        $b = $this->atleta('Atleta B');
        $reserva = $this->atleta('Reserva');

        $evento = $this->evento();
        $this->inscrever($a, $evento);
        $this->inscrever($b, $evento);
        $inscReserva = $this->inscrever($reserva, $evento);

        $this->gerar($evento);
        $luta = $evento->lutas()->firstOrFail();

        $this->actingAs($this->organizador, 'sanctum')
            ->patchJson("/api/eventos/{$evento->id}/chaveamento/publicacao", ['publicado' => true])
            ->assertOk();
        $this->actingAs($this->organizador, 'sanctum')
            ->patchJson("/api/eventos/{$evento->id}/chaveamento/trava", ['travado' => true])
            ->assertOk();

        // Travado, o card não muda.
        $this->actingAs($this->organizador, 'sanctum')
            ->postJson("/api/eventos/{$evento->id}/chaveamento")
            ->assertStatus(422);
        $this->actingAs($this->organizador, 'sanctum')
            ->patchJson("/api/lutas/{$luta->id}", [
                'inscricao_a_id' => $luta->inscricao_a_id,
                'inscricao_b_id' => $inscReserva,
                'modalidade_id' => $this->muayThai->id,
            ])
            ->assertStatus(422);

        // Imprevisto: destrava, troca o atleta, trava de novo.
        $this->actingAs($this->organizador, 'sanctum')
            ->patchJson("/api/eventos/{$evento->id}/chaveamento/trava", ['travado' => false])
            ->assertOk();
        $this->actingAs($this->organizador, 'sanctum')
            ->patchJson("/api/lutas/{$luta->id}", [
                'inscricao_a_id' => $luta->inscricao_a_id,
                'inscricao_b_id' => $inscReserva,
                'modalidade_id' => $this->muayThai->id,
            ])
            ->assertOk();
        $this->actingAs($this->organizador, 'sanctum')
            ->patchJson("/api/eventos/{$evento->id}/chaveamento/trava", ['travado' => true])
            ->assertOk();

        $fresca = $luta->fresh();
        $this->assertSame($inscReserva, $fresca->inscricao_b_id);
        $this->assertSame(OrigemLuta::Casada, $fresca->origem, 'luta editada vira decisão manual');

        // O card seguiu no ar o tempo todo: trava não é despublicação.
        $this->assertTrue($evento->fresh()->chaveamentoPublicado());
    }
}
