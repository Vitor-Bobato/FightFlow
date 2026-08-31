<?php

namespace Tests\Feature\Chaveamento;

use App\Enums\OrigemLuta;
use App\Enums\StatusInscricao;
use App\Models\Modalidade;
use App\Models\User;

class LutaCasadaTest extends ChaveamentoTestCase
{
    private function payload(int $a, int $b, ?int $modalidade = null): array
    {
        return [
            'inscricao_a_id' => $a,
            'inscricao_b_id' => $b,
            'modalidade_id' => $modalidade ?? $this->muayThai->id,
        ];
    }

    public function test_organizador_cria_luta_casada_ignorando_categoria_e_cartel(): void
    {
        // categorias e cartéis bem diferentes de propósito
        $a = $this->inscrever(categoria: $this->leveM, cartel: 0, nome: 'Iniciante');
        $b = $this->inscrever(categoria: $this->medioM, cartel: 30, nome: 'Veterano');

        $this->postJson("/api/eventos/{$this->evento->id}/lutas-casadas", $this->payload($a->id, $b->id), $this->auth($this->organizador))
            ->assertStatus(201)
            ->assertJsonPath('origem', OrigemLuta::Casada->value)
            ->assertJsonPath('status', 'pendente')
            ->assertJsonPath('categoria_peso', null)
            ->assertJsonPath('diferenca_cartel', null)
            ->assertJsonPath('atleta_a.nome', 'Iniciante')
            ->assertJsonPath('atleta_b.nome', 'Veterano');

        $this->assertDatabaseHas('lutas', [
            'evento_id' => $this->evento->id,
            'origem' => OrigemLuta::Casada->value,
            'categoria_peso_id' => null,
        ]);
    }

    public function test_permite_atleta_que_ja_esta_em_outra_luta(): void
    {
        $a = $this->inscrever();
        $b = $this->inscrever();
        $c = $this->inscrever();

        $this->evento->lutas()->create([
            'inscricao_a_id' => $a->id, 'inscricao_b_id' => $b->id,
            'modalidade_id' => $this->muayThai->id, 'categoria_peso_id' => $this->leveM->id,
            'diferenca_cartel' => 0, 'origem' => OrigemLuta::Algoritmo,
        ]);

        $this->postJson("/api/eventos/{$this->evento->id}/lutas-casadas", $this->payload($a->id, $c->id), $this->auth($this->organizador))
            ->assertStatus(201);
    }

    public function test_recusa_inscricao_nao_confirmada(): void
    {
        $a = $this->inscrever();
        $b = $this->inscrever(status: StatusInscricao::Pendente);

        $this->postJson("/api/eventos/{$this->evento->id}/lutas-casadas", $this->payload($a->id, $b->id), $this->auth($this->organizador))
            ->assertStatus(422)
            ->assertJsonValidationErrorFor('inscricoes');
    }

    public function test_recusa_atletas_de_sexos_diferentes(): void
    {
        $a = $this->inscrever(categoria: $this->leveM, sexo: 'masculino');
        $b = $this->inscrever(categoria: $this->leveF, sexo: 'feminino');

        $this->postJson("/api/eventos/{$this->evento->id}/lutas-casadas", $this->payload($a->id, $b->id), $this->auth($this->organizador))
            ->assertStatus(422)
            ->assertJsonValidationErrorFor('inscricoes');
    }

    public function test_recusa_modalidade_fora_do_evento(): void
    {
        $a = $this->inscrever();
        $b = $this->inscrever();
        $k1 = Modalidade::firstOrCreate(['nome' => 'K1']);

        $this->postJson("/api/eventos/{$this->evento->id}/lutas-casadas", $this->payload($a->id, $b->id, $k1->id), $this->auth($this->organizador))
            ->assertStatus(422)
            ->assertJsonValidationErrorFor('modalidade_id');
    }

    public function test_recusa_mesma_inscricao_dos_dois_lados(): void
    {
        $a = $this->inscrever();

        $this->postJson("/api/eventos/{$this->evento->id}/lutas-casadas", $this->payload($a->id, $a->id), $this->auth($this->organizador))
            ->assertStatus(422)
            ->assertJsonValidationErrorFor('inscricao_a_id');
    }

    public function test_apenas_o_organizador_dono_cria_luta_casada(): void
    {
        $a = $this->inscrever();
        $b = $this->inscrever();

        $this->postJson("/api/eventos/{$this->evento->id}/lutas-casadas", $this->payload($a->id, $b->id), $this->auth(User::factory()->competidor()->create()))
            ->assertForbidden();
    }

    public function test_organizador_remove_luta_casada(): void
    {
        $a = $this->inscrever();
        $b = $this->inscrever();

        $luta = $this->evento->lutas()->create([
            'inscricao_a_id' => $a->id, 'inscricao_b_id' => $b->id,
            'modalidade_id' => $this->muayThai->id, 'categoria_peso_id' => null,
            'diferenca_cartel' => null, 'origem' => OrigemLuta::Casada,
        ]);

        $this->deleteJson("/api/lutas/{$luta->id}", [], $this->auth($this->organizador))
            ->assertNoContent();

        $this->assertDatabaseMissing('lutas', ['id' => $luta->id]);
    }

    public function test_nao_remove_luta_do_algoritmo(): void
    {
        $a = $this->inscrever();
        $b = $this->inscrever();

        $luta = $this->evento->lutas()->create([
            'inscricao_a_id' => $a->id, 'inscricao_b_id' => $b->id,
            'modalidade_id' => $this->muayThai->id, 'categoria_peso_id' => $this->leveM->id,
            'diferenca_cartel' => 0, 'origem' => OrigemLuta::Algoritmo,
        ]);

        $this->deleteJson("/api/lutas/{$luta->id}", [], $this->auth($this->organizador))
            ->assertStatus(422)
            ->assertJsonValidationErrorFor('luta');

        $this->assertDatabaseHas('lutas', ['id' => $luta->id]);
    }

    public function test_apenas_o_organizador_dono_remove_luta_casada(): void
    {
        $a = $this->inscrever();
        $b = $this->inscrever();

        $luta = $this->evento->lutas()->create([
            'inscricao_a_id' => $a->id, 'inscricao_b_id' => $b->id,
            'modalidade_id' => $this->muayThai->id, 'categoria_peso_id' => null,
            'diferenca_cartel' => null, 'origem' => OrigemLuta::Casada,
        ]);

        $this->deleteJson("/api/lutas/{$luta->id}", [], $this->auth(User::factory()->competidor()->create()))
            ->assertForbidden();

        $this->assertDatabaseHas('lutas', ['id' => $luta->id]);
    }
}
