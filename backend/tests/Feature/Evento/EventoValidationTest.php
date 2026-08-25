<?php

namespace Tests\Feature\Evento;

use App\Models\Modalidade;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventoValidationTest extends TestCase
{
    use RefreshDatabase;

    private function tokenHeader(User $user): array
    {
        $token = $user->createToken('auth_token')->plainTextToken;

        return ['Authorization' => "Bearer {$token}"];
    }

    public function test_nao_cria_evento_sem_campos_obrigatorios(): void
    {
        $organizador = User::factory()->organizador()->create();

        $response = $this->withHeaders($this->tokenHeader($organizador))
            ->postJson('/api/eventos', []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'nome', 'local', 'data_inicio', 'inscricoes_inicio', 'inscricoes_fim', 'modalidade_ids', 'telefone_evento',
            ]);
    }

    public function test_nao_cria_evento_com_inscricoes_fim_antes_do_inicio(): void
    {
        $organizador = User::factory()->organizador()->create();
        $modalidade = Modalidade::create(['nome' => 'Boxe']);

        $response = $this->withHeaders($this->tokenHeader($organizador))
            ->postJson('/api/eventos', [
                'nome' => 'Evento Teste',
                'local' => 'Arena Teste',
                'data_inicio' => now()->addWeeks(4)->format('Y-m-d'),
                'inscricoes_inicio' => now()->addWeeks(2)->toDateTimeString(),
                'inscricoes_fim' => now()->addWeek()->toDateTimeString(),
                'modalidade_ids' => [$modalidade->id],
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['inscricoes_fim']);
    }

    public function test_nao_cria_evento_com_modalidade_inexistente(): void
    {
        $organizador = User::factory()->organizador()->create();

        $response = $this->withHeaders($this->tokenHeader($organizador))
            ->postJson('/api/eventos', [
                'nome' => 'Evento Teste',
                'local' => 'Arena Teste',
                'data_inicio' => now()->addWeeks(4)->format('Y-m-d'),
                'inscricoes_inicio' => now()->addWeek()->toDateTimeString(),
                'inscricoes_fim' => now()->addWeeks(2)->toDateTimeString(),
                'modalidade_ids' => [9999],
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['modalidade_ids.0']);
    }

    public function test_nao_cria_evento_com_categoria_de_peso_inexistente(): void
    {
        $organizador = User::factory()->organizador()->create();
        $modalidade = Modalidade::create(['nome' => 'Boxe']);

        $response = $this->withHeaders($this->tokenHeader($organizador))
            ->postJson('/api/eventos', [
                'nome' => 'Evento Teste',
                'local' => 'Arena Teste',
                'data_inicio' => now()->addWeeks(4)->format('Y-m-d'),
                'inscricoes_inicio' => now()->addWeek()->toDateTimeString(),
                'inscricoes_fim' => now()->addWeeks(2)->toDateTimeString(),
                'modalidade_ids' => [$modalidade->id],
                'categoria_peso_ids' => [9999],
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['categoria_peso_ids.0']);
    }
}
