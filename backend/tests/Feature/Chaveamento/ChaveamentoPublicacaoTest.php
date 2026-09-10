<?php

namespace Tests\Feature\Chaveamento;

use App\Enums\StatusChaveamento;
use App\Enums\StatusLuta;
use App\Models\User;
use App\Services\PareamentoRunner;
use Tests\Fakes\PareamentoRunnerFake;

/**
 * Divulgar o chaveamento é um passo separado de gerá-lo: até o organizador
 * publicar, o card não sai no evento público.
 */
class ChaveamentoPublicacaoTest extends ChaveamentoTestCase
{
    private function comChaveamentoConcluido(): void
    {
        $a = $this->inscrever();
        $b = $this->inscrever();

        $this->evento->lutas()->create([
            'inscricao_a_id' => $a->id,
            'inscricao_b_id' => $b->id,
            'modalidade_id' => $this->muayThai->id,
            'categoria_peso_id' => $this->leveM->id,
            'diferenca_cartel' => 0,
            'origem' => 'algoritmo',
            'status' => StatusLuta::Confirmada,
        ]);

        $this->evento->update([
            'chaveamento_status' => StatusChaveamento::Concluido,
            'chaveamento_gerado_em' => now(),
            'chaveamento_publicado_em' => null,
        ]);
    }

    private function publicar(bool $publicado, ?User $como = null)
    {
        return $this->patchJson(
            "/api/eventos/{$this->evento->id}/chaveamento/publicacao",
            ['publicado' => $publicado],
            $this->auth($como ?? $this->organizador)
        );
    }

    public function test_chaveamento_gerado_nasce_nao_publicado(): void
    {
        $this->comChaveamentoConcluido();

        $this->getJson("/api/eventos/{$this->evento->id}/chaveamento", $this->auth($this->organizador))
            ->assertOk()
            ->assertJsonPath('chaveamento_publicado', false)
            ->assertJsonPath('chaveamento_publicado_em', null);
    }

    public function test_o_organizador_publica_e_o_card_aparece_no_evento_publico(): void
    {
        $this->comChaveamentoConcluido();

        $this->getJson("/api/eventos-publicos/{$this->evento->id}")
            ->assertOk()
            ->assertJsonPath('data.chaveamento', null);

        $this->publicar(true)
            ->assertOk()
            ->assertJsonPath('chaveamento_publicado', true);

        $this->getJson("/api/eventos-publicos/{$this->evento->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data.chaveamento.lutas');
    }

    public function test_despublicar_tira_o_card_do_ar_sem_apagar_as_lutas(): void
    {
        $this->comChaveamentoConcluido();
        $this->publicar(true)->assertOk();

        $this->publicar(false)
            ->assertOk()
            ->assertJsonPath('chaveamento_publicado', false);

        $this->getJson("/api/eventos-publicos/{$this->evento->id}")
            ->assertOk()
            ->assertJsonPath('data.chaveamento', null);

        // As lutas continuam lá para o organizador
        $this->getJson("/api/eventos/{$this->evento->id}/chaveamento", $this->auth($this->organizador))
            ->assertOk()
            ->assertJsonCount(1, 'lutas');
    }

    public function test_republicar_preserva_o_instante_da_primeira_divulgacao(): void
    {
        $this->comChaveamentoConcluido();
        $this->publicar(true)->assertOk();

        $primeira = $this->evento->fresh()->chaveamento_publicado_em;

        $this->travel(5)->minutes();
        $this->publicar(true)->assertOk();

        $this->assertEquals($primeira, $this->evento->fresh()->chaveamento_publicado_em);
    }

    public function test_regerar_o_chaveamento_tira_a_divulgacao_do_ar(): void
    {
        $this->instance(PareamentoRunner::class, new PareamentoRunnerFake);

        $this->comChaveamentoConcluido();
        $this->publicar(true)->assertOk();

        $this->postJson("/api/eventos/{$this->evento->id}/chaveamento", [], $this->auth($this->organizador))
            ->assertStatus(202);

        $this->assertNull($this->evento->fresh()->chaveamento_publicado_em);
    }

    public function test_nao_publica_chaveamento_que_nao_foi_gerado(): void
    {
        $this->inscrever();
        $this->inscrever();

        $this->publicar(true)
            ->assertStatus(422)
            ->assertJsonValidationErrorFor('publicado');
    }

    public function test_so_o_organizador_dono_publica(): void
    {
        $this->comChaveamentoConcluido();

        $this->publicar(true, User::factory()->organizador()->create())->assertForbidden();
        $this->publicar(true, User::factory()->competidor()->create())->assertForbidden();
    }

    public function test_publicado_e_obrigatorio_e_booleano(): void
    {
        $this->comChaveamentoConcluido();

        $this->patchJson("/api/eventos/{$this->evento->id}/chaveamento/publicacao", [], $this->auth($this->organizador))
            ->assertStatus(422)
            ->assertJsonValidationErrorFor('publicado');
    }
}
