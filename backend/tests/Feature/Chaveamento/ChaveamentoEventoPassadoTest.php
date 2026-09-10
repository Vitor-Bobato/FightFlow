<?php

namespace Tests\Feature\Chaveamento;

use App\Enums\OrigemLuta;
use App\Enums\StatusChaveamento;
use App\Enums\StatusLuta;
use App\Models\Luta;
use App\Services\PareamentoRunner;
use Tests\Fakes\PareamentoRunnerFake;

/**
 * Depois que o evento acontece o card está fechado. O organizador ainda
 * confirma, cancela, divulga e registra resultado, mas não muda mais quem luta
 * com quem: gerar, refazer e acrescentar luta ficam barrados.
 */
class ChaveamentoEventoPassadoTest extends ChaveamentoTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->evento->update(['data_inicio' => now()->subDays(2)->toDateString()]);
    }

    private function comChaveamento(): Luta
    {
        $a = $this->inscrever();
        $b = $this->inscrever();

        $this->evento->update([
            'chaveamento_status' => StatusChaveamento::Concluido,
            'chaveamento_gerado_em' => now()->subDays(3),
            'chaveamento_publicado_em' => now()->subDays(3),
        ]);

        return $this->evento->lutas()->create([
            'inscricao_a_id' => $a->id,
            'inscricao_b_id' => $b->id,
            'modalidade_id' => $this->muayThai->id,
            'categoria_peso_id' => $this->leveM->id,
            'diferenca_cartel' => 0,
            'origem' => OrigemLuta::Algoritmo,
            'status' => StatusLuta::Pendente,
        ]);
    }

    public function test_nao_gera_chaveamento_de_evento_que_ja_aconteceu(): void
    {
        $this->instance(PareamentoRunner::class, new PareamentoRunnerFake);
        $this->inscrever();
        $this->inscrever();

        $this->postJson("/api/eventos/{$this->evento->id}/chaveamento", [], $this->auth($this->organizador))
            ->assertStatus(422)
            ->assertJsonValidationErrorFor('evento');

        $this->assertSame(StatusChaveamento::NaoGerado, $this->evento->fresh()->chaveamento_status);
    }

    public function test_nao_refaz_chaveamento_de_evento_que_ja_aconteceu(): void
    {
        $this->instance(PareamentoRunner::class, new PareamentoRunnerFake);
        $luta = $this->comChaveamento();

        $this->postJson("/api/eventos/{$this->evento->id}/chaveamento", [], $this->auth($this->organizador))
            ->assertStatus(422)
            ->assertJsonValidationErrorFor('evento');

        // O card continua de pé, e continua no ar
        $this->assertDatabaseHas('lutas', ['id' => $luta->id]);
        $this->assertNotNull($this->evento->fresh()->chaveamento_publicado_em);
    }

    public function test_nao_acrescenta_luta_casada_a_evento_que_ja_aconteceu(): void
    {
        $a = $this->inscrever();
        $b = $this->inscrever();

        $this->postJson("/api/eventos/{$this->evento->id}/lutas-casadas", [
            'inscricao_a_id' => $a->id,
            'inscricao_b_id' => $b->id,
            'modalidade_id' => $this->muayThai->id,
        ], $this->auth($this->organizador))
            ->assertStatus(422)
            ->assertJsonValidationErrorFor('evento');

        $this->assertDatabaseCount('lutas', 0);
    }

    public function test_nao_remove_luta_casada_de_evento_que_ja_aconteceu(): void
    {
        $a = $this->inscrever();
        $b = $this->inscrever();

        $casada = $this->evento->lutas()->create([
            'inscricao_a_id' => $a->id,
            'inscricao_b_id' => $b->id,
            'modalidade_id' => $this->muayThai->id,
            'categoria_peso_id' => null,
            'diferenca_cartel' => null,
            'origem' => OrigemLuta::Casada,
            'status' => StatusLuta::Pendente,
        ]);

        $this->deleteJson("/api/lutas/{$casada->id}", [], $this->auth($this->organizador))
            ->assertStatus(422)
            ->assertJsonValidationErrorFor('luta');

        $this->assertDatabaseHas('lutas', ['id' => $casada->id]);
    }

    public function test_evento_futuro_continua_podendo_gerar_e_acrescentar(): void
    {
        $this->instance(PareamentoRunner::class, new PareamentoRunnerFake);
        $this->evento->update(['data_inicio' => now()->addWeek()->toDateString()]);

        $a = $this->inscrever();
        $b = $this->inscrever();

        $this->postJson("/api/eventos/{$this->evento->id}/chaveamento", [], $this->auth($this->organizador))
            ->assertStatus(202);

        $this->postJson("/api/eventos/{$this->evento->id}/lutas-casadas", [
            'inscricao_a_id' => $a->id,
            'inscricao_b_id' => $b->id,
            'modalidade_id' => $this->muayThai->id,
        ], $this->auth($this->organizador))
            ->assertStatus(201);
    }

    // Controles positivos: o que o organizador ainda precisa fazer num evento
    // que já aconteceu continua liberado.

    public function test_ainda_confirma_luta_e_registra_resultado_depois_do_evento(): void
    {
        $luta = $this->comChaveamento();

        $this->patchJson("/api/lutas/{$luta->id}/confirmacao", ['status' => 'confirmada'], $this->auth($this->organizador))
            ->assertOk()
            ->assertJsonPath('status', StatusLuta::Confirmada->value);

        $this->patchJson("/api/lutas/{$luta->id}/resultado", ['resultado' => 'atleta_a'], $this->auth($this->organizador))
            ->assertOk()
            ->assertJsonPath('resultado', 'atleta_a');
    }

    public function test_ainda_divulga_e_tira_do_ar_depois_do_evento(): void
    {
        $this->comChaveamento();

        $this->patchJson("/api/eventos/{$this->evento->id}/chaveamento/publicacao", ['publicado' => false], $this->auth($this->organizador))
            ->assertOk()
            ->assertJsonPath('chaveamento_publicado', false);

        $this->patchJson("/api/eventos/{$this->evento->id}/chaveamento/publicacao", ['publicado' => true], $this->auth($this->organizador))
            ->assertOk()
            ->assertJsonPath('chaveamento_publicado', true);
    }

    public function test_ainda_cancela_luta_que_nao_saiu_depois_do_evento(): void
    {
        $luta = $this->comChaveamento();

        $this->patchJson("/api/lutas/{$luta->id}/confirmacao", [
            'status' => 'cancelada',
            'motivo_cancelamento' => 'lesao',
        ], $this->auth($this->organizador))
            ->assertOk()
            ->assertJsonPath('status', StatusLuta::Cancelada->value);
    }
}
