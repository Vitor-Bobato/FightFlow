<?php

namespace Tests\Feature\Luta;

use App\Enums\OrigemLuta;
use App\Enums\ResultadoLuta;
use App\Enums\StatusChaveamento;
use App\Enums\StatusInscricao;
use App\Enums\StatusLuta;
use App\Models\CategoriaPeso;
use App\Models\Evento;
use App\Models\Inscricao;
use App\Models\Luta;
use App\Models\Modalidade;
use App\Models\User;
use Tests\Feature\Chaveamento\ChaveamentoTestCase;

/**
 * Edição completa de uma luta já estabelecida (RF05, decisão de 2026-10-05).
 * É a saída do organizador para o imprevisto de véspera com o chaveamento
 * travado: lesão, desistência, ou atleta de última hora.
 *
 * Reabre, em escala reduzida, a reatribuição manual de pares, que tinha sido
 * estreitada para fora do RF05 em 2026-08-10.
 */
class EditarLutaTest extends ChaveamentoTestCase
{
    private function comLuta(array $atributos = []): Luta
    {
        $a = $this->inscrever();
        $b = $this->inscrever();

        $this->evento->update([
            'chaveamento_status' => StatusChaveamento::Concluido,
            'chaveamento_gerado_em' => now(),
        ]);

        return $this->evento->lutas()->create([
            'inscricao_a_id' => $a->id,
            'inscricao_b_id' => $b->id,
            'modalidade_id' => $this->muayThai->id,
            'categoria_peso_id' => $this->leveM->id,
            'diferenca_cartel' => 3,
            'origem' => OrigemLuta::Algoritmo,
            'status' => StatusLuta::Pendente,
            ...$atributos,
        ]);
    }

    private function editar(Luta $luta, array $payload, ?User $como = null)
    {
        return $this->patchJson(
            "/api/lutas/{$luta->id}",
            $payload,
            $this->auth($como ?? $this->organizador)
        );
    }

    private function payload(Luta $luta, array $sobrescreve = []): array
    {
        return [
            'inscricao_a_id' => $luta->inscricao_a_id,
            'inscricao_b_id' => $luta->inscricao_b_id,
            'modalidade_id' => $this->muayThai->id,
            'categoria_peso_id' => $this->leveM->id,
            ...$sobrescreve,
        ];
    }

    public function test_troca_o_atleta_de_um_dos_lados(): void
    {
        $luta = $this->comLuta();
        $substituto = $this->inscrever();

        $this->editar($luta, $this->payload($luta, ['inscricao_b_id' => $substituto->id]))
            ->assertOk();

        $this->assertSame($substituto->id, $luta->fresh()->inscricao_b_id);
    }

    public function test_edita_modalidade_e_categoria(): void
    {
        $luta = $this->comLuta();

        $this->editar($luta, $this->payload($luta, [
            'modalidade_id' => $this->boxe->id,
            'categoria_peso_id' => $this->medioM->id,
        ]))->assertOk();

        $fresca = $luta->fresh();
        $this->assertSame($this->boxe->id, $fresca->modalidade_id);
        $this->assertSame($this->medioM->id, $fresca->categoria_peso_id);
    }

    public function test_categoria_pode_ser_removida(): void
    {
        $luta = $this->comLuta();

        $this->editar($luta, $this->payload($luta, ['categoria_peso_id' => null]))->assertOk();

        $this->assertNull($luta->fresh()->categoria_peso_id);
    }

    public function test_luta_editada_passa_a_valer_como_decisao_manual(): void
    {
        $luta = $this->comLuta();
        $this->assertSame(OrigemLuta::Algoritmo, $luta->origem);

        $this->editar($luta, $this->payload($luta))->assertOk();

        $fresca = $luta->fresh();
        $this->assertSame(OrigemLuta::Casada, $fresca->origem);
        $this->assertNull($fresca->diferenca_cartel);
    }

    public function test_luta_editada_sobrevive_a_um_refazer_posterior(): void
    {
        $luta = $this->comLuta();
        // Mais duas confirmadas, para o refazer ter com o que trabalhar.
        $this->inscrever();
        $this->inscrever();

        $this->editar($luta, $this->payload($luta))->assertOk();

        // O Job apaga só as lutas de origem = algoritmo. A editada virou casada,
        // então precisa continuar lá depois de o organizador refazer.
        $this->evento->lutas()->where('origem', OrigemLuta::Algoritmo)->delete();

        $this->assertDatabaseHas('lutas', ['id' => $luta->id]);
    }

    public function test_recusa_inscricao_de_outro_evento(): void
    {
        $luta = $this->comLuta();

        $outroEvento = Evento::factory()->create(['organizador_id' => $this->organizador->id]);
        $forasteiro = Inscricao::factory()->create([
            'evento_id' => $outroEvento->id,
            'atleta_id' => User::factory()->competidor()->create()->id,
            'inscrito_por_id' => $this->organizador->id,
            'modalidade_id' => $this->muayThai->id,
            'categoria_peso_id' => $this->leveM->id,
            'status' => StatusInscricao::Confirmada,
        ]);

        $this->editar($luta, $this->payload($luta, ['inscricao_b_id' => $forasteiro->id]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('inscricoes');
    }

    public function test_recusa_inscricao_nao_confirmada(): void
    {
        $luta = $this->comLuta();
        $pendente = $this->inscrever(status: StatusInscricao::Pendente);

        $this->editar($luta, $this->payload($luta, ['inscricao_b_id' => $pendente->id]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('inscricoes');
    }

    public function test_recusa_atletas_de_sexos_diferentes(): void
    {
        $luta = $this->comLuta();
        $feminina = $this->inscrever(categoria: $this->leveF, sexo: 'feminino');

        $this->editar($luta, $this->payload($luta, ['inscricao_b_id' => $feminina->id]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('inscricoes');
    }

    public function test_recusa_modalidade_fora_do_evento(): void
    {
        $luta = $this->comLuta();
        $outra = Modalidade::firstOrCreate(['nome' => 'K1']);

        $this->editar($luta, $this->payload($luta, ['modalidade_id' => $outra->id]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('modalidade_id');
    }

    public function test_recusa_categoria_fora_do_evento(): void
    {
        $luta = $this->comLuta();
        $outra = CategoriaPeso::create([
            'nome' => 'Peso Pesado M', 'sexo' => 'masculino', 'peso_minimo_kg' => 90, 'peso_maximo_kg' => 120,
        ]);

        $this->editar($luta, $this->payload($luta, ['categoria_peso_id' => $outra->id]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('categoria_peso_id');
    }

    public function test_recusa_a_mesma_inscricao_dos_dois_lados(): void
    {
        $luta = $this->comLuta();

        $this->editar($luta, $this->payload($luta, ['inscricao_b_id' => $luta->inscricao_a_id]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('inscricao_a_id');
    }

    public function test_recusa_depois_que_o_evento_aconteceu(): void
    {
        $luta = $this->comLuta();
        $this->evento->update(['data_inicio' => now()->subDays(2)->toDateString()]);

        $this->editar($luta, $this->payload($luta))
            ->assertStatus(422)
            ->assertJsonValidationErrors('luta');
    }

    public function test_recusa_luta_com_resultado_registrado(): void
    {
        $luta = $this->comLuta([
            'status' => StatusLuta::Confirmada,
            'resultado' => ResultadoLuta::AtletaA,
        ]);

        $this->editar($luta, $this->payload($luta))
            ->assertStatus(422)
            ->assertJsonValidationErrors('luta');
    }

    public function test_so_o_organizador_dono_edita(): void
    {
        $luta = $this->comLuta();

        $this->editar($luta, $this->payload($luta), User::factory()->organizador()->create())
            ->assertForbidden();
    }
}
