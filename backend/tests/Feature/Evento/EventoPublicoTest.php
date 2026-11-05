<?php

namespace Tests\Feature\Evento;

use App\Models\Evento;
use App\Models\Modalidade;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventoPublicoTest extends TestCase
{
    use RefreshDatabase;

    public function test_endpoint_publico_responde_sem_autenticacao(): void
    {
        Evento::factory()->create(['status' => 'publicado', 'data_inicio' => now()->addWeek()]);

        $this->getJson('/api/eventos-publicos')->assertOk();
    }

    public function test_data_inicio_sai_como_data_de_calendario_sem_hora(): void
    {
        $data = now()->addWeek()->toDateString();

        Evento::factory()->create(['status' => 'publicado', 'data_inicio' => $data]);

        $this->getJson('/api/eventos-publicos')
            ->assertOk()
            ->assertJsonPath('data.0.data_inicio', $data);
    }

    public function test_mural_avisa_se_o_card_de_lutas_foi_divulgado(): void
    {
        $base = ['status' => 'publicado', 'data_inicio' => now()->addWeek()];

        Evento::factory()->create($base + [
            'nome' => 'Sem chaveamento',
            'chaveamento_status' => 'nao_gerado',
        ]);
        Evento::factory()->create($base + [
            'nome' => 'Gerado e fora do ar',
            'chaveamento_status' => 'concluido',
            'chaveamento_gerado_em' => now(),
            'chaveamento_publicado_em' => null,
        ]);
        Evento::factory()->create($base + [
            'nome' => 'Divulgado',
            'chaveamento_status' => 'concluido',
            'chaveamento_gerado_em' => now(),
            'chaveamento_publicado_em' => now(),
        ]);

        $resposta = $this->getJson('/api/eventos-publicos')->assertOk();

        $porNome = collect($resposta->json('data'))->keyBy('nome');

        $this->assertFalse($porNome['Sem chaveamento']['chaveamento_publicado']);
        $this->assertFalse($porNome['Gerado e fora do ar']['chaveamento_publicado']);
        $this->assertTrue($porNome['Divulgado']['chaveamento_publicado']);
    }

    public function test_filtra_por_modalidade(): void
    {
        $muayThai = Modalidade::create(['nome' => 'Muay Thai']);
        $boxe = Modalidade::create(['nome' => 'Boxe']);

        $eventoMuayThai = Evento::factory()->create(['status' => 'publicado', 'data_inicio' => now()->addWeek()]);
        $eventoMuayThai->modalidades()->attach($muayThai->id);

        $eventoBoxe = Evento::factory()->create(['status' => 'publicado', 'data_inicio' => now()->addWeek()]);
        $eventoBoxe->modalidades()->attach($boxe->id);

        $this->getJson("/api/eventos-publicos?modalidade_id={$muayThai->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $eventoMuayThai->id);
    }

    public function test_filtra_por_data(): void
    {
        Evento::factory()->create(['status' => 'publicado', 'data_inicio' => now()->addWeeks(2)]);
        $eventoDistante = Evento::factory()->create(['status' => 'publicado', 'data_inicio' => now()->addWeeks(6)]);

        $this->getJson('/api/eventos-publicos?data='.now()->addWeeks(4)->toDateString())
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $eventoDistante->id);
    }

    public function test_filtra_por_status_ativo_e_encerrado(): void
    {
        $ativo = Evento::factory()->create(['status' => 'publicado', 'data_inicio' => now()->addWeek()]);
        $cancelado = Evento::factory()->create(['status' => 'cancelado', 'data_inicio' => now()->addWeek()]);
        $jaOcorrido = Evento::factory()->create(['status' => 'publicado', 'data_inicio' => now()->subWeek()]);

        $this->getJson('/api/eventos-publicos')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ativo->id);

        $respostaEncerrados = $this->getJson('/api/eventos-publicos?status=encerrado')->assertOk();
        $respostaEncerrados->assertJsonCount(2, 'data');
        $ids = collect($respostaEncerrados->json('data'))->pluck('id')->all();
        $this->assertEqualsCanonicalizing([$cancelado->id, $jaOcorrido->id], $ids);
    }

    public function test_rascunho_nunca_aparece_nem_filtrando_encerrados(): void
    {
        Evento::factory()->create(['status' => 'rascunho', 'data_inicio' => now()->addWeek()]);

        $this->getJson('/api/eventos-publicos')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/eventos-publicos?status=encerrado')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_filtros_combinados(): void
    {
        $muayThai = Modalidade::create(['nome' => 'Muay Thai']);

        $eventoCerto = Evento::factory()->create(['status' => 'publicado', 'data_inicio' => now()->addWeeks(3)]);
        $eventoCerto->modalidades()->attach($muayThai->id);

        $eventoModalidadeErrada = Evento::factory()->create(['status' => 'publicado', 'data_inicio' => now()->addWeeks(3)]);

        $eventoDataErrada = Evento::factory()->create(['status' => 'publicado', 'data_inicio' => now()->addWeek()]);
        $eventoDataErrada->modalidades()->attach($muayThai->id);

        $this->getJson(
            "/api/eventos-publicos?modalidade_id={$muayThai->id}&data=".now()->addWeeks(2)->toDateString()
        )
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $eventoCerto->id);
    }

    public function test_resposta_nao_expoe_dados_sensiveis_do_organizador_mas_expoe_contato_do_evento(): void
    {
        $organizador = User::factory()->organizador()->create([
            'cpf' => '11122233344',
            'telefone' => '99988877766',
            'data_nascimento' => '1990-05-15',
            'email' => 'organizador.privado@fightflow.com',
        ]);

        Evento::factory()->for($organizador, 'organizador')->create([
            'status' => 'publicado',
            'data_inicio' => now()->addWeek(),
            'telefone_evento' => '(42) 99999-1111',
            'email_evento' => 'contato@evento.com',
            'redes_sociais_evento' => 'https://instagram.com/evento',
        ]);

        $response = $this->getJson('/api/eventos-publicos')->assertOk();
        $conteudo = $response->getContent();

        $this->assertStringNotContainsString('11122233344', $conteudo);
        $this->assertStringNotContainsString('99988877766', $conteudo);
        $this->assertStringNotContainsString('1990-05-15', $conteudo);
        $this->assertStringNotContainsString('organizador.privado@fightflow.com', $conteudo);

        $response
            ->assertJsonPath('data.0.telefone_evento', '(42) 99999-1111')
            ->assertJsonPath('data.0.email_evento', 'contato@evento.com')
            ->assertJsonPath('data.0.redes_sociais_evento', 'https://instagram.com/evento')
            ->assertJsonPath('data.0.organizador_nome', $organizador->name);
    }

    public function test_performance_com_massa_de_dados_simulada(): void
    {
        $modalidade = Modalidade::create(['nome' => 'Muay Thai']);

        Evento::factory()
            ->count(150)
            ->create(['status' => 'publicado', 'data_inicio' => now()->addWeek()])
            ->each(fn (Evento $evento) => $evento->modalidades()->attach($modalidade->id));

        $inicio = microtime(true);
        $response = $this->getJson('/api/eventos-publicos');
        $duracaoMs = (microtime(true) - $inicio) * 1000;

        $response->assertOk()->assertJsonCount(150, 'data');
        $this->assertLessThan(
            2000,
            $duracaoMs,
            "Resposta demorou {$duracaoMs}ms para 150 eventos, esperado menos de 2000ms"
        );
    }
}
