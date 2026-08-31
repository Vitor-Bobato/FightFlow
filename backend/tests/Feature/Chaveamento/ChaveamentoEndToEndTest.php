<?php

namespace Tests\Feature\Chaveamento;

use App\Enums\MotivoEspera;
use App\Enums\StatusChaveamento;

// Exercita o fluxo real: disparo -> Job -> shell-out para o núcleo Python -> persistência.
// Precisa do Python da venv em matchmaking/ (config matchmaking.python_bin).
class ChaveamentoEndToEndTest extends ChaveamentoTestCase
{
    public function test_gera_o_chaveamento_de_verdade_com_o_nucleo_python(): void
    {
        // Peso Leve M: cartéis 0, 1, 2, 3 (fecham dois pares) e 10 (acima do teto,
        // sobra sem par possível).
        $this->inscrever(categoria: $this->leveM, cartel: 0);
        $this->inscrever(categoria: $this->leveM, cartel: 1);
        $this->inscrever(categoria: $this->leveM, cartel: 2);
        $this->inscrever(categoria: $this->leveM, cartel: 3);
        $isolado = $this->inscrever(categoria: $this->leveM, cartel: 10);
        // Peso Leve F: um par limpo.
        $this->inscrever(categoria: $this->leveF, sexo: 'feminino', cartel: 0);
        $this->inscrever(categoria: $this->leveF, sexo: 'feminino', cartel: 0);

        $this->postJson("/api/eventos/{$this->evento->id}/chaveamento", [], $this->auth($this->organizador))
            ->assertStatus(202);

        $this->evento->refresh();
        $this->assertSame(StatusChaveamento::Concluido, $this->evento->chaveamento_status);

        // 2 lutas no grupo M mais 1 no grupo F.
        $this->assertSame(3, $this->evento->lutas()->count());

        $espera = $this->evento->atletasEmEspera()->get();
        $this->assertCount(1, $espera);
        $this->assertSame($isolado->id, $espera->first()->inscricao_id);
        $this->assertSame(MotivoEspera::CartelIncompativel, $espera->first()->motivo);

        // toda luta respeita modalidade e categoria dos dois lados
        foreach ($this->evento->lutas as $luta) {
            $this->assertSame($luta->inscricaoA->modalidade_id, $luta->inscricaoB->modalidade_id);
            $this->assertSame($luta->inscricaoA->categoria_peso_id, $luta->inscricaoB->categoria_peso_id);
        }
    }
}
