<?php

namespace Tests\Feature\Evento;

use App\Enums\StatusEvento;
use App\Models\CategoriaPeso;
use App\Models\Evento;
use App\Models\Modalidade;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventoCrudTest extends TestCase
{
    use RefreshDatabase;

    private function tokenHeader(User $user): array
    {
        $token = $user->createToken('auth_token')->plainTextToken;

        return ['Authorization' => "Bearer {$token}"];
    }

    private function payloadValido(array $sobrescreve = []): array
    {
        $modalidade = Modalidade::create(['nome' => 'Muay Thai']);

        return array_merge([
            'nome' => 'Copa Guarapuava de Muay Thai',
            'descricao' => 'Evento amador de Muay Thai',
            'local' => 'Ginásio Municipal',
            'data_inicio' => now()->addWeeks(4)->format('Y-m-d'),
            'inscricoes_inicio' => now()->addWeek()->toDateTimeString(),
            'inscricoes_fim' => now()->addWeeks(2)->toDateTimeString(),
            'limite_vagas' => 32,
            'taxa_inscricao' => 50,
            'modalidade_ids' => [$modalidade->id],
            'telefone_evento' => '(42) 99999-0000',
        ], $sobrescreve);
    }

    /**
     * A listagem e o painel do organizador, nao um catalogo: traz so os eventos
     * dele. Quem nao organiza leva 403. As quatro vistas do painel e o recorte
     * por dono estao cobertos em `PainelOrganizadorTest`.
     */
    public function test_lista_eventos_traz_so_os_do_organizador_logado(): void
    {
        $organizador = User::factory()->organizador()->create();
        Evento::factory()->count(2)->for($organizador, 'organizador')->create([
            'status' => StatusEvento::Publicado,
            'data_inicio' => now()->addWeeks(4)->format('Y-m-d'),
        ]);
        Evento::factory()->create();

        $response = $this->withHeaders($this->tokenHeader($organizador))->getJson('/api/eventos');

        $response->assertOk()->assertJsonCount(2);
    }

    public function test_organizador_cria_evento_com_sucesso(): void
    {
        $organizador = User::factory()->organizador()->create();

        $response = $this->withHeaders($this->tokenHeader($organizador))
            ->postJson('/api/eventos', $this->payloadValido());

        $response->assertCreated()
            ->assertJsonPath('nome', 'Copa Guarapuava de Muay Thai')
            ->assertJsonPath('organizador_id', $organizador->id)
            ->assertJsonCount(1, 'modalidades');

        $this->assertDatabaseHas('eventos', [
            'nome' => 'Copa Guarapuava de Muay Thai',
            'organizador_id' => $organizador->id,
        ]);
    }

    public function test_cria_evento_com_categoria_de_peso_personalizada(): void
    {
        $organizador = User::factory()->organizador()->create();

        $payload = $this->payloadValido([
            'categorias_peso_personalizadas' => [
                ['nome' => 'Peso Pluma', 'peso_maximo_kg' => 60, 'sexo' => 'masculino'],
            ],
        ]);

        $response = $this->withHeaders($this->tokenHeader($organizador))
            ->postJson('/api/eventos', $payload);

        $response->assertCreated()->assertJsonCount(1, 'categorias_peso');

        $this->assertDatabaseHas('categorias_peso', [
            'nome' => 'Peso Pluma',
            'evento_personalizado_id' => $response->json('id'),
        ]);
    }

    public function test_visualiza_evento_para_qualquer_autenticado(): void
    {
        $user = User::factory()->responsavel()->create();
        $evento = Evento::factory()->create();

        $response = $this->withHeaders($this->tokenHeader($user))
            ->getJson("/api/eventos/{$evento->id}");

        $response->assertOk()->assertJsonPath('id', $evento->id);
    }

    public function test_dono_atualiza_evento_com_sucesso(): void
    {
        $organizador = User::factory()->organizador()->create();
        $evento = Evento::factory()->for($organizador, 'organizador')->create();

        $response = $this->withHeaders($this->tokenHeader($organizador))
            ->putJson("/api/eventos/{$evento->id}", ['nome' => 'Nome Atualizado']);

        $response->assertOk()->assertJsonPath('nome', 'Nome Atualizado');

        $this->assertDatabaseHas('eventos', [
            'id' => $evento->id,
            'nome' => 'Nome Atualizado',
        ]);
    }

    public function test_dono_atualiza_categorias_de_peso_do_evento(): void
    {
        $organizador = User::factory()->organizador()->create();
        $evento = Evento::factory()->for($organizador, 'organizador')->create();
        $categoria = CategoriaPeso::create([
            'nome' => 'Peso Leve',
            'peso_maximo_kg' => 70,
            'sexo' => 'masculino',
        ]);

        $response = $this->withHeaders($this->tokenHeader($organizador))
            ->putJson("/api/eventos/{$evento->id}", ['categoria_peso_ids' => [$categoria->id]]);

        $response->assertOk()->assertJsonCount(1, 'categorias_peso');

        $this->assertDatabaseHas('evento_categoria_peso', [
            'evento_id' => $evento->id,
            'categoria_peso_id' => $categoria->id,
        ]);
    }

    public function test_dono_exclui_evento_com_sucesso(): void
    {
        $organizador = User::factory()->organizador()->create();
        $evento = Evento::factory()->for($organizador, 'organizador')->create();

        $response = $this->withHeaders($this->tokenHeader($organizador))
            ->deleteJson("/api/eventos/{$evento->id}");

        $response->assertNoContent();

        $this->assertSoftDeleted('eventos', ['id' => $evento->id]);
    }
}
