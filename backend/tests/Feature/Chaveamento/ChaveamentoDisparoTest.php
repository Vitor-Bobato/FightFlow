<?php

namespace Tests\Feature\Chaveamento;

use App\Enums\OrigemLuta;
use App\Enums\StatusChaveamento;
use App\Enums\StatusInscricao;
use App\Exceptions\MatchmakingException;
use App\Models\Evento;
use App\Models\User;
use App\Services\PareamentoRunner;
use Illuminate\Support\Facades\Log;
use Tests\Fakes\PareamentoRunnerFake;

class ChaveamentoDisparoTest extends ChaveamentoTestCase
{
    private function fake(): PareamentoRunnerFake
    {
        $fake = new PareamentoRunnerFake;
        $this->instance(PareamentoRunner::class, $fake);

        return $fake;
    }

    public function test_apenas_o_organizador_dono_dispara_o_chaveamento(): void
    {
        $this->fake();
        $this->inscrever();
        $this->inscrever();

        $this->postJson("/api/eventos/{$this->evento->id}/chaveamento", [], $this->auth(User::factory()->competidor()->create()))
            ->assertForbidden();

        $this->postJson("/api/eventos/{$this->evento->id}/chaveamento", [], $this->auth(User::factory()->organizador()->create()))
            ->assertForbidden();
    }

    public function test_exige_ao_menos_duas_inscricoes_confirmadas(): void
    {
        $this->fake();
        $this->inscrever();
        $this->inscrever(status: StatusInscricao::Pendente);

        $this->postJson("/api/eventos/{$this->evento->id}/chaveamento", [], $this->auth($this->organizador))
            ->assertStatus(422)
            ->assertJsonValidationErrorFor('inscricoes');
    }

    public function test_disparo_com_sucesso_processa_e_persiste_o_resultado(): void
    {
        $fake = $this->fake();
        $a = $this->inscrever(cartel: 2);
        $b = $this->inscrever(cartel: 3);

        $fake->resultado = [
            'lutas' => [[
                'inscricao_a' => $a->id,
                'inscricao_b' => $b->id,
                'modalidade_id' => $this->muayThai->id,
                'categoria_peso_id' => $this->leveM->id,
                'diferenca_cartel' => 1,
            ]],
            'lista_espera' => [],
        ];

        $this->postJson("/api/eventos/{$this->evento->id}/chaveamento", [], $this->auth($this->organizador))
            ->assertStatus(202)
            ->assertJsonPath('chaveamento_status', StatusChaveamento::Processando->value);

        // fila sync: o Job rodou inline
        $this->evento->refresh();
        $this->assertSame(StatusChaveamento::Concluido, $this->evento->chaveamento_status);
        $this->assertNotNull($this->evento->chaveamento_gerado_em);
        $this->assertDatabaseHas('lutas', [
            'evento_id' => $this->evento->id,
            'inscricao_a_id' => $a->id,
            'inscricao_b_id' => $b->id,
            'origem' => OrigemLuta::Algoritmo->value,
            'diferenca_cartel' => 1,
        ]);
    }

    public function test_payload_enviado_ao_python_e_pseudonimizado(): void
    {
        $fake = $this->fake();
        $this->inscrever(cartel: 5);
        $this->inscrever(cartel: 6);

        $this->postJson("/api/eventos/{$this->evento->id}/chaveamento", [], $this->auth($this->organizador))
            ->assertStatus(202);

        $this->assertNotNull($fake->payloadRecebido);
        foreach ($fake->payloadRecebido as $item) {
            $this->assertSame(
                ['inscricao_id', 'modalidade_id', 'categoria_peso_id', 'cartel'],
                array_keys($item),
            );
        }
        $this->assertEqualsCanonicalizing([5, 6], array_column($fake->payloadRecebido, 'cartel'));
    }

    public function test_redisparo_refaz_as_lutas_do_algoritmo_e_preserva_as_casadas(): void
    {
        $fake = $this->fake();
        $a = $this->inscrever(cartel: 1);
        $b = $this->inscrever(cartel: 2);
        $c = $this->inscrever(cartel: 1);
        $d = $this->inscrever(cartel: 2);

        // luta casada montada à mão
        $casada = $this->evento->lutas()->create([
            'inscricao_a_id' => $a->id,
            'inscricao_b_id' => $c->id,
            'modalidade_id' => $this->muayThai->id,
            'categoria_peso_id' => null,
            'diferenca_cartel' => null,
            'origem' => OrigemLuta::Casada,
        ]);

        $fake->resultado = [
            'lutas' => [[
                'inscricao_a' => $b->id, 'inscricao_b' => $d->id,
                'modalidade_id' => $this->muayThai->id, 'categoria_peso_id' => $this->leveM->id,
                'diferenca_cartel' => 0,
            ]],
            'lista_espera' => [],
        ];
        $this->postJson("/api/eventos/{$this->evento->id}/chaveamento", [], $this->auth($this->organizador))->assertStatus(202);

        $primeiraDoAlgoritmo = $this->evento->lutas()->where('origem', OrigemLuta::Algoritmo)->sole();

        $fake->resultado = [
            'lutas' => [[
                'inscricao_a' => $a->id, 'inscricao_b' => $b->id,
                'modalidade_id' => $this->muayThai->id, 'categoria_peso_id' => $this->leveM->id,
                'diferenca_cartel' => 1,
            ]],
            'lista_espera' => [],
        ];
        $this->postJson("/api/eventos/{$this->evento->id}/chaveamento", [], $this->auth($this->organizador))->assertStatus(202);

        $this->assertDatabaseMissing('lutas', ['id' => $primeiraDoAlgoritmo->id]);
        $this->assertDatabaseHas('lutas', ['id' => $casada->id, 'origem' => OrigemLuta::Casada->value]);
        $this->assertSame(1, $this->evento->lutas()->where('origem', OrigemLuta::Algoritmo)->count());
    }

    public function test_falha_no_python_marca_o_chaveamento_como_erro(): void
    {
        $fake = $this->fake();
        Log::spy();
        $fake->erro = new MatchmakingException('núcleo caiu');
        $this->inscrever();
        $this->inscrever();

        $this->postJson("/api/eventos/{$this->evento->id}/chaveamento", [], $this->auth($this->organizador))
            ->assertStatus(202);

        $this->evento->refresh();
        $this->assertSame(StatusChaveamento::Erro, $this->evento->chaveamento_status);
        $this->assertSame(Evento::ERRO_CHAVEAMENTO, $this->evento->chaveamento_erro);
        $this->assertStringNotContainsString('núcleo caiu', $this->evento->chaveamento_erro);
        Log::shouldHaveReceived('error')->with('Falha ao gerar chaveamento', \Mockery::on(
            fn (array $contexto) => $contexto['erro'] === 'núcleo caiu',
        ));
    }
}
