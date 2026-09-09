<?php

namespace Tests\Feature\Luta;

use App\Enums\ResultadoLuta;
use App\Enums\StatusLuta;
use App\Models\User;

class ResultadoLutaTest extends LutaTestCase
{
    public function test_organizador_registra_o_vencedor_de_uma_luta_confirmada(): void
    {
        $this->eventoJaOcorreu();
        $luta = $this->criarLuta(StatusLuta::Confirmada);

        $this->patchJson("/api/lutas/{$luta->id}/resultado", ['resultado' => 'atleta_a'], $this->auth($this->organizador))
            ->assertOk()
            ->assertJsonPath('resultado', ResultadoLuta::AtletaA->value)
            ->assertJsonPath('vencedor_inscricao_id', $luta->inscricao_a_id);

        $this->assertSame(ResultadoLuta::AtletaA, $luta->refresh()->resultado);
    }

    public function test_registra_empate(): void
    {
        $this->eventoJaOcorreu();
        $luta = $this->criarLuta(StatusLuta::Confirmada);

        $this->patchJson("/api/lutas/{$luta->id}/resultado", ['resultado' => 'empate'], $this->auth($this->organizador))
            ->assertOk()
            ->assertJsonPath('resultado', ResultadoLuta::Empate->value)
            ->assertJsonPath('vencedor_inscricao_id', null);
    }

    public function test_corrige_um_resultado_ja_registrado(): void
    {
        $this->eventoJaOcorreu();
        $luta = $this->criarLuta(StatusLuta::Confirmada);
        $luta->update(['resultado' => ResultadoLuta::AtletaA]);

        $this->patchJson("/api/lutas/{$luta->id}/resultado", ['resultado' => 'atleta_b'], $this->auth($this->organizador))
            ->assertOk()
            ->assertJsonPath('resultado', ResultadoLuta::AtletaB->value);
    }

    public function test_nao_registra_resultado_de_luta_pendente(): void
    {
        $this->eventoJaOcorreu();
        $luta = $this->criarLuta();

        $this->patchJson("/api/lutas/{$luta->id}/resultado", ['resultado' => 'atleta_a'], $this->auth($this->organizador))
            ->assertStatus(422)
            ->assertJsonValidationErrorFor('resultado');

        $this->assertNull($luta->refresh()->resultado);
    }

    public function test_nao_registra_resultado_de_luta_cancelada(): void
    {
        $this->eventoJaOcorreu();
        $luta = $this->criarLuta(StatusLuta::Cancelada);

        $this->patchJson("/api/lutas/{$luta->id}/resultado", ['resultado' => 'empate'], $this->auth($this->organizador))
            ->assertStatus(422);
    }

    public function test_nao_registra_resultado_antes_do_evento_acontecer(): void
    {
        $this->evento->update(['data_inicio' => now()->addWeek()->toDateString()]);
        $luta = $this->criarLuta(StatusLuta::Confirmada);

        $this->patchJson("/api/lutas/{$luta->id}/resultado", ['resultado' => 'atleta_a'], $this->auth($this->organizador))
            ->assertStatus(422)
            ->assertJsonValidationErrorFor('resultado');

        $this->assertNull($luta->refresh()->resultado);
    }

    public function test_no_dia_do_evento_ainda_nao_registra_resultado(): void
    {
        $this->evento->update(['data_inicio' => now()->toDateString()]);
        $luta = $this->criarLuta(StatusLuta::Confirmada);

        $this->patchJson("/api/lutas/{$luta->id}/resultado", ['resultado' => 'atleta_a'], $this->auth($this->organizador))
            ->assertStatus(422)
            ->assertJsonValidationErrorFor('resultado');
    }

    public function test_recusa_resultado_invalido(): void
    {
        $luta = $this->criarLuta(StatusLuta::Confirmada);

        $this->patchJson("/api/lutas/{$luta->id}/resultado", ['resultado' => 'atleta_c'], $this->auth($this->organizador))
            ->assertStatus(422)
            ->assertJsonValidationErrorFor('resultado');
    }

    public function test_apenas_o_organizador_dono_registra_resultado(): void
    {
        $luta = $this->criarLuta(StatusLuta::Confirmada);

        $this->patchJson("/api/lutas/{$luta->id}/resultado", ['resultado' => 'atleta_a'], $this->auth(User::factory()->competidor()->create()))
            ->assertForbidden();
    }
}
