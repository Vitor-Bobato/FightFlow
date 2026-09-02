<?php

namespace Tests\Feature\Luta;

use App\Enums\MotivoCancelamentoLuta;
use App\Enums\ResultadoLuta;
use App\Enums\StatusLuta;
use App\Models\User;

class ConfirmacaoLutaTest extends LutaTestCase
{
    public function test_organizador_confirma_uma_luta_pendente(): void
    {
        $luta = $this->criarLuta();

        $this->patchJson("/api/lutas/{$luta->id}/confirmacao", ['status' => 'confirmada'], $this->auth($this->organizador))
            ->assertOk()
            ->assertJsonPath('status', StatusLuta::Confirmada->value);

        $this->assertSame(StatusLuta::Confirmada, $luta->refresh()->status);
    }

    public function test_organizador_cancela_uma_luta_sem_motivo(): void
    {
        $luta = $this->criarLuta();

        $this->patchJson("/api/lutas/{$luta->id}/confirmacao", ['status' => 'cancelada'], $this->auth($this->organizador))
            ->assertOk()
            ->assertJsonPath('status', StatusLuta::Cancelada->value)
            ->assertJsonPath('motivo_cancelamento', null);
    }

    public function test_organizador_cancela_com_motivo_da_lista(): void
    {
        $luta = $this->criarLuta();

        $this->patchJson("/api/lutas/{$luta->id}/confirmacao", [
            'status' => 'cancelada',
            'motivo_cancelamento' => 'lesao',
        ], $this->auth($this->organizador))
            ->assertOk()
            ->assertJsonPath('motivo_cancelamento', MotivoCancelamentoLuta::Lesao->value)
            ->assertJsonPath('motivo_cancelamento_outro', null);
    }

    public function test_motivo_outro_exige_o_texto_livre(): void
    {
        $luta = $this->criarLuta();

        $this->patchJson("/api/lutas/{$luta->id}/confirmacao", [
            'status' => 'cancelada',
            'motivo_cancelamento' => 'outro',
        ], $this->auth($this->organizador))
            ->assertStatus(422)
            ->assertJsonValidationErrorFor('motivo_cancelamento_outro');

        $this->patchJson("/api/lutas/{$luta->id}/confirmacao", [
            'status' => 'cancelada',
            'motivo_cancelamento' => 'outro',
            'motivo_cancelamento_outro' => 'Evento remarcado pela federação.',
        ], $this->auth($this->organizador))
            ->assertOk()
            ->assertJsonPath('motivo_cancelamento', MotivoCancelamentoLuta::Outro->value)
            ->assertJsonPath('motivo_cancelamento_outro', 'Evento remarcado pela federação.');
    }

    public function test_confirmar_de_novo_limpa_o_motivo_do_cancelamento(): void
    {
        $luta = $this->criarLuta(StatusLuta::Cancelada);
        $luta->update([
            'motivo_cancelamento' => MotivoCancelamentoLuta::Desistencia,
            'motivo_cancelamento_outro' => null,
        ]);

        $this->patchJson("/api/lutas/{$luta->id}/confirmacao", ['status' => 'confirmada'], $this->auth($this->organizador))
            ->assertOk()
            ->assertJsonPath('motivo_cancelamento', null);

        $this->assertNull($luta->refresh()->motivo_cancelamento);
    }

    public function test_recusa_motivo_invalido(): void
    {
        $luta = $this->criarLuta();

        $this->patchJson("/api/lutas/{$luta->id}/confirmacao", [
            'status' => 'cancelada',
            'motivo_cancelamento' => 'sei_la',
        ], $this->auth($this->organizador))
            ->assertStatus(422)
            ->assertJsonValidationErrorFor('motivo_cancelamento');
    }

    public function test_nao_aceita_mover_para_pendente(): void
    {
        $luta = $this->criarLuta(StatusLuta::Confirmada);

        $this->patchJson("/api/lutas/{$luta->id}/confirmacao", ['status' => 'pendente'], $this->auth($this->organizador))
            ->assertStatus(422)
            ->assertJsonValidationErrorFor('status');
    }

    public function test_cancelar_uma_luta_confirmada_descarta_o_resultado(): void
    {
        $luta = $this->criarLuta(StatusLuta::Confirmada);
        $luta->update(['resultado' => ResultadoLuta::AtletaA]);

        $this->patchJson("/api/lutas/{$luta->id}/confirmacao", ['status' => 'cancelada'], $this->auth($this->organizador))
            ->assertOk()
            ->assertJsonPath('resultado', null);

        $this->assertNull($luta->refresh()->resultado);
    }

    public function test_apenas_o_organizador_dono_confirma(): void
    {
        $luta = $this->criarLuta();

        $this->patchJson("/api/lutas/{$luta->id}/confirmacao", ['status' => 'confirmada'], $this->auth(User::factory()->competidor()->create()))
            ->assertForbidden();
    }
}
