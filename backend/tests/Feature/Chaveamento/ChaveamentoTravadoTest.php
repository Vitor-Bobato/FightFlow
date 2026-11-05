<?php

namespace Tests\Feature\Chaveamento;

use App\Enums\StatusChaveamento;
use App\Models\Evento;
use App\Models\User;

/**
 * Um chaveamento pode ficar preso em "processando" quando o Job é enfileirado e
 * ninguém o consome (worker da fila parado) ou quando o processo morre sem
 * passar pelo `failed()`. Sem saída desse estado a tela do organizador gira sem
 * fim, então o `GET` do chaveamento marca como erro o que passou de
 * `matchmaking.travado_apos`.
 */
class ChaveamentoTravadoTest extends ChaveamentoTestCase
{
    private function verStatus(): array
    {
        return $this->getJson("/api/eventos/{$this->evento->id}/chaveamento", $this->auth($this->organizador))
            ->assertOk()
            ->json();
    }

    public function test_processando_ha_muito_tempo_vira_erro(): void
    {
        config(['matchmaking.travado_apos' => 120]);

        $this->evento->update([
            'chaveamento_status' => StatusChaveamento::Processando,
            'chaveamento_iniciado_em' => now()->subMinutes(5),
            'chaveamento_erro' => null,
        ]);

        $resposta = $this->verStatus();

        $this->assertSame(StatusChaveamento::Erro->value, $resposta['chaveamento_status']);
        $this->assertSame(Evento::ERRO_CHAVEAMENTO, $resposta['chaveamento_erro']);
        $this->assertSame(StatusChaveamento::Erro, $this->evento->fresh()->chaveamento_status);
    }

    public function test_processando_recente_continua_processando(): void
    {
        config(['matchmaking.travado_apos' => 120]);

        $this->evento->update([
            'chaveamento_status' => StatusChaveamento::Processando,
            'chaveamento_iniciado_em' => now()->subSeconds(10),
            'chaveamento_erro' => null,
        ]);

        $resposta = $this->verStatus();

        $this->assertSame(StatusChaveamento::Processando->value, $resposta['chaveamento_status']);
        $this->assertNull($resposta['chaveamento_erro']);
    }

    /** Eventos anteriores à coluna `chaveamento_iniciado_em` caem no `updated_at`. */
    public function test_processando_sem_instante_de_inicio_usa_o_updated_at(): void
    {
        config(['matchmaking.travado_apos' => 120]);

        $this->evento->update([
            'chaveamento_status' => StatusChaveamento::Processando,
            'chaveamento_iniciado_em' => null,
        ]);
        $this->evento->updated_at = now()->subMinutes(9);
        $this->evento->saveQuietly();

        $this->assertSame(StatusChaveamento::Erro->value, $this->verStatus()['chaveamento_status']);
    }

    public function test_disparo_registra_o_instante_de_inicio(): void
    {
        $this->inscrever();
        $this->inscrever();

        $this->postJson("/api/eventos/{$this->evento->id}/chaveamento", [], $this->auth($this->organizador))
            ->assertStatus(202);

        $this->assertNotNull($this->evento->fresh()->chaveamento_iniciado_em);
    }

    public function test_status_concluido_nao_e_tocado_pelo_destravamento(): void
    {
        $this->evento->update([
            'chaveamento_status' => StatusChaveamento::Concluido,
            'chaveamento_iniciado_em' => now()->subYear(),
            'chaveamento_gerado_em' => now()->subYear(),
        ]);

        $resposta = $this->verStatus();

        $this->assertSame(StatusChaveamento::Concluido->value, $resposta['chaveamento_status']);
    }

    public function test_competidor_nao_ve_o_status_do_chaveamento(): void
    {
        $this->getJson(
            "/api/eventos/{$this->evento->id}/chaveamento",
            $this->auth(User::factory()->competidor()->create()),
        )->assertForbidden();
    }
}
