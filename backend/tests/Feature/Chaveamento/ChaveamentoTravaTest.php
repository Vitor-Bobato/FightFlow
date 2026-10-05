<?php

namespace Tests\Feature\Chaveamento;

use App\Enums\MotivoCancelamentoLuta;
use App\Enums\OrigemLuta;
use App\Enums\StatusChaveamento;
use App\Enums\StatusEvento;
use App\Enums\StatusInscricao;
use App\Enums\StatusLuta;
use App\Models\Luta;
use App\Models\User;

/**
 * Travar o chaveamento congela o card: nada que mude quem luta com quem passa
 * enquanto estiver travado. Para mexer, o organizador destrava antes, que é um
 * ato deliberado e avisado.
 *
 * Ficam de fora da trava, porque não mudam a composição do card: registrar o
 * resultado (sem isso a trava inviabilizaria o fluxo depois do evento),
 * divulgar e tirar do ar, e reabrir as inscrições.
 */
class ChaveamentoTravaTest extends ChaveamentoTestCase
{
    private function comChaveamentoConcluido(): Luta
    {
        $a = $this->inscrever();
        $b = $this->inscrever();

        $luta = $this->evento->lutas()->create([
            'inscricao_a_id' => $a->id,
            'inscricao_b_id' => $b->id,
            'modalidade_id' => $this->muayThai->id,
            'categoria_peso_id' => $this->leveM->id,
            'diferenca_cartel' => 0,
            'origem' => OrigemLuta::Algoritmo,
            'status' => StatusLuta::Pendente,
        ]);

        $this->evento->update([
            'chaveamento_status' => StatusChaveamento::Concluido,
            'chaveamento_gerado_em' => now(),
        ]);

        return $luta;
    }

    private function travar(bool $travado, ?User $como = null)
    {
        return $this->patchJson(
            "/api/eventos/{$this->evento->id}/chaveamento/trava",
            ['travado' => $travado],
            $this->auth($como ?? $this->organizador)
        );
    }

    public function test_chaveamento_gerado_nasce_destravado(): void
    {
        $this->comChaveamentoConcluido();

        $this->getJson("/api/eventos/{$this->evento->id}/chaveamento", $this->auth($this->organizador))
            ->assertOk()
            ->assertJsonPath('chaveamento_travado', false)
            ->assertJsonPath('chaveamento_travado_em', null);
    }

    public function test_o_organizador_trava_e_destrava(): void
    {
        $this->comChaveamentoConcluido();

        $this->travar(true)
            ->assertOk()
            ->assertJsonPath('chaveamento_travado', true);

        $this->assertNotNull($this->evento->fresh()->chaveamento_travado_em);

        $this->travar(false)
            ->assertOk()
            ->assertJsonPath('chaveamento_travado', false);

        $this->assertNull($this->evento->fresh()->chaveamento_travado_em);
    }

    public function test_travar_duas_vezes_preserva_o_instante_da_primeira(): void
    {
        $this->comChaveamentoConcluido();

        $this->travar(true);
        $primeiro = $this->evento->fresh()->chaveamento_travado_em;

        $this->travel(1)->minutes();
        $this->travar(true)->assertOk();

        $this->assertEquals($primeiro, $this->evento->fresh()->chaveamento_travado_em);
    }

    public function test_nao_da_para_travar_chaveamento_que_nao_esta_concluido(): void
    {
        $this->inscrever();
        $this->inscrever();

        $this->travar(true)
            ->assertStatus(422)
            ->assertJsonValidationErrors('travado');
    }

    public function test_so_o_organizador_dono_trava(): void
    {
        $this->comChaveamentoConcluido();

        $this->travar(true, User::factory()->organizador()->create())->assertForbidden();
        $this->travar(true, User::factory()->competidor()->create())->assertForbidden();
    }

    public function test_travado_recusa_refazer_o_chaveamento(): void
    {
        $this->comChaveamentoConcluido();
        $this->travar(true);

        $this->postJson("/api/eventos/{$this->evento->id}/chaveamento", [], $this->auth($this->organizador))
            ->assertStatus(422)
            ->assertJsonValidationErrors('chaveamento');

        // O status não foi mexido: o chaveamento segue concluído, não voltou
        // para "processando".
        $this->assertSame(StatusChaveamento::Concluido, $this->evento->fresh()->chaveamento_status);
    }

    public function test_destravar_devolve_o_refazer(): void
    {
        $this->comChaveamentoConcluido();
        $this->travar(true);
        $this->travar(false);

        // Sem worker de fila no teste, o disparo responde 202 e deixa o evento
        // em "processando". O que importa aqui é não ser mais recusado.
        $this->postJson("/api/eventos/{$this->evento->id}/chaveamento", [], $this->auth($this->organizador))
            ->assertStatus(202);
    }

    // ---- travado congela a composição do card ----

    public function test_travado_recusa_confirmar_e_cancelar_luta(): void
    {
        $luta = $this->comChaveamentoConcluido();
        $this->travar(true);

        $this->patchJson("/api/lutas/{$luta->id}/confirmacao", [
            'status' => StatusLuta::Confirmada->value,
        ], $this->auth($this->organizador))
            ->assertStatus(422)
            ->assertJsonValidationErrors('chaveamento');

        $this->patchJson("/api/lutas/{$luta->id}/confirmacao", [
            'status' => StatusLuta::Cancelada->value,
            'motivo_cancelamento' => MotivoCancelamentoLuta::cases()[0]->value,
        ], $this->auth($this->organizador))
            ->assertStatus(422);

        $this->assertSame(StatusLuta::Pendente, $luta->fresh()->status);
    }

    public function test_travado_recusa_editar_a_luta(): void
    {
        $luta = $this->comChaveamentoConcluido();
        $novo = $this->inscrever();
        $this->travar(true);

        $this->patchJson("/api/lutas/{$luta->id}", [
            'inscricao_a_id' => $luta->inscricao_a_id,
            'inscricao_b_id' => $novo->id,
            'modalidade_id' => $this->muayThai->id,
            'categoria_peso_id' => $this->leveM->id,
        ], $this->auth($this->organizador))
            ->assertStatus(422)
            ->assertJsonValidationErrors('chaveamento');

        $this->assertNotSame($novo->id, $luta->fresh()->inscricao_b_id);
    }

    public function test_travado_recusa_acrescentar_luta_casada(): void
    {
        $this->comChaveamentoConcluido();
        $a = $this->inscrever();
        $b = $this->inscrever();
        $this->travar(true);

        $this->postJson("/api/eventos/{$this->evento->id}/lutas-casadas", [
            'inscricao_a_id' => $a->id,
            'inscricao_b_id' => $b->id,
            'modalidade_id' => $this->muayThai->id,
        ], $this->auth($this->organizador))
            ->assertStatus(422)
            ->assertJsonValidationErrors('chaveamento');
    }

    public function test_destravar_devolve_a_edicao_da_luta(): void
    {
        $luta = $this->comChaveamentoConcluido();
        $novo = $this->inscrever();
        $this->travar(true);
        $this->travar(false);

        $this->patchJson("/api/lutas/{$luta->id}", [
            'inscricao_a_id' => $luta->inscricao_a_id,
            'inscricao_b_id' => $novo->id,
            'modalidade_id' => $this->muayThai->id,
            'categoria_peso_id' => $this->leveM->id,
        ], $this->auth($this->organizador))->assertOk();

        $this->assertSame($novo->id, $luta->fresh()->inscricao_b_id);
    }

    // ---- o que a trava NÃO pega, porque não muda a composição do card ----

    public function test_travado_ainda_permite_registrar_resultado(): void
    {
        $luta = $this->comChaveamentoConcluido();
        $luta->update(['status' => StatusLuta::Confirmada]);
        $this->travar(true);

        // O resultado só entra depois do evento, que é o caso real em que a
        // trava e o registro convivem.
        $this->evento->update(['data_inicio' => now()->subDay()->toDateString()]);

        $this->patchJson("/api/lutas/{$luta->id}/resultado", [
            'resultado' => 'atleta_a',
        ], $this->auth($this->organizador))->assertOk();
    }

    public function test_travado_ainda_permite_divulgar_e_tirar_do_ar(): void
    {
        $this->comChaveamentoConcluido();
        $this->travar(true);

        $this->patchJson("/api/eventos/{$this->evento->id}/chaveamento/publicacao", [
            'publicado' => true,
        ], $this->auth($this->organizador))
            ->assertOk()
            ->assertJsonPath('chaveamento_publicado', true);

        $this->patchJson("/api/eventos/{$this->evento->id}/chaveamento/publicacao", [
            'publicado' => false,
        ], $this->auth($this->organizador))->assertOk();
    }

    // ---- reabertura das inscrições ----

    private function fecharJanela(): void
    {
        $this->evento->update([
            'inscricoes_inicio' => now()->subDays(30),
            'inscricoes_fim' => now()->subDay(),
        ]);
    }

    private function reabrir(string $ate, ?User $como = null)
    {
        return $this->patchJson(
            "/api/eventos/{$this->evento->id}/inscricoes/reabertura",
            ['inscricoes_fim' => $ate],
            $this->auth($como ?? $this->organizador)
        );
    }

    public function test_reabrir_inscricoes_estende_a_janela(): void
    {
        $this->fecharJanela();
        $this->assertFalse($this->evento->fresh()->inscricoesAbertas());

        $this->reabrir(now()->addDays(3)->toDateTimeString())
            ->assertOk()
            ->assertJsonPath('inscricoes_abertas', true);

        $this->assertTrue($this->evento->fresh()->inscricoesAbertas());
    }

    /**
     * O ponto da reabertura: o atleta de última hora entra pelo caminho normal,
     * sem endpoint novo de inscrição.
     *
     * Este é o único teste do arquivo que alterna de usuário entre chamadas
     * HTTP, então usa `actingAs` em vez do cabeçalho com token. O guard cacheia
     * o usuário resolvido na primeira chamada e não revalida o token nas
     * seguintes (GOTCHAS, armadilha 11); `actingAs` define o usuário de forma
     * explícita e por isso atravessa esse cache.
     */
    public function test_depois_de_reabrir_o_atleta_de_ultima_hora_se_inscreve_pelo_caminho_normal(): void
    {
        $this->fecharJanela();
        $atleta = User::factory()->competidor()->create(['sexo' => 'masculino']);

        $payload = [
            'modalidade_id' => $this->muayThai->id,
            'categoria_peso_id' => $this->leveM->id,
            'aceite_termo_aptidao' => true,
        ];

        // Janela fechada: o fluxo normal recusa.
        $this->actingAs($atleta, 'sanctum')
            ->postJson("/api/eventos/{$this->evento->id}/inscricoes", $payload)
            ->assertStatus(422);

        $this->actingAs($this->organizador, 'sanctum')
            ->patchJson("/api/eventos/{$this->evento->id}/inscricoes/reabertura", [
                'inscricoes_fim' => now()->addDays(2)->toDateTimeString(),
            ])
            ->assertOk();

        $this->actingAs($atleta, 'sanctum')
            ->postJson("/api/eventos/{$this->evento->id}/inscricoes", $payload)
            ->assertCreated();

        $this->assertDatabaseHas('inscricoes', [
            'evento_id' => $this->evento->id,
            'atleta_id' => $atleta->id,
            'status' => StatusInscricao::Confirmada->value,
        ]);
    }

    public function test_reabrir_recusa_data_no_passado(): void
    {
        $this->fecharJanela();

        $this->reabrir(now()->subDay()->toDateTimeString())
            ->assertStatus(422)
            ->assertJsonValidationErrors('inscricoes_fim');
    }

    public function test_reabrir_recusa_evento_que_ja_aconteceu(): void
    {
        $this->evento->update(['data_inicio' => now()->subDays(3)->toDateString()]);

        $this->reabrir(now()->addDays(2)->toDateTimeString())
            ->assertStatus(422)
            ->assertJsonValidationErrors('evento');
    }

    public function test_reabrir_recusa_evento_nao_publicado(): void
    {
        $this->evento->update(['status' => StatusEvento::Rascunho]);

        $this->reabrir(now()->addDays(2)->toDateTimeString())
            ->assertStatus(422)
            ->assertJsonValidationErrors('inscricoes_fim');
    }

    public function test_so_o_organizador_dono_reabre(): void
    {
        $this->fecharJanela();

        $this->reabrir(now()->addDays(2)->toDateTimeString(), User::factory()->organizador()->create())
            ->assertForbidden();
    }
}
