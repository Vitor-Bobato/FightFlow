<?php

namespace Tests\Feature\Chaveamento;

use App\Enums\MotivoEspera;
use App\Enums\OrigemLuta;
use App\Enums\ResultadoLuta;
use App\Enums\StatusChaveamento;
use App\Enums\StatusLuta;
use App\Models\User;

class ChaveamentoResultadoTest extends ChaveamentoTestCase
{
    public function test_apenas_o_organizador_dono_ve_o_resultado(): void
    {
        $this->getJson("/api/eventos/{$this->evento->id}/chaveamento", $this->auth(User::factory()->competidor()->create()))
            ->assertForbidden();
    }

    public function test_status_processando_nao_traz_lutas(): void
    {
        $this->evento->update(['chaveamento_status' => StatusChaveamento::Processando]);

        $this->getJson("/api/eventos/{$this->evento->id}/chaveamento", $this->auth($this->organizador))
            ->assertOk()
            ->assertJsonPath('chaveamento_status', StatusChaveamento::Processando->value)
            ->assertJsonPath('lutas', [])
            ->assertJsonPath('lista_espera', []);
    }

    public function test_resultado_traz_lutas_com_cartel_e_sem_vazar_dado_pessoal(): void
    {
        $a = $this->inscrever(cartel: 15, nome: 'Lucas');
        $b = $this->inscrever(cartel: 20, nome: 'João');
        $a->atleta->update(['vitorias' => 15, 'derrotas' => 3]);
        $b->atleta->update(['vitorias' => 20, 'derrotas' => 5]);

        $this->evento->lutas()->create([
            'inscricao_a_id' => $a->id,
            'inscricao_b_id' => $b->id,
            'modalidade_id' => $this->muayThai->id,
            'categoria_peso_id' => $this->leveM->id,
            'diferenca_cartel' => 5,
            'origem' => OrigemLuta::Algoritmo,
        ]);
        $this->evento->update(['chaveamento_status' => StatusChaveamento::Concluido, 'chaveamento_gerado_em' => now()]);

        $resposta = $this->getJson("/api/eventos/{$this->evento->id}/chaveamento", $this->auth($this->organizador))
            ->assertOk()
            ->assertJsonPath('lutas.0.atleta_a.nome', 'Lucas')
            ->assertJsonPath('lutas.0.atleta_a.vitorias', 15)
            ->assertJsonPath('lutas.0.atleta_a.derrotas', 3)
            ->assertJsonPath('lutas.0.atleta_b.nome', 'João')
            ->assertJsonPath('lutas.0.diferenca_cartel', 5);

        $bruto = $resposta->getContent();
        $this->assertStringNotContainsString($a->atleta->cpf, $bruto);
        $this->assertStringNotContainsString($a->atleta->email, $bruto);
    }

    public function test_resultado_traz_status_e_vencedor_de_luta_ja_resolvida(): void
    {
        $a = $this->inscrever(nome: 'Ana');
        $b = $this->inscrever(nome: 'Bia');

        $this->evento->lutas()->create([
            'inscricao_a_id' => $a->id,
            'inscricao_b_id' => $b->id,
            'modalidade_id' => $this->muayThai->id,
            'categoria_peso_id' => $this->leveM->id,
            'diferenca_cartel' => 0,
            'origem' => OrigemLuta::Algoritmo,
            'status' => StatusLuta::Confirmada,
            'resultado' => ResultadoLuta::AtletaA,
        ]);
        $this->evento->update(['chaveamento_status' => StatusChaveamento::Concluido]);

        $this->getJson("/api/eventos/{$this->evento->id}/chaveamento", $this->auth($this->organizador))
            ->assertOk()
            ->assertJsonPath('lutas.0.status', StatusLuta::Confirmada->value)
            ->assertJsonPath('lutas.0.resultado', ResultadoLuta::AtletaA->value)
            ->assertJsonPath('lutas.0.vencedor_inscricao_id', $a->id);
    }

    public function test_resultado_traz_a_lista_de_espera_com_motivo(): void
    {
        $sobrou = $this->inscrever(cartel: 40, nome: 'Paulo');

        $this->evento->atletasEmEspera()->create([
            'inscricao_id' => $sobrou->id,
            'motivo' => MotivoEspera::CartelIncompativel,
            'entrou_em' => now(),
        ]);
        $this->evento->update(['chaveamento_status' => StatusChaveamento::Concluido]);

        $this->getJson("/api/eventos/{$this->evento->id}/chaveamento", $this->auth($this->organizador))
            ->assertOk()
            ->assertJsonPath('lista_espera.0.atleta.nome', 'Paulo')
            ->assertJsonPath('lista_espera.0.motivo', MotivoEspera::CartelIncompativel->value);
    }
}
