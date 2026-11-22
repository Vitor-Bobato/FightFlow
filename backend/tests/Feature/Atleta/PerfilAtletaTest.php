<?php

namespace Tests\Feature\Atleta;

use App\Enums\OrigemLuta;
use App\Enums\ResultadoLuta;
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

class PerfilAtletaTest extends TestCase
{
    use RefreshDatabase;

    private User $organizador;

    private Modalidade $muayThai;

    private CategoriaPeso $leveM;

    protected function setUp(): void
    {
        parent::setUp();

        $this->organizador = User::factory()->organizador()->create();
        $this->muayThai = Modalidade::firstOrCreate(['nome' => 'Muay Thai']);
        $this->leveM = CategoriaPeso::create([
            'nome' => 'Peso Leve M', 'sexo' => 'masculino', 'peso_minimo_kg' => 60, 'peso_maximo_kg' => 70,
        ]);
    }

    private function atleta(): User
    {
        return User::factory()->competidor()->create(['sexo' => 'masculino']);
    }

    private function evento(StatusEvento $status = StatusEvento::Publicado, ?string $data = null): Evento
    {
        return Evento::factory()->create([
            'organizador_id' => $this->organizador->id,
            'status' => $status,
            'data_inicio' => $data ?? now()->subWeek()->toDateString(),
        ]);
    }

    private function inscricao(Evento $evento, User $atleta): Inscricao
    {
        // O atleta tem uma inscrição por evento e pode estar em mais de uma luta.
        return Inscricao::where('evento_id', $evento->id)->where('atleta_id', $atleta->id)->first()
            ?? Inscricao::factory()->create([
                'evento_id' => $evento->id,
                'atleta_id' => $atleta->id,
                'inscrito_por_id' => $atleta->id,
                'modalidade_id' => $this->muayThai->id,
                'categoria_peso_id' => $this->leveM->id,
                'status' => StatusInscricao::Confirmada,
            ]);
    }

    private function luta(
        Evento $evento,
        User $a,
        User $b,
        ?ResultadoLuta $resultado = null,
        StatusLuta $status = StatusLuta::Confirmada,
    ): Luta {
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

    public function test_perfil_responde_sem_autenticacao(): void
    {
        $atleta = $this->atleta();

        $this->getJson("/api/atletas/{$atleta->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $atleta->id)
            ->assertJsonPath('data.nome', $atleta->name);
    }

    public function test_cartel_conta_vitoria_derrota_e_empate(): void
    {
        $atleta = $this->atleta();

        $this->luta($this->evento(), $atleta, $this->atleta(), ResultadoLuta::AtletaA);   // venceu (lado A)
        $this->luta($this->evento(), $this->atleta(), $atleta, ResultadoLuta::AtletaA);   // perdeu (lado B)
        $this->luta($this->evento(), $atleta, $this->atleta(), ResultadoLuta::Empate);    // empate

        $this->getJson("/api/atletas/{$atleta->id}")
            ->assertOk()
            ->assertJsonPath('data.cartel.vitorias', 1)
            ->assertJsonPath('data.cartel.derrotas', 1)
            ->assertJsonPath('data.cartel.empates', 1);
    }

    public function test_conta_vitoria_do_atleta_no_lado_b(): void
    {
        $atleta = $this->atleta();
        $this->luta($this->evento(), $this->atleta(), $atleta, ResultadoLuta::AtletaB);

        $this->getJson("/api/atletas/{$atleta->id}")
            ->assertJsonPath('data.cartel.vitorias', 1)
            ->assertJsonPath('data.cartel.derrotas', 0)
            ->assertJsonPath('data.eventos.0.lutas.0.resultado', 'vitoria');
    }

    public function test_nao_conta_luta_pendente_nem_confirmada_sem_resultado(): void
    {
        $atleta = $this->atleta();
        $this->luta($this->evento(), $atleta, $this->atleta(), null, StatusLuta::Pendente);
        $this->luta($this->evento(), $atleta, $this->atleta(), null, StatusLuta::Confirmada);

        $this->getJson("/api/atletas/{$atleta->id}")
            ->assertJsonPath('data.cartel.vitorias', 0)
            ->assertJsonPath('data.cartel.derrotas', 0)
            ->assertJsonPath('data.cartel.empates', 0);
    }

    public function test_so_conta_eventos_que_ja_ocorreram(): void
    {
        $atleta = $this->atleta();
        $futuro = $this->evento(StatusEvento::Publicado, now()->addWeek()->toDateString());
        $this->luta($futuro, $atleta, $this->atleta(), ResultadoLuta::AtletaA);

        $this->getJson("/api/atletas/{$atleta->id}")
            ->assertJsonPath('data.cartel.vitorias', 0)
            ->assertJsonPath('data.eventos', []);
    }

    public function test_evento_cancelado_nao_conta(): void
    {
        $atleta = $this->atleta();
        $cancelado = $this->evento(StatusEvento::Cancelado);
        $this->luta($cancelado, $atleta, $this->atleta(), ResultadoLuta::AtletaA);

        $this->getJson("/api/atletas/{$atleta->id}")
            ->assertJsonPath('data.cartel.vitorias', 0)
            ->assertJsonPath('data.eventos', []);
    }

    public function test_luta_cancelada_aparece_no_historico_mas_nao_conta(): void
    {
        $atleta = $this->atleta();
        $evento = $this->evento();
        $this->luta($evento, $atleta, $this->atleta(), ResultadoLuta::AtletaA);            // conta
        $this->luta($evento, $atleta, $this->atleta(), null, StatusLuta::Cancelada);       // não conta, mas aparece

        $resposta = $this->getJson("/api/atletas/{$atleta->id}")->assertOk();

        $resposta->assertJsonPath('data.cartel.vitorias', 1);
        $this->assertCount(2, $resposta->json('data.eventos.0.lutas'));
    }

    public function test_404_para_tipo_de_conta_que_nao_compete(): void
    {
        $this->getJson("/api/atletas/{$this->organizador->id}")->assertNotFound();

        $responsavel = User::factory()->responsavel()->create();
        $this->getJson("/api/atletas/{$responsavel->id}")->assertNotFound();
    }

    public function test_404_para_id_inexistente(): void
    {
        $this->getJson('/api/atletas/999999')->assertNotFound();
    }

    public function test_competidor_responsavel_tem_perfil(): void
    {
        $atleta = User::factory()->competidorResponsavel()->create(['sexo' => 'feminino']);

        $this->getJson("/api/atletas/{$atleta->id}")->assertOk();
    }

    public function test_resposta_nao_vaza_dados_pessoais(): void
    {
        $atleta = User::factory()->competidor()->create([
            'sexo' => 'masculino',
            'cpf' => '12345678901',
            'telefone' => '42999998888',
            'data_nascimento' => '1995-04-10',
            'email' => 'atleta.privado@fightflow.test',
        ]);

        $conteudo = $this->getJson("/api/atletas/{$atleta->id}")->assertOk()->getContent();

        $this->assertStringNotContainsString('12345678901', $conteudo);
        $this->assertStringNotContainsString('42999998888', $conteudo);
        $this->assertStringNotContainsString('1995-04-10', $conteudo);
        $this->assertStringNotContainsString('atleta.privado@fightflow.test', $conteudo);
    }

    public function test_atletas_vinculados_vem_com_o_cartel_de_cada_um(): void
    {
        $responsavel = User::factory()->responsavel()->create();
        $bruno = User::factory()->competidor()->create(['name' => 'Bruno', 'sexo' => 'masculino']);
        $caio = User::factory()->competidor()->create(['name' => 'Caio', 'sexo' => 'masculino']);
        $responsavel->atletas()->attach([$bruno->id, $caio->id]);
        $this->luta($this->evento(), $bruno, $this->atleta(), ResultadoLuta::AtletaA);
        $this->luta($this->evento(), $this->atleta(), $bruno, ResultadoLuta::Empate);

        $this->actingAs($responsavel)->getJson('/api/atletas-vinculados')
            ->assertOk()
            ->assertExactJson([
                ['id' => $bruno->id, 'name' => 'Bruno', 'sexo' => 'masculino', 'cartel' => ['vitorias' => 1, 'derrotas' => 0, 'empates' => 1]],
                ['id' => $caio->id, 'name' => 'Caio', 'sexo' => 'masculino', 'cartel' => ['vitorias' => 0, 'derrotas' => 0, 'empates' => 0]],
            ]);
    }

    public function test_atletas_vinculados_nao_traz_atleta_de_outro_responsavel(): void
    {
        $responsavel = User::factory()->responsavel()->create();
        $outro = User::factory()->responsavel()->create();
        $outro->atletas()->attach($this->atleta()->id);

        $this->actingAs($responsavel)->getJson('/api/atletas-vinculados')
            ->assertOk()
            ->assertExactJson([]);
    }
}
