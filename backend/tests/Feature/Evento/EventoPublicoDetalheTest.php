<?php

namespace Tests\Feature\Evento;

use App\Enums\OrigemLuta;
use App\Enums\ResultadoLuta;
use App\Enums\StatusChaveamento;
use App\Enums\StatusEvento;
use App\Enums\StatusInscricao;
use App\Enums\StatusLuta;
use App\Models\CategoriaPeso;
use App\Models\Evento;
use App\Models\Inscricao;
use App\Models\Luta;
use App\Models\Modalidade;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventoPublicoDetalheTest extends TestCase
{
    use RefreshDatabase;

    private User $organizador;

    private Modalidade $muayThai;

    private CategoriaPeso $leveM;

    protected function setUp(): void
    {
        parent::setUp();

        $this->organizador = User::factory()->organizador()->create([
            'cpf' => '10920334456',
            'email' => 'org.privado@fightflow.test',
        ]);
        $this->muayThai = Modalidade::firstOrCreate(['nome' => 'Muay Thai']);
        $this->leveM = CategoriaPeso::create([
            'nome' => 'Peso Leve M', 'sexo' => 'masculino', 'peso_minimo_kg' => 60, 'peso_maximo_kg' => 70,
        ]);
    }

    private function evento(array $attrs = []): Evento
    {
        return Evento::factory()->create([
            'organizador_id' => $this->organizador->id,
            'status' => StatusEvento::Publicado,
            'data_inicio' => now()->addWeek()->toDateString(),
            ...$attrs,
        ]);
    }

    private function inscricao(Evento $evento, User $atleta): Inscricao
    {
        return Inscricao::factory()->create([
            'evento_id' => $evento->id,
            'atleta_id' => $atleta->id,
            'inscrito_por_id' => $atleta->id,
            'modalidade_id' => $this->muayThai->id,
            'categoria_peso_id' => $this->leveM->id,
            'status' => StatusInscricao::Confirmada,
        ]);
    }

    private function luta(Evento $evento, StatusLuta $status, ?ResultadoLuta $resultado = null): Luta
    {
        $a = User::factory()->competidor()->create(['name' => 'Lucas Prado', 'sexo' => 'masculino']);
        $b = User::factory()->competidor()->create(['name' => 'João Mendes', 'sexo' => 'masculino']);

        return $evento->lutas()->create([
            'inscricao_a_id' => $this->inscricao($evento, $a)->id,
            'inscricao_b_id' => $this->inscricao($evento, $b)->id,
            'modalidade_id' => $this->muayThai->id,
            'categoria_peso_id' => $this->leveM->id,
            'diferenca_cartel' => 0,
            'origem' => OrigemLuta::Algoritmo,
            'status' => $status,
            'resultado' => $resultado,
        ]);
    }

    private function comChaveamento(
        Evento $evento,
        StatusLuta $status = StatusLuta::Confirmada,
        ?ResultadoLuta $resultado = null,
    ): void {
        $this->luta($evento, $status, $resultado);

        // Concluído e divulgado: sem a divulgação o card não sai no público,
        // e é isso que test_chaveamento_gerado_e_nao_divulgado_nao_aparece cobre.
        $evento->update([
            'chaveamento_status' => StatusChaveamento::Concluido,
            'chaveamento_gerado_em' => now(),
            'chaveamento_publicado_em' => now(),
        ]);
    }

    public function test_detalhe_responde_sem_autenticacao(): void
    {
        $evento = $this->evento(['nome' => 'Copa Teste']);

        $this->getJson("/api/eventos-publicos/{$evento->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $evento->id)
            ->assertJsonPath('data.nome', 'Copa Teste')
            ->assertJsonPath('data.chaveamento', null);
    }

    public function test_rascunho_nao_e_publico(): void
    {
        $evento = $this->evento(['status' => StatusEvento::Rascunho]);

        $this->getJson("/api/eventos-publicos/{$evento->id}")->assertNotFound();
    }

    public function test_evento_removido_da_404(): void
    {
        $evento = $this->evento();
        $evento->delete();

        $this->getJson("/api/eventos-publicos/{$evento->id}")->assertNotFound();
    }

    public function test_chaveamento_concluido_traz_o_card_com_os_nomes(): void
    {
        $evento = $this->evento();
        $this->comChaveamento($evento);

        $this->getJson("/api/eventos-publicos/{$evento->id}")
            ->assertOk()
            ->assertJsonPath('data.chaveamento.lutas.0.atleta_a.nome', 'Lucas Prado')
            ->assertJsonPath('data.chaveamento.lutas.0.atleta_b.nome', 'João Mendes')
            ->assertJsonPath('data.chaveamento.lutas.0.status', StatusLuta::Confirmada->value);
    }

    public function test_chaveamento_gerado_e_nao_divulgado_nao_aparece(): void
    {
        $evento = $this->evento();
        $this->comChaveamento($evento);
        $evento->update(['chaveamento_publicado_em' => null]);

        $this->getJson("/api/eventos-publicos/{$evento->id}")
            ->assertOk()
            ->assertJsonPath('data.chaveamento', null);
    }

    public function test_card_publico_so_traz_lutas_confirmadas(): void
    {
        $evento = $this->evento();
        $this->comChaveamento($evento, StatusLuta::Confirmada);
        $this->luta($evento, StatusLuta::Pendente);
        $this->luta($evento, StatusLuta::Cancelada);

        $this->getJson("/api/eventos-publicos/{$evento->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data.chaveamento.lutas')
            ->assertJsonPath('data.chaveamento.lutas.0.status', StatusLuta::Confirmada->value);
    }

    public function test_resultado_so_aparece_depois_que_o_evento_acontece(): void
    {
        $futuro = $this->evento(['data_inicio' => now()->addWeek()->toDateString()]);
        $this->comChaveamento($futuro, StatusLuta::Confirmada, ResultadoLuta::AtletaA);

        $this->getJson("/api/eventos-publicos/{$futuro->id}")
            ->assertOk()
            ->assertJsonPath('data.ja_ocorreu', false)
            ->assertJsonPath('data.chaveamento.lutas.0.resultado', null);

        $passado = $this->evento(['data_inicio' => now()->subWeek()->toDateString()]);
        $this->comChaveamento($passado, StatusLuta::Confirmada, ResultadoLuta::AtletaA);

        $this->getJson("/api/eventos-publicos/{$passado->id}")
            ->assertOk()
            ->assertJsonPath('data.ja_ocorreu', true)
            ->assertJsonPath('data.chaveamento.lutas.0.resultado', ResultadoLuta::AtletaA->value);
    }

    public function test_nao_vaza_dado_pessoal(): void
    {
        $evento = $this->evento();
        $this->comChaveamento($evento);

        $conteudo = $this->getJson("/api/eventos-publicos/{$evento->id}")->assertOk()->getContent();

        $this->assertStringNotContainsString('10920334456', $conteudo);
        $this->assertStringNotContainsString('org.privado@fightflow.test', $conteudo);
    }
}
